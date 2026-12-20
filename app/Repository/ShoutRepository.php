<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Repository
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Repository;

use App\Database\DatabaseInterface;
use App\Domain\Entities\Member;

/**
 * Shouts del perfil: mensajes cortos (máx. 280 caracteres) del propio usuario,
 * con adjuntos opcionales: imágenes (subidas o por URL), un enlace y un video.
 *
 * Los adjuntos se guardan como JSON `[{"type":"image|link|video","url":"…"}]`
 * en la columna `attachments` (migración 042).
 */
final class ShoutRepository
{
    public const MAX_LENGTH = 280;
    public const MAX_IMAGES = 4;
    public const MAX_URL_LENGTH = 2048;

    /** @var string[] */
    private const TYPES = ['image', 'link', 'video'];

    private DatabaseInterface $db;

    public function __construct(DatabaseInterface $db)
    {
        $this->db = $db;
    }

    /**
     * @param array<int, array{type?: mixed, url?: mixed}> $attachments Adjuntos ya válidos (se revalidan)
     */
    public function create(int $userId, string $body, array $attachments = [], ?int $wallUserId = null): int
    {
        $normalized = self::normalizeAttachments($attachments);
        $data = [
            'user_id' => $userId,
            'body' => trim($body),
            'attachments' => $normalized === []
                ? null
                : json_encode($normalized, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'created_at' => time(),
        ];
        // Muro ajeno (migración 047); sin migrar, la columna no existe.
        if ($wallUserId !== null && $wallUserId !== $userId) {
            $data['wall_user_id'] = $wallUserId;
        }

        try {
            return $this->db->insert('shouts', $data);
        } catch (\Throwable) {
            unset($data['wall_user_id']);
            return $this->db->insert('shouts', $data);
        }
    }

    /**
     * Crea un shout compartido (repost/cita): texto propio opcional y enlace
     * al shout original en `shared_shout_id`.
     */
    public function createSharing(int $userId, string $body, int $sharedShoutId): int
    {
        return $this->db->insert('shouts', [
            'user_id' => $userId,
            'body' => trim($body),
            'attachments' => null,
            'shared_shout_id' => $sharedShoutId,
            'created_at' => time(),
        ]);
    }

    /** Shout compartido existente del usuario sobre el original dado, si hay. */
    public function findShareByUser(int $userId, int $sharedShoutId): ?int
    {
        try {
            $row = $this->db->fetch(
                'SELECT id FROM @shouts WHERE user_id = :uid AND shared_shout_id = :sid LIMIT 1',
                ['uid' => $userId, 'sid' => $sharedShoutId]
            );
        } catch (\Throwable) {
            return null;
        }

        return $row === null ? null : (int) $row['id'];
    }

    /**
     * Shouts originales citados por un lote de compartidos, listos para la
     * tarjeta «Compartió el shout de …».
     *
     * @param int[] $shoutIds
     * @return array<int, array<string, mixed>>
     */
    public function sharedOriginals(array $shoutIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $shoutIds))));
        if ($ids === []) {
            return [];
        }

        $params = [];
        $placeholders = [];
        foreach ($ids as $i => $id) {
            $params['so_' . $i] = $id;
            $placeholders[] = ':so_' . $i;
        }
        $in = implode(',', $placeholders);

        try {
            $rows = $this->db->fetchAll(
                "SELECT s.id, s.user_id, s.body, s.attachments, s.is_hidden, s.created_at, m.username
                 FROM @shouts s
                 INNER JOIN @members m ON m.id = s.user_id
                 WHERE s.id IN ({$in})",
                $params
            );
        } catch (\Throwable) {
            return [];
        }

        $result = [];
        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0);
            $username = (string) ($row['username'] ?? '');
            $result[$id] = [
                'id' => $id,
                'userId' => (int) ($row['user_id'] ?? 0),
                'username' => $username,
                'profileUrl' => '/perfil/' . $username,
                'body' => (string) ($row['body'] ?? ''),
                'textHtml' => self::linkify((string) ($row['body'] ?? '')),
                'attachments' => self::decodeAttachments($row['attachments'] ?? null),
                'isHidden' => (int) ($row['is_hidden'] ?? 0) === 1,
                'createdAt' => (int) ($row['created_at'] ?? 0),
            ];
        }

        return $result;
    }

    /**
     * Busca shouts de cualquier usuario que contengan el hashtag dado.
     * Los ocultos solo aparecen para su autor o para moderadores.
     *
     * @return array<int, array<string, mixed>> Filas listas para la vista
     */
    public function byHashtag(string $tag, int $limit = 20, int $viewerId = 0, bool $viewerIsMod = false, bool $viewerCanEditOwn = true, bool $viewerCanDeleteOwn = true): array
    {
        $tag = self::normalizeHashtag($tag);
        if ($tag === '') {
            return [];
        }

        $params = [
            'pattern' => '(?iu)(^|[[:space:]])#' . preg_quote($tag, '/') . '([^[:alnum:]_]|$)',
            'limit' => max(1, min(50, $limit)),
        ];
        $visibility = '';
        if (!$viewerIsMod) {
            $visibility = ' AND (s.is_hidden = 0 OR s.user_id = :viewer_shout)';
            $params['viewer_shout'] = $viewerId;
        }

        try {
            $rows = $this->db->fetchAll(
                "SELECT s.id, s.user_id, s.body, s.attachments, s.shared_shout_id, s.is_hidden, s.created_at, m.username, mc.avatar
                 FROM @shouts s
                 INNER JOIN @members m ON m.id = s.user_id
                 LEFT JOIN @member_config mc ON mc.user_id = m.id
                 WHERE s.body REGEXP :pattern{$visibility}
                 ORDER BY s.created_at DESC, s.id DESC
                 LIMIT :limit",
                $params
            );
        } catch (\Throwable) {
            // Instalación sin migrar (041/042/043): la página queda vacía, no rota.
            return [];
        }

        $counts = $this->interactionCounts(
            array_map(static fn (array $row): int => (int) ($row['id'] ?? 0), $rows),
            $viewerId
        );

        $sharedIds = [];
        foreach ($rows as $row) {
            if (!empty($row['shared_shout_id'])) {
                $sharedIds[] = (int) $row['shared_shout_id'];
            }
        }
        $shareds = $this->sharedOriginals($sharedIds);

        return array_map(static function (array $row) use ($counts, $shareds, $viewerId, $viewerIsMod, $viewerCanEditOwn, $viewerCanDeleteOwn): array {
            $id = (int) ($row['id'] ?? 0);
            $authorId = (int) ($row['user_id'] ?? 0);
            $interaction = $counts[$id] ?? ['reactions' => 0, 'reacted' => false, 'comments' => 0];
            $sharedId = !empty($row['shared_shout_id']) ? (int) $row['shared_shout_id'] : null;
            $shared = $sharedId !== null ? ($shareds[$sharedId] ?? null) : null;
            $canSeeShared = $shared !== null
                && (!$shared['isHidden'] || $viewerIsMod || $viewerId === $shared['userId']);

            return [
                'id' => $id,
                'body' => (string) ($row['body'] ?? ''),
                'textHtml' => self::linkify((string) ($row['body'] ?? '')),
                'attachments' => self::decodeAttachments($row['attachments'] ?? null),
                'isHidden' => (int) ($row['is_hidden'] ?? 0) === 1,
                'reactionsCount' => $interaction['reactions'],
                'reactedByViewer' => $interaction['reacted'],
                'commentsCount' => $interaction['comments'],
                'canEdit' => $viewerIsMod || ($viewerCanEditOwn && $viewerId > 0 && $viewerId === $authorId),
                'canDelete' => $viewerIsMod || ($viewerCanDeleteOwn && $viewerId > 0 && $viewerId === $authorId),
                'canModerate' => $viewerIsMod,
                'sharedId' => $sharedId,
                'shared' => $canSeeShared ? $shared : null,
                'sharedUnavailable' => $sharedId !== null && !$canSeeShared,
                'createdAt' => (int) ($row['created_at'] ?? 0),
                'username' => (string) ($row['username'] ?? ''),
                'profileUrl' => '/perfil/' . (string) ($row['username'] ?? ''),
                'avatarUrl' => Member::avatarUrl($row['avatar'] ?? null, 64),
                'avatarFallback' => Member::avatarFallback($row['avatar'] ?? null, 64),
            ];
        }, $rows);
    }

    /**
     * Un shout con los datos mínimos para las acciones (reaccionar, comentar,
     * editar, borrar, ocultar, denunciar). Null si no existe.
     *
     * @return array{id: int, userId: int, body: string, attachments: mixed, sharedShoutId: ?int, isHidden: bool, createdAt: int, username: string}|null
     */
    public function findForAction(int $shoutId): ?array
    {
        try {
            $row = $this->db->fetch(
                "SELECT s.id, s.user_id, s.body, s.attachments, s.shared_shout_id, s.is_hidden, s.created_at, m.username
                 FROM @shouts s
                 INNER JOIN @members m ON m.id = s.user_id
                 WHERE s.id = :id",
                ['id' => $shoutId]
            );
        } catch (\Throwable) {
            return null;
        }

        if ($row === null) {
            return null;
        }

        return [
            'id' => (int) $row['id'],
            'userId' => (int) $row['user_id'],
            'body' => (string) $row['body'],
            'attachments' => $row['attachments'] ?? null,
            'sharedShoutId' => !empty($row['shared_shout_id']) ? (int) $row['shared_shout_id'] : null,
            'isHidden' => (int) ($row['is_hidden'] ?? 0) === 1,
            'createdAt' => (int) $row['created_at'],
            'username' => (string) $row['username'],
        ];
    }

    /**
     * Alterna la reacción (corazón) del usuario al shout.
     *
     * @return array{reacted: bool, count: int}
     */
    public function toggleReaction(int $shoutId, int $userId): array
    {
        $existing = $this->db->fetch(
            'SELECT id FROM @shout_reactions WHERE shout_id = :sid AND user_id = :uid',
            ['sid' => $shoutId, 'uid' => $userId]
        );

        if ($existing !== null) {
            $this->db->delete(
                'shout_reactions',
                'shout_id = :sid AND user_id = :uid',
                ['sid' => $shoutId, 'uid' => $userId]
            );
            $reacted = false;
        } else {
            try {
                $this->db->insert('shout_reactions', [
                    'shout_id' => $shoutId,
                    'user_id' => $userId,
                    'created_at' => time(),
                ]);
            } catch (\Throwable) {
                // Carrera entre dos clics: la unique ya quedó registrada.
            }
            $reacted = true;
        }

        $row = $this->db->fetch(
            'SELECT COUNT(*) AS cnt FROM @shout_reactions WHERE shout_id = :sid',
            ['sid' => $shoutId]
        );

        return ['reacted' => $reacted, 'count' => (int) ($row['cnt'] ?? 0)];
    }

    public function addComment(int $shoutId, int $userId, string $body): int
    {
        return $this->db->insert('shout_comments', [
            'shout_id' => $shoutId,
            'user_id' => $userId,
            'body' => trim($body),
            'created_at' => time(),
        ]);
    }

    /**
     * Comentarios de un shout, de los más antiguos a los más nuevos.
     *
     * @return array<int, array<string, mixed>>
     */
    public function commentsByShout(int $shoutId, int $limit = 50): array
    {
        $rows = $this->db->fetchAll(
            "SELECT c.id, c.body, c.created_at, m.username, mc.avatar
             FROM @shout_comments c
             INNER JOIN @members m ON m.id = c.user_id
             LEFT JOIN @member_config mc ON mc.user_id = m.id
             WHERE c.shout_id = :sid
             ORDER BY c.created_at ASC, c.id ASC
             LIMIT :limit",
            ['sid' => $shoutId, 'limit' => max(1, min(100, $limit))]
        );

        return array_map(static fn (array $row): array => [
            'id' => (int) ($row['id'] ?? 0),
            'body' => (string) ($row['body'] ?? ''),
            'createdAt' => (int) ($row['created_at'] ?? 0),
            'timeAgo' => self::timeAgo((int) ($row['created_at'] ?? 0)),
            'username' => (string) ($row['username'] ?? ''),
            'profileUrl' => '/perfil/' . (string) ($row['username'] ?? ''),
            'avatarUrl' => Member::avatarUrl($row['avatar'] ?? null, 64),
            'avatarFallback' => Member::avatarFallback($row['avatar'] ?? null, 64),
        ], $rows);
    }

    /**
     * Comentario recién creado, con el mismo formato que commentsByShout().
     *
     * @return array<string, mixed>|null
     */
    public function findComment(int $commentId): ?array
    {
        try {
            $row = $this->db->fetch(
                "SELECT c.id, c.shout_id, c.body, c.created_at, m.username, mc.avatar
                 FROM @shout_comments c
                 INNER JOIN @members m ON m.id = c.user_id
                 LEFT JOIN @member_config mc ON mc.user_id = m.id
                 WHERE c.id = :id",
                ['id' => $commentId]
            );
        } catch (\Throwable) {
            return null;
        }

        if ($row === null) {
            return null;
        }

        return [
            'id' => (int) $row['id'],
            'shoutId' => (int) $row['shout_id'],
            'body' => (string) $row['body'],
            'createdAt' => (int) $row['created_at'],
            'timeAgo' => self::timeAgo((int) $row['created_at']),
            'username' => (string) $row['username'],
            'profileUrl' => '/perfil/' . (string) $row['username'],
            'avatarUrl' => Member::avatarUrl($row['avatar'] ?? null, 64),
            'avatarFallback' => Member::avatarFallback($row['avatar'] ?? null, 64),
        ];
    }

    /**
     * Conteos de reacciones/comentarios y reacción del visitante para un lote
     * de shouts. Si las tablas de interacciones no existen, todo en cero.
     *
     * @param int[] $shoutIds
     * @return array<int, array{reactions: int, reacted: bool, comments: int}>
     */
    public function interactionCounts(array $shoutIds, int $viewerId = 0): array
    {
        $result = [];
        foreach ($shoutIds as $id) {
            $result[(int) $id] = ['reactions' => 0, 'reacted' => false, 'comments' => 0];
        }
        if ($result === []) {
            return $result;
        }

        $params = [];
        $placeholders = [];
        $i = 0;
        foreach (array_keys($result) as $id) {
            $params['ic_' . $i] = $id;
            $placeholders[] = ':ic_' . $i;
            $i++;
        }
        $in = implode(',', $placeholders);

        try {
            foreach ($this->db->fetchAll(
                "SELECT shout_id, COUNT(*) AS cnt FROM @shout_reactions WHERE shout_id IN ({$in}) GROUP BY shout_id",
                $params
            ) as $row) {
                $sid = (int) ($row['shout_id'] ?? 0);
                if (isset($result[$sid])) {
                    $result[$sid]['reactions'] = (int) ($row['cnt'] ?? 0);
                }
            }

            foreach ($this->db->fetchAll(
                "SELECT shout_id, COUNT(*) AS cnt FROM @shout_comments WHERE shout_id IN ({$in}) GROUP BY shout_id",
                $params
            ) as $row) {
                $sid = (int) ($row['shout_id'] ?? 0);
                if (isset($result[$sid])) {
                    $result[$sid]['comments'] = (int) ($row['cnt'] ?? 0);
                }
            }

            if ($viewerId > 0) {
                $viewerParams = $params + ['ic_viewer' => $viewerId];
                foreach ($this->db->fetchAll(
                    "SELECT shout_id FROM @shout_reactions WHERE user_id = :ic_viewer AND shout_id IN ({$in})",
                    $viewerParams
                ) as $row) {
                    $sid = (int) ($row['shout_id'] ?? 0);
                    if (isset($result[$sid])) {
                        $result[$sid]['reacted'] = true;
                    }
                }
            }
        } catch (\Throwable) {
            // Sin la migración 043: contadores en cero, el feed no se rompe.
        }

        return $result;
    }

    public function updateBody(int $shoutId, string $body): void
    {
        $this->db->update('shouts', ['body' => trim($body)], 'id = :id', ['id' => $shoutId]);
    }

    /** Borra el shout; las FK en cascada se llevan reacciones y comentarios. */
    public function deleteShout(int $shoutId): void
    {
        $this->db->delete('shouts', 'id = :id', ['id' => $shoutId]);
    }

    public function setHidden(int $shoutId, bool $hidden): void
    {
        $this->db->update('shouts', ['is_hidden' => $hidden ? 1 : 0], 'id = :id', ['id' => $shoutId]);
    }

    /**
     * Denuncia un shout en la tabla `reports` compartida (tipo «shout»).
     */
    public function reportShout(int $reporterId, int $shoutId, string $reasonSlug, string $description): bool
    {
        $targetType = $this->db->fetch(
            "SELECT id FROM @report_target_types WHERE slug = 'shout' LIMIT 1"
        );
        $reason = $this->db->fetch(
            'SELECT id FROM @report_reasons WHERE slug = :slug AND is_active = 1 LIMIT 1',
            ['slug' => $reasonSlug]
        );

        if ($targetType === null || $reason === null) {
            return false;
        }

        $this->db->insert('reports', [
            'reporter_id' => $reporterId,
            'target_type_id' => (int) $targetType['id'],
            'target_id' => $shoutId,
            'reason_id' => (int) $reason['id'],
            'description' => $description !== '' ? $description : null,
            'status' => 'pending',
        ]);

        return true;
    }

    public static function timeAgo(int $timestamp): string
    {
        $diff = time() - $timestamp;

        if ($diff < 60) return 'ahora mismo';
        if ($diff < 3600) return floor($diff / 60) . ' min';
        if ($diff < 86400) return floor($diff / 3600) . ' h';
        if ($diff < 604800) return floor($diff / 86400) . ' d';
        if ($diff < 2592000) return floor($diff / 604800) . ' sem';
        return date('d M', $timestamp);
    }

    /**
     * Normaliza y valida los adjuntos recibidos (array o JSON del formulario).
     * Acepta como máximo 4 imágenes, 1 enlace y 1 video.
     *
     * @return array<int, array{type: string, url: string}>
     * @throws \InvalidArgumentException Con un mensaje listo para mostrar
     */
    public static function normalizeAttachments(mixed $raw): array
    {
        if ($raw === null || $raw === '' || $raw === '[]') {
            return [];
        }

        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            if (!is_array($decoded)) {
                throw new \InvalidArgumentException('Los adjuntos son inválidos.');
            }
            $raw = $decoded;
        }

        if (!is_array($raw)) {
            throw new \InvalidArgumentException('Los adjuntos son inválidos.');
        }

        $normalized = [];
        $counts = ['image' => 0, 'link' => 0, 'video' => 0];
        $seenImages = [];

        foreach ($raw as $item) {
            if (!is_array($item)) {
                throw new \InvalidArgumentException('Tipo de adjunto no válido.');
            }

            $type = (string) ($item['type'] ?? '');
            if (!in_array($type, self::TYPES, true)) {
                throw new \InvalidArgumentException('Tipo de adjunto no válido.');
            }

            $url = trim((string) ($item['url'] ?? ''));
            if ($url === '' || mb_strlen($url) > self::MAX_URL_LENGTH) {
                throw new \InvalidArgumentException('La URL del adjunto es demasiado larga.');
            }

            if ($type === 'image') {
                $isUploaded = str_starts_with($url, '/uploads/') && !str_contains($url, '..');
                if (!$isUploaded && !self::isHttpUrl($url)) {
                    throw new \InvalidArgumentException('La URL de la imagen debe ser http(s) válida.');
                }
                if (isset($seenImages[$url])) {
                    continue;
                }
                $seenImages[$url] = true;
            } elseif ($type === 'link') {
                if (!self::isHttpUrl($url)) {
                    throw new \InvalidArgumentException('El enlace debe ser una URL http(s) válida.');
                }
            } else {
                if (!self::isHttpUrl($url)) {
                    throw new \InvalidArgumentException('El video debe ser una URL http(s) válida.');
                }
            }

            $counts[$type]++;
            $normalized[] = ['type' => $type, 'url' => $url];
        }

        if ($counts['image'] > self::MAX_IMAGES) {
            throw new \InvalidArgumentException('Puedes adjuntar como máximo ' . self::MAX_IMAGES . ' imágenes.');
        }
        if ($counts['link'] > 1) {
            throw new \InvalidArgumentException('Solo puedes adjuntar un enlace por shout.');
        }
        if ($counts['video'] > 1) {
            throw new \InvalidArgumentException('Solo puedes adjuntar un video por shout.');
        }

        return $normalized;
    }

    /**
     * Adjuntos guardados en la BD, enriquecidos para la vista (host y, para
     * videos de plataformas conocidas, URL de embed). Nunca lanza: un valor
     * corrupto simplemente se descarta.
     *
     * @return array<int, array{type: string, url: string, host: string, embedUrl: ?string}>
     */
    public static function decodeAttachments(mixed $stored): array
    {
        try {
            $normalized = self::normalizeAttachments($stored);
        } catch (\Throwable) {
            return [];
        }

        return array_map(static function (array $item): array {
            $host = (string) (parse_url($item['url'], PHP_URL_HOST) ?? '');

            return [
                'type' => $item['type'],
                'url' => $item['url'],
                'host' => $host,
                'embedUrl' => $item['type'] === 'video' ? self::videoEmbedUrl($item['url']) : null,
            ];
        }, $normalized);
    }

    /**
     * URL de embed para plataformas conocidas (YouTube, Vimeo, Dailymotion).
     * Cualquier otra URL devuelve null y la vista la muestra como tarjeta
     * «Ver video» hacia el enlace original.
     */
    public static function videoEmbedUrl(string $url): ?string
    {
        $parts = parse_url($url);
        if ($parts === false) {
            return null;
        }

        $host = strtolower((string) ($parts['host'] ?? ''));
        $host = str_starts_with($host, 'www.') ? substr($host, 4) : $host;
        $path = (string) ($parts['path'] ?? '');

        // YouTube: watch?v=, shorts/, live/, embed/ y acortador youtu.be
        if ($host === 'youtu.be' && preg_match('#^/([\w-]{6,})$#', $path, $m) === 1) {
            return 'https://www.youtube-nocookie.com/embed/' . $m[1];
        }
        if (in_array($host, ['youtube.com', 'm.youtube.com', 'music.youtube.com'], true)) {
            if (preg_match('#^/(?:shorts|live|embed)/([\w-]{6,})$#', $path, $m) === 1) {
                return 'https://www.youtube-nocookie.com/embed/' . $m[1];
            }
            parse_str((string) ($parts['query'] ?? ''), $query);
            $id = (string) ($query['v'] ?? '');
            if ($path === '/watch' && preg_match('/^[\w-]{6,}$/', $id) === 1) {
                return 'https://www.youtube-nocookie.com/embed/' . $id;
            }
        }

        // Vimeo: vimeo.com/{id} y player.vimeo.com/video/{id}
        if (($host === 'vimeo.com' && preg_match('#^/(\d+)(?:/.*)?$#', $path, $m) === 1)
            || ($host === 'player.vimeo.com' && preg_match('#^/video/(\d+)#', $path, $m) === 1)) {
            return 'https://player.vimeo.com/video/' . $m[1];
        }

        // Dailymotion: dailymotion.com/video/{id} y dai.ly/{id}. En la URL
        // el id puede traer sufijo de título separado por «_»: se descarta.
        if (($host === 'dailymotion.com' && preg_match('#^/video/([\w-]+)#', $path, $m) === 1)
            || ($host === 'dai.ly' && preg_match('#^/([\w-]+)$#', $path, $m) === 1)) {
            $id = explode('_', $m[1])[0];

            return 'https://www.dailymotion.com/embed/video/' . $id;
        }

        return null;
    }

    /**
     * Texto del shout escapado y con hashtags y URLs convertidos en enlaces.
     * Los hashtags apuntan a /hashtag/{tag}.
     */
    public static function linkify(string $text): string
    {
        $escaped = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');

        $result = preg_replace_callback(
            '/(https?:\/\/[^\s<]+)|#([\p{L}\p{N}_]+)/u',
            static function (array $m): string {
                if ($m[1] !== '') {
                    $url = $m[1];
                    $suffix = '';
                    // Puntuación final típica de una frase no forma parte de la URL.
                    while ($url !== '' && str_contains('.,;:!?', substr($url, -1))) {
                        $suffix = substr($url, -1) . $suffix;
                        $url = substr($url, 0, -1);
                    }
                    if (str_ends_with($url, ')') && !str_contains($url, '(')) {
                        $suffix = ')' . $suffix;
                        $url = substr($url, 0, -1);
                    }

                    return '<a href="' . $url . '" target="_blank" rel="noopener noreferrer nofollow">'
                        . $url . '</a>' . $suffix;
                }

                $tag = $m[2];

                return '<a class="profile-shout-hashtag" href="/hashtag/' . rawurlencode($tag) . '">#' . $tag . '</a>';
            },
            $escaped
        );

        return $result ?? $escaped;
    }

    /** Normaliza un hashtag de URL: sin #, solo letras/números/guión bajo, en minúsculas. */
    public static function normalizeHashtag(string $raw): string
    {
        $raw = trim(ltrim(trim($raw), '#'));
        $clean = preg_replace('/[^\p{L}\p{N}_]/u', '', $raw);

        return mb_strtolower($clean ?? '');
    }

    private static function isHttpUrl(string $url): bool
    {
        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $scheme = strtolower((string) (parse_url($url, PHP_URL_SCHEME) ?? ''));

        return in_array($scheme, ['http', 'https'], true);
    }
}
