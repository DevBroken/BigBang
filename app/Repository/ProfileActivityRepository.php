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

/**
 * Actividad pública de un usuario para el feed del perfil.
 *
 * Unifica shouts, posts publicados, comentarios, votos (puntos) y favoritos
 * en una sola línea de tiempo, igual que el perfil de referencia (Taringa):
 * "Publicó el post X", "Comentó en el post Y", "Votó un comentario +1"...).
 *
 * Si la tabla `shouts` todavía no existe (instalación sin migrar), la rama
 * de shouts se omite en silencio en vez de romper todo el feed.
 */
final class ProfileActivityRepository
{
    /** @var string[] Filtros aceptados por la URL (?tipo=...) */
    public const FILTERS = ['todos', 'shouts', 'posts', 'comentarios', 'reacciones'];

    /** @var array<string, string[]> Tipos de actividad que incluye cada filtro */
    private const FILTER_SOURCES = [
        'todos' => ['shout', 'post', 'comment', 'vote_post', 'vote_comment', 'favorite'],
        'shouts' => ['shout'],
        'posts' => ['post'],
        'comentarios' => ['comment'],
        'reacciones' => ['vote_post', 'vote_comment', 'favorite'],
    ];

    /** @var array<string, string> Alias frecuentes -> filtro canónico */
    private const FILTER_ALIASES = [
        '' => 'todos',
        'todo' => 'todos',
        'all' => 'todos',
        'actividad' => 'todos',
        'shout' => 'shouts',
        'post' => 'posts',
        'comentario' => 'comentarios',
        'comment' => 'comentarios',
        'comments' => 'comentarios',
        'puntos' => 'reacciones',
        'punto' => 'reacciones',
        'votos' => 'reacciones',
        'reaction' => 'reacciones',
        'reactions' => 'reacciones',
        'favoritos' => 'reacciones',
    ];

    /** @var array<string, array{icon: string, action: string}> */
    private const TYPE_META = [
        'shout' => ['icon' => 'icon-megaphone', 'action' => 'Publicó un shout'],
        'post' => ['icon' => 'icon-file-text', 'action' => 'Publicó el post'],
        'comment' => ['icon' => 'icon-message-circle', 'action' => 'Comentó en el post'],
        'vote_post' => ['icon' => 'icon-arrow-up', 'action' => 'Dejó puntos en el post'],
        'vote_comment' => ['icon' => 'icon-arrow-up', 'action' => 'Votó un comentario en el post'],
        'favorite' => ['icon' => 'icon-heart', 'action' => 'Añadió a favoritos el post'],
    ];

    private DatabaseInterface $db;

    public function __construct(DatabaseInterface $db)
    {
        $this->db = $db;
    }

    /**
     * Normaliza el valor de ?tipo= a uno de los filtros conocidos.
     * Cualquier valor desconocido cae en «todos».
     */
    public static function normalizeFilter(?string $raw): string
    {
        $raw = strtolower(trim((string) $raw));

        if (isset(self::FILTER_ALIASES[$raw])) {
            return self::FILTER_ALIASES[$raw];
        }

        return in_array($raw, self::FILTERS, true) ? $raw : 'todos';
    }

    /**
     * Actividad reciente del usuario, de la más nueva a la más antigua.
     *
     * @return array<int, array<string, mixed>> Filas ya hidratadas para la vista
     */
    public function getByUser(int $userId, ?string $filter, int $limit = 12, int $viewerId = 0, bool $viewerIsMod = false, bool $viewerCanEditOwn = true, bool $viewerCanDeleteOwn = true): array
    {
        $sources = self::FILTER_SOURCES[self::normalizeFilter($filter)] ?? [];

        if (empty($sources)) {
            return [];
        }

        // Los shouts ocultos solo los ven su autor y los moderadores.
        $includeHidden = $viewerIsMod || ($viewerId > 0 && $viewerId === $userId);

        try {
            $rows = $this->fetchActivity($sources, $userId, $limit, $includeHidden, true);
        } catch (\Throwable $e) {
            // Instalación sin la migración 041: se omite la rama de shouts
            // en vez de romper el feed completo del perfil.
            if (!in_array('shout', $sources, true)) {
                throw $e;
            }

            try {
                // Sin las migraciones 042/043: shouts visibles pero sin
                // adjuntos ni estado de oculto.
                $rows = $this->fetchActivity($sources, $userId, $limit, $includeHidden, false);
            } catch (\Throwable $e2) {
                error_log('ProfileActivityRepository: tabla shouts no disponible (' . $e2->getMessage() . ')');
                $sources = array_values(array_diff($sources, ['shout']));
                $rows = $sources === [] ? [] : $this->fetchActivity($sources, $userId, $limit, true, true);
            }
        }

        $items = array_map(
            fn (array $row): array => $this->hydrate($row, $viewerId, $viewerIsMod, $userId, $viewerCanEditOwn, $viewerCanDeleteOwn),
            $rows
        );

        // Reacciones y comentarios de los shouts del lote (una sola pasada).
        $shoutIds = [];
        foreach ($items as $item) {
            if ($item['type'] === 'shout') {
                $shoutIds[] = $item['sourceId'];
            }
        }
        if ($shoutIds !== []) {
            $counts = (new ShoutRepository($this->db))->interactionCounts($shoutIds, $viewerId);
            foreach ($items as &$item) {
                if ($item['type'] !== 'shout') {
                    continue;
                }
                $interaction = $counts[$item['sourceId']] ?? ['reactions' => 0, 'reacted' => false, 'comments' => 0];
                $item['reactionsCount'] = $interaction['reactions'];
                $item['reactedByViewer'] = $interaction['reacted'];
                $item['commentsCount'] = $interaction['comments'];
            }
            unset($item);
        }

        // Shouts originales citados por los compartidos del lote.
        $sharedIds = [];
        foreach ($items as $item) {
            if ($item['type'] === 'shout' && $item['sharedId'] !== null) {
                $sharedIds[] = $item['sharedId'];
            }
        }
        if ($sharedIds !== []) {
            $shareds = (new ShoutRepository($this->db))->sharedOriginals($sharedIds);
            foreach ($items as &$item) {
                if ($item['type'] !== 'shout' || $item['sharedId'] === null) {
                    continue;
                }
                $original = $shareds[$item['sharedId']] ?? null;
                $canSee = $original !== null
                    && (!$original['isHidden'] || $viewerIsMod || $viewerId === $original['userId']);
                $item['shared'] = $canSee ? $original : null;
                $item['sharedUnavailable'] = !$canSee;
            }
            unset($item);
        }

        return $items;
    }

    /**
     * Ejecuta el UNION de las fuentes pedidas, de la más nueva a la más antigua.
     *
     * @param string[] $sources
     * @return array<int, array<string, mixed>>
     */
    private function fetchActivity(array $sources, int $userId, int $limit, bool $includeHiddenShouts = true, bool $fullShoutColumns = true): array
    {
        $parts = [];
        $params = ['limit' => max(1, $limit)];

        foreach ($sources as $source) {
            $parts[] = $this->sourceQuery($source, $userId, $params, $fullShoutColumns, $includeHiddenShouts);
        }

        $sql = implode("\n                UNION ALL\n                ", $parts)
            . "\n                ORDER BY created_at DESC, source_id DESC\n                LIMIT :limit";

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Actividad agrupada por día (Hoy / Ayer / fecha) para la línea de tiempo.
     *
     * @return array<int, array{label: string, items: array<int, array<string, mixed>>}>
     */
    public function getGroupedByUser(int $userId, ?string $filter, int $limit = 12, int $viewerId = 0, bool $viewerIsMod = false, bool $viewerCanEditOwn = true, bool $viewerCanDeleteOwn = true): array
    {
        $groups = [];

        foreach ($this->getByUser($userId, $filter, $limit, $viewerId, $viewerIsMod, $viewerCanEditOwn, $viewerCanDeleteOwn) as $item) {
            $label = self::dayLabel((int) $item['createdAt']);

            if (!isset($groups[$label])) {
                $groups[$label] = ['label' => $label, 'items' => []];
            }
            $groups[$label]['items'][] = $item;
        }

        return array_values($groups);
    }

    /**
     * Contadores por filtro para las píldoras del feed del perfil.
     *
     * @return array<string, int> Claves: todos, shouts, posts, comentarios, reacciones
     */
    public function countsByUser(int $userId, int $viewerId = 0, bool $viewerIsMod = false): array
    {
        $row = $this->db->fetch(
            "SELECT (SELECT COUNT(*) FROM @posts WHERE user_id = :c_uid_post AND status = 'published') AS posts_count,
                    (SELECT COUNT(*) FROM @comments c INNER JOIN @posts p ON p.id = c.post_id
                     WHERE c.user_id = :c_uid_comment AND c.status = 'approved' AND p.status = 'published') AS comments_count,
                    (SELECT COUNT(*) FROM @votes WHERE user_id = :c_uid_votes) AS votes_count,
                    (SELECT COUNT(*) FROM @favorites WHERE user_id = :c_uid_favorites) AS favorites_count",
            [
                'c_uid_post' => $userId,
                'c_uid_comment' => $userId,
                'c_uid_votes' => $userId,
                'c_uid_favorites' => $userId,
            ]
        ) ?? [];

        $posts = (int) ($row['posts_count'] ?? 0);
        $comments = (int) ($row['comments_count'] ?? 0);
        $reacciones = (int) ($row['votes_count'] ?? 0) + (int) ($row['favorites_count'] ?? 0);
        $includeHidden = $viewerIsMod || ($viewerId > 0 && $viewerId === $userId);
        $shouts = $this->countShouts($userId, $includeHidden);

        return [
            'todos' => $shouts + $posts + $comments + $reacciones,
            'shouts' => $shouts,
            'posts' => $posts,
            'comentarios' => $comments,
            'reacciones' => $reacciones,
        ];
    }

    /**
     * Conteo de shouts; 0 si la tabla todavía no existe (sin migrar).
     * Sin la migración 043 se reintenta sin el filtro de ocultos.
     */
    private function countShouts(int $userId, bool $includeHidden = true): int
    {
        try {
            $filter = $includeHidden ? '' : ' AND is_hidden = 0';
            // Propios + publicados en el muro de este usuario (migración 047).
            $row = $this->db->fetch(
                "SELECT COUNT(*) AS cnt FROM @shouts WHERE (user_id = :c_uid_shout OR wall_user_id = :c_uid_wall){$filter}",
                ['c_uid_shout' => $userId, 'c_uid_wall' => $userId]
            );

            return (int) ($row['cnt'] ?? 0);
        } catch (\Throwable) {
            try {
                $row = $this->db->fetch(
                    'SELECT COUNT(*) AS cnt FROM @shouts WHERE user_id = :c_uid_shout',
                    ['c_uid_shout' => $userId]
                );

                return (int) ($row['cnt'] ?? 0);
            } catch (\Throwable) {
                return 0;
            }
        }
    }

    /**
     * SQL de una fuente de actividad. Cada rama usa su propio parámetro de
     * usuario: PDO con prepares nativos no admite repetir el mismo nombre.
     *
     * @param array<string, mixed> $params Parámetros acumulados de la consulta
     */
    private function sourceQuery(string $source, int $userId, array &$params, bool $fullShoutColumns = true, bool $includeHiddenShouts = true): string
    {
        $param = 'uid_' . $source;
        $params[$param] = $userId;
        $uid = ':' . $param;
        // PDO nativo no admite repetir el mismo placeholder (muro ajeno) ni
        // parámetros que la consulta no usa: solo se registra para shouts
        // con columnas completas, que es donde se emite.
        $uidWall = ':' . $param . '_wall';
        if ($source === 'shout' && $fullShoutColumns) {
            $params[$param . '_wall'] = $userId;
        }

        $columns = "'{$source}' AS type, %s AS source_id, %s AS created_at,
                    %s AS post_title, %s AS post_slug, %s AS excerpt, %s AS body,
                    %s AS post_points, %s AS post_comments_count, %s AS points_given, %s AS comment_id,
                    %s AS attachments, %s AS is_hidden, %s AS shared_shout_id";

        $shoutVisibility = (!$includeHiddenShouts && $fullShoutColumns) ? ' AND s.is_hidden = 0' : '';

        return match ($source) {
            // Con columnas completas (≥042) se incluyen los shouts publicados
            // en el muro de este usuario (≥047) y el autor real de cada uno;
            // sin migrar del todo se degrada a los propios, como hasta ahora.
            'shout' => 'SELECT ' . sprintf(
                $columns,
                's.id', 's.created_at', 'NULL', 'NULL', 'NULL', 's.body',
                'NULL', 'NULL', 'NULL', 'NULL',
                $fullShoutColumns ? 's.attachments' : 'NULL',
                $fullShoutColumns ? 's.is_hidden' : '0',
                $fullShoutColumns ? 's.shared_shout_id' : 'NULL'
            ) . ($fullShoutColumns
                ? ", s.user_id AS shout_author_id, ma.username AS shout_author_username
                   FROM @shouts s
                   LEFT JOIN @members ma ON ma.id = s.user_id
                   WHERE (s.user_id = {$uid} OR s.wall_user_id = {$uidWall}){$shoutVisibility}"
                : " FROM @shouts s
                   WHERE s.user_id = {$uid}{$shoutVisibility}"),
            'post' => 'SELECT ' . sprintf(
                $columns,
                'p.id', 'p.created_at', 'p.title', 'p.slug', 'p.excerpt', 'p.body',
                'p.points', 'p.comments_count', 'NULL', 'NULL', 'NULL', 'NULL', 'NULL'
            ) . " FROM @posts p
                WHERE p.user_id = {$uid} AND p.status = 'published'",
            'comment' => 'SELECT ' . sprintf(
                $columns,
                'c.id', 'c.created_at', 'p.title', 'p.slug', 'NULL', 'c.body',
                'NULL', 'NULL', 'NULL', 'c.id', 'NULL', 'NULL', 'NULL'
            ) . " FROM @comments c
                INNER JOIN @posts p ON p.id = c.post_id
                WHERE c.user_id = {$uid} AND c.status = 'approved' AND p.status = 'published'",
            'vote_post' => 'SELECT ' . sprintf(
                $columns,
                'v.id', 'v.created_at', 'p.title', 'p.slug', 'NULL', 'NULL',
                'NULL', 'NULL', 'v.points', 'NULL', 'NULL', 'NULL', 'NULL'
            ) . " FROM @votes v
                INNER JOIN @posts p ON p.id = v.target_id
                WHERE v.user_id = {$uid} AND v.target_type = 'post' AND p.status = 'published'",
            'vote_comment' => 'SELECT ' . sprintf(
                $columns,
                'v.id', 'v.created_at', 'p.title', 'p.slug', 'NULL', 'c.body',
                'NULL', 'NULL', 'v.points', 'c.id', 'NULL', 'NULL', 'NULL'
            ) . " FROM @votes v
                INNER JOIN @comments c ON c.id = v.target_id
                INNER JOIN @posts p ON p.id = c.post_id
                WHERE v.user_id = {$uid} AND v.target_type = 'comment' AND c.status = 'approved' AND p.status = 'published'",
            'favorite' => 'SELECT ' . sprintf(
                $columns,
                'f.id', 'f.created_at', 'p.title', 'p.slug', 'NULL', 'NULL',
                'NULL', 'NULL', 'NULL', 'NULL', 'NULL', 'NULL', 'NULL'
            ) . " FROM @favorites f
                INNER JOIN @posts p ON p.id = f.post_id
                WHERE f.user_id = {$uid} AND p.status = 'published'",
            default => '',
        };
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function hydrate(array $row, int $viewerId = 0, bool $viewerIsMod = false, int $profileUserId = 0, bool $viewerCanEditOwn = true, bool $viewerCanDeleteOwn = true): array
    {
        $type = (string) ($row['type'] ?? 'post');
        $meta = self::TYPE_META[$type] ?? self::TYPE_META['post'];
        $createdAt = (int) ($row['created_at'] ?? 0);
        $postSlug = (string) ($row['post_slug'] ?? '');
        $commentId = isset($row['comment_id']) ? (int) $row['comment_id'] : null;
        $excerpt = isset($row['excerpt']) && $row['excerpt'] !== '' ? (string) $row['excerpt'] : null;
        $body = isset($row['body']) && $row['body'] !== '' ? (string) $row['body'] : null;
        // En un shout en muro ajeno el autor no es el dueño del perfil.
        $shoutAuthorId = $type === 'shout' && isset($row['shout_author_id'])
            ? (int) $row['shout_author_id']
            : $profileUserId;
        $shoutAuthorUsername = $type === 'shout' && $shoutAuthorId !== $profileUserId
            ? (string) ($row['shout_author_username'] ?? '')
            : '';

        return [
            'type' => $type,
            'icon' => $meta['icon'],
            'action' => $meta['action'],
            'sourceId' => (int) ($row['source_id'] ?? 0),
            'createdAt' => $createdAt,
            'timeAgo' => self::timeAgo($createdAt),
            'postTitle' => (string) ($row['post_title'] ?? ''),
            'postSlug' => $postSlug,
            'url' => $type === 'shout'
                ? '#shout-' . (int) ($row['source_id'] ?? 0)
                : ($postSlug !== '' ? '/posts/' . $postSlug . ($commentId !== null ? '#comment-' . $commentId : '') : '#'),
            'excerpt' => $excerpt,
            'body' => $body,
            'text' => $excerpt ?? $body,
            'textHtml' => $type === 'shout' && $body !== null ? ShoutRepository::linkify($body) : null,
            'attachments' => $type === 'shout'
                ? ShoutRepository::decodeAttachments($row['attachments'] ?? null)
                : [],
            'isHidden' => $type === 'shout' && (int) ($row['is_hidden'] ?? 0) === 1,
            // Se completan en lote en getByUser() desde shout_reactions/shout_comments.
            'reactionsCount' => 0,
            'reactedByViewer' => false,
            'commentsCount' => 0,
            'canEdit' => $type === 'shout'
                && ($viewerIsMod || ($viewerCanEditOwn && $viewerId > 0 && $viewerId === $shoutAuthorId)),
            'canDelete' => $type === 'shout'
                && ($viewerIsMod || ($viewerCanDeleteOwn && $viewerId > 0 && $viewerId === $shoutAuthorId)),
            'shoutAuthorId' => $shoutAuthorId,
            'shoutAuthorUsername' => $shoutAuthorUsername,
            'canModerate' => $type === 'shout' && $viewerIsMod,
            'sharedId' => $type === 'shout' && !empty($row['shared_shout_id'])
                ? (int) $row['shared_shout_id']
                : null,
            // Se completan en lote abajo (sharedOriginals).
            'shared' => null,
            'sharedUnavailable' => false,
            'postPoints' => isset($row['post_points']) ? (int) $row['post_points'] : null,
            'postCommentsCount' => isset($row['post_comments_count']) ? (int) $row['post_comments_count'] : null,
            'pointsGiven' => isset($row['points_given']) ? (int) $row['points_given'] : null,
            'commentId' => $commentId,
        ];
    }

    private static function timeAgo(int $timestamp): string
    {
        return ShoutRepository::timeAgo($timestamp);
    }

    private static function dayLabel(int $timestamp): string
    {
        $today = strtotime('today');
        $date = strtotime(date('Y-m-d', $timestamp));

        if ($date === $today) return 'Hoy';
        if ($date === $today - 86400) return 'Ayer';

        return date('d/m/Y', $timestamp);
    }
}
