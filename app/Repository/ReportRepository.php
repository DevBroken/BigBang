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
 * Lectura/escritura de la tabla compartida `reports` para el panel de
 * administración (las altas siguen viviendo en cada repositorio: fotos,
 * shouts y usuarios).
 */
final class ReportRepository
{
    /** @var string[] */
    public const STATUSES = ['pending', 'reviewed', 'dismissed', 'actioned'];

    private DatabaseInterface $db;

    public function __construct(DatabaseInterface $db)
    {
        $this->db = $db;
    }

    public function countByStatus(string $status): int
    {
        $row = $this->db->fetch(
            'SELECT COUNT(*) AS cnt FROM @reports WHERE status = :status',
            ['status' => $status]
        );

        return (int) ($row['cnt'] ?? 0);
    }

    /**
     * Denuncias recientes, pendientes primero. Cada fila ya trae la
     * etiqueta y el enlace al contenido denunciado cuando se puede.
     *
     * @return array<int, array<string, mixed>>
     */
    public function latest(?string $status = null, int $limit = 100): array
    {
        $params = [];
        $where = '';
        if ($status !== null && in_array($status, self::STATUSES, true)) {
            $where = 'WHERE r.status = :status';
            $params['status'] = $status;
        }
        $params['limit'] = max(1, min(200, $limit));

        $rows = $this->db->fetchAll(
            "SELECT r.id, r.target_id, r.description, r.status, r.created_at, r.reviewed_at,
                    tt.slug AS type_slug, tt.name AS type_name,
                    rr.name AS reason_name,
                    rep.username AS reporter_name,
                    p.title AS post_title, p.slug AS post_slug,
                    ph.title AS photo_title,
                    tu.username AS target_username,
                    c.post_id AS comment_post_id, cp.slug AS comment_post_slug
             FROM @reports r
             JOIN @report_target_types tt ON tt.id = r.target_type_id
             JOIN @report_reasons rr ON rr.id = r.reason_id
             JOIN @members rep ON rep.id = r.reporter_id
             LEFT JOIN @posts p ON tt.slug = 'post' AND p.id = r.target_id
             LEFT JOIN @photos ph ON tt.slug = 'photo' AND ph.id = r.target_id
             LEFT JOIN @members tu ON tt.slug = 'user' AND tu.id = r.target_id
             LEFT JOIN @comments c ON tt.slug = 'comment' AND c.id = r.target_id
             LEFT JOIN @posts cp ON cp.id = c.post_id
             {$where}
             ORDER BY (r.status = 'pending') DESC, r.id DESC
             LIMIT :limit",
            $params
        );

        return array_map(fn (array $row): array => $this->present($row), $rows);
    }

    public function updateStatus(int $id, string $status, int $reviewerId): void
    {
        if (!in_array($status, self::STATUSES, true)) {
            return;
        }

        $this->db->update('reports', [
            'status' => $status,
            'reviewed_by' => $reviewerId,
            'reviewed_at' => time(),
        ], 'id = :id', ['id' => $id]);
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function present(array $row): array
    {
        $typeSlug = (string) ($row['type_slug'] ?? '');
        $targetId = (int) ($row['target_id'] ?? 0);

        $label = $row['type_name'] . ' #' . $targetId;
        $url = null;

        if ($typeSlug === 'post' && !empty($row['post_title'])) {
            $label = (string) $row['post_title'];
            $url = '/posts/' . ($row['post_slug'] ?: $targetId);
        } elseif ($typeSlug === 'photo' && !empty($row['photo_title'])) {
            $label = (string) $row['photo_title'];
            $url = '/fotos/' . $targetId;
        } elseif ($typeSlug === 'user' && !empty($row['target_username'])) {
            $label = (string) $row['target_username'];
            $url = '/perfil/' . $row['target_username'];
        } elseif ($typeSlug === 'comment' && !empty($row['comment_post_slug'])) {
            $label = 'Comentario en ' . $row['comment_post_slug'];
            $url = '/posts/' . $row['comment_post_slug'];
        } elseif ($typeSlug === 'message') {
            $url = '/mensajes/' . $targetId;
        } elseif ($typeSlug === 'photo') {
            $url = '/fotos/' . $targetId;
        }

        return [
            'id' => (int) $row['id'],
            'typeSlug' => $typeSlug,
            'typeName' => (string) ($row['type_name'] ?? ''),
            'targetId' => $targetId,
            'targetLabel' => $label,
            'targetUrl' => $url,
            'reasonName' => (string) ($row['reason_name'] ?? ''),
            'description' => $row['description'] ?? null,
            'reporterName' => (string) ($row['reporter_name'] ?? ''),
            'status' => (string) ($row['status'] ?? ''),
            'createdAt' => (string) ($row['created_at'] ?? ''),
        ];
    }
}
