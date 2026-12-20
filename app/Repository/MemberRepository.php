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
 * Member Repository
 */
final class MemberRepository
{
    private DatabaseInterface $db;

    public function __construct(DatabaseInterface $db)
    {
        $this->db = $db;
    }

    public function getDb(): DatabaseInterface
    {
        return $this->db;
    }

    public function findById(int $id): ?Member
    {
        $row = $this->db->fetch(
            "SELECT * FROM @members WHERE id = :id",
            ['id' => $id]
        );

        return $row ? $this->hydrate($row) : null;
    }

    public function findByUsername(string $username): ?Member
    {
        $row = $this->db->fetch(
            "SELECT * FROM @members WHERE username = :username",
            ['username' => $username]
        );

        return $row ? $this->hydrate($row) : null;
    }

    public function findByEmail(string $email): ?Member
    {
        $row = $this->db->fetch(
            "SELECT * FROM @members WHERE email = :email",
            ['email' => $email]
        );

        return $row ? $this->hydrate($row) : null;
    }

    public function getConfig(int $id): ?array
    {
        return $this->db->fetch(
            "SELECT * FROM @member_config WHERE user_id = :uid",
            ['uid' => $id]
        ) ?: null;
    }

    public function create(Member $member): int
    {
        $id = $this->db->insert('members', [
            'username' => $member->username,
            'email' => $member->email,
            'password' => $member->password,
            'role' => $member->role,
            'rank_id' => $member->rankId,
            'register_ip' => $member->registerIp,
            'registered_at' => $member->registeredAt,
            'is_active' => $member->isActive ? 1 : 0,
        ]);

        $this->db->insert('member_config', [
            'user_id' => $id,
        ]);

        return $id;
    }

    public function updateLastLogin(int $id, string $ip): void
    {
        $this->db->update(
            'members',
            [
                'last_login' => time(),
                'last_ip' => $ip,
                'last_active' => time(),
            ],
            'id = :id',
            ['id' => $id]
        );
    }

    public function updateLastActive(int $id): void
    {
        $this->db->update(
            'members',
            ['last_active' => time()],
            'id = :id',
            ['id' => $id]
        );
    }

    public function updatePassword(int $id, string $passwordHash): void
    {
        $this->db->update(
            'members',
            ['password' => $passwordHash],
            'id = :id',
            ['id' => $id]
        );
    }

    public function updateConfig(int $id, array $data): void
    {
        $configData = [];

        $allowedFields = [
            'bio', 'website', 'location', 'gender', 'country_code', 'birthdate', 'signature',
            'privacy_profile', 'privacy_posts', 'privacy_comments', 'privacy_messages', 'privacy_wall',
            'two_factor_enabled', 'two_factor_secret', 'two_factor_backup_codes',
            'notification_prefs', 'theme_preference',
        ];

        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $configData[$field] = $data[$field];
            }
        }

        if (isset($data['social_links'])) {
            $configData['social_links'] = is_string($data['social_links'])
                ? $data['social_links']
                : json_encode($data['social_links']);
        }

        if (empty($configData)) {
            return;
        }

        $existing = $this->getConfig($id);

        try {
            if ($existing === null) {
                $configData['user_id'] = $id;
                $this->db->insert('member_config', $configData);
            } else {
                $this->db->update(
                    'member_config',
                    $configData,
                    'user_id = :uid',
                    ['uid' => $id]
                );
            }
        } catch (\Throwable $e) {
            // Sin la migración 047 la columna privacy_wall no existe:
            // se guarda todo lo demás y esa preferencia queda en su default.
            if (!isset($configData['privacy_wall'])) {
                throw $e;
            }
            unset($configData['privacy_wall']);
            if ($existing === null) {
                $this->db->insert('member_config', $configData);
            } else {
                $this->db->update(
                    'member_config',
                    $configData,
                    'user_id = :uid',
                    ['uid' => $id]
                );
            }
        }
    }

    public function updateUsername(int $id, string $username): void
    {
        $this->db->update(
            'members',
            ['username' => $username],
            'id = :id',
            ['id' => $id]
        );
    }

    public function updateEmail(int $id, string $email): void
    {
        $this->db->update(
            'members',
            ['email' => $email],
            'id = :id',
            ['id' => $id]
        );
    }

    public function updateAvatar(int $id, string $avatarPath): void
    {
        $this->db->update(
            'member_config',
            ['avatar' => $avatarPath],
            'user_id = :uid',
            ['uid' => $id]
        );
    }

    public function updateCover(int $id, string $coverPath): void
    {
        $this->db->update(
            'member_config',
            ['cover' => $coverPath],
            'user_id = :uid',
            ['uid' => $id]
        );
    }

    public function existsByUsername(string $username, ?int $excludeId = null): bool
    {
        $sql = "SELECT COUNT(*) as cnt FROM @members WHERE username = :username";
        $params = ['username' => $username];

        if ($excludeId !== null) {
            $sql .= " AND id != :exclude_id";
            $params['exclude_id'] = $excludeId;
        }

        $result = $this->db->fetch($sql, $params);
        return ($result['cnt'] ?? 0) > 0;
    }

    public function existsByEmail(string $email, ?int $excludeId = null): bool
    {
        $sql = "SELECT COUNT(*) as cnt FROM @members WHERE email = :email";
        $params = ['email' => $email];

        if ($excludeId !== null) {
            $sql .= " AND id != :exclude_id";
            $params['exclude_id'] = $excludeId;
        }

        $result = $this->db->fetch($sql, $params);
        return ($result['cnt'] ?? 0) > 0;
    }

    public function count(): int
    {
        return $this->db->count('members');
    }

    public function countByCondition(string $condition): int
    {
        return $this->db->count('members', $condition);
    }

    public function findRecent(int $limit = 5): array
    {
        $stmt = $this->db->query(
            "SELECT id, username, email, role, is_active, is_banned, registered_at, created_at
             FROM @members ORDER BY registered_at DESC LIMIT :limit",
            ['limit' => $limit]
        );
        return $stmt->fetchAll();
    }

    /**
     * Usuarios que siguen al perfil (sidebar del perfil público).
     *
     * @return array<int, array{id: int, username: string, role: string, avatar: ?string}>
     */
    public function getFollowers(int $userId, int $limit = 16): array
    {
        $sql = "SELECT u.id, u.username, u.role, mc.avatar
                FROM @follows f
                INNER JOIN @members u ON u.id = f.user_id
                LEFT JOIN @member_config mc ON mc.user_id = u.id
                WHERE f.target_id = :uid
                  AND f.type = 'user'
                  AND u.is_active = 1
                  AND u.is_banned = 0
                ORDER BY f.created_at DESC
                LIMIT :limit";

        $stmt = $this->db->query($sql, ['uid' => $userId, 'limit' => $limit]);
        return $stmt->fetchAll();
    }

    public function countFollowers(int $userId): int
    {
        $row = $this->db->fetch(
            'SELECT COUNT(*) AS cnt FROM @follows WHERE target_id = :uid AND type = \'user\'',
            ['uid' => $userId]
        );

        return (int) ($row['cnt'] ?? 0);
    }

    /**
     * Usuarios a los que el perfil sigue (sidebar del perfil público).
     *
     * @return array<int, array{id: int, username: string, role: string, avatar: ?string}>
     */
    public function getFollowing(int $userId, int $limit = 16): array
    {
        $sql = "SELECT u.id, u.username, u.role, mc.avatar
                FROM @follows f
                INNER JOIN @members u ON u.id = f.target_id
                LEFT JOIN @member_config mc ON mc.user_id = u.id
                WHERE f.user_id = :uid
                  AND f.type = 'user'
                  AND u.is_active = 1
                  AND u.is_banned = 0
                ORDER BY f.created_at DESC
                LIMIT :limit";

        $stmt = $this->db->query($sql, ['uid' => $userId, 'limit' => $limit]);
        return $stmt->fetchAll();
    }

    public function getTop(int $limit = 5, string $period = 'week'): array
    {
        $where = "m.is_active = 1 AND m.is_banned = 0";
        $params = ['limit' => $limit];

        switch ($period) {
            case 'month':
                $where .= " AND m.created_at >= :period_start";
                $params['period_start'] = time() - 2592000;
                break;
            case 'all':
                break;
            default: // week
                $where .= " AND m.created_at >= :period_start";
                $params['period_start'] = time() - 604800;
                break;
        }

        $stmt = $this->db->query(
            "SELECT m.id, m.username, m.role, m.points, m.posts_count, m.comments_count, mc.avatar
             FROM @members m
             LEFT JOIN @member_config mc ON mc.user_id = m.id
             WHERE {$where}
             ORDER BY m.points DESC, m.posts_count DESC
             LIMIT :limit",
            $params
        );
        $rows = $stmt->fetchAll();

        foreach ($rows as &$row) {
            $row['avatarUrl'] = Member::avatarUrl($row['avatar'] ?? null, 64);
            $row['avatarFallback'] = Member::avatarFallback($row['avatar'] ?? null, 64);
        }
        unset($row);

        return $rows;
    }

    public function paginate(string $search = '', string $role = '', int $limit = 20, ?array $cursor = null): array
    {
        $params = [];
        $where = [];

        if (!empty($search)) {
            $where[] = "(username LIKE :search OR email LIKE :search2)";
            $params['search'] = '%' . $search . '%';
            $params['search2'] = '%' . $search . '%';
        }

        if (!empty($role)) {
            $where[] = "role = :role";
            $params['role'] = $role;
        }

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        if ($cursor !== null) {
            $whereClause .= (!empty($where) ? ' AND ' : 'WHERE ') . "(registered_at < :cursor_date OR (registered_at = :cursor_date2 AND id < :cursor_id))";
            $params['cursor_date'] = $cursor['registered_at'];
            $params['cursor_date2'] = $cursor['registered_at'];
            $params['cursor_id'] = $cursor['id'];
        }

        $params['limit'] = $limit + 1;

        $stmt = $this->db->query(
            "SELECT id, username, email, role, is_active, is_banned, registered_at, created_at
             FROM @members {$whereClause}
             ORDER BY registered_at DESC, id DESC
             LIMIT :limit",
            $params
        );
        $rows = $stmt->fetchAll();

        $hasMore = count($rows) > $limit;
        if ($hasMore) {
            array_pop($rows);
        }

        $nextCursor = null;
        if ($hasMore && !empty($rows)) {
            $last = end($rows);
            $nextCursor = [
                'id' => (int) $last['id'],
                'registered_at' => $last['registered_at'],
            ];
        }

        return [
            'items' => $rows,
            'next_cursor' => $nextCursor,
        ];
    }

    public function updateRole(int $id, string $role): void
    {
        $this->db->update('members', ['role' => $role], 'id = :id', ['id' => $id]);
    }

    public function setBanned(int $id, bool $banned): void
    {
        $this->db->update('members', ['is_banned' => $banned ? 1 : 0], 'id = :id', ['id' => $id]);
    }

    public function setActive(int $id, bool $active): void
    {
        $this->db->update('members', ['is_active' => $active ? 1 : 0], 'id = :id', ['id' => $id]);
    }

    public function findWithConfig(int $id): ?Member
    {
        $row = $this->fetchWithConfigRow('m.id = :id', ['id' => $id]);

        return $row ? $this->hydrateWithConfig($row) : null;
    }

    public function findByUsernameWithConfig(string $username): ?Member
    {
        $row = $this->fetchWithConfigRow('m.username = :username', ['username' => $username]);

        return $row ? $this->hydrateWithConfig($row) : null;
    }

    /**
     * Fila de miembro + config. Si falta la migración 047 (columna
     * privacy_wall), reintenta sin esa columna: el resto del sitio —
     * incluido /upgrade.php, que carga al usuario para autorizar — debe
     * poder correr antes de migrar.
     */
    private function fetchWithConfigRow(string $where, array $params): ?array
    {
        $select = static fn (bool $withWall): string => sprintf(
            "SELECT m.*, mc.avatar, mc.cover, mc.bio, mc.website, mc.location,
                    mc.gender, mc.country_code, mc.birthdate, mc.signature, mc.social_links,
                    mc.privacy_profile, mc.privacy_posts, mc.privacy_comments, mc.privacy_messages%s,
                    mc.two_factor_enabled, mc.two_factor_secret, mc.two_factor_backup_codes,
                    mc.notification_prefs, mc.theme_preference
             FROM @members m
             LEFT JOIN @member_config mc ON mc.user_id = m.id
             WHERE %s",
            $withWall ? ', mc.privacy_wall' : '',
            $where
        );

        try {
            return $this->db->fetch($select(true), $params);
        } catch (\Throwable) {
            return $this->db->fetch($select(false), $params);
        }
    }

    private function hydrate(array $row): Member
    {
        $member = new Member();
        $member->id = (int) $row['id'];
        $member->username = $row['username'];
        $member->email = $row['email'];
        $member->password = $row['password'];
        $member->role = $row['role'];
        $member->rankId = (int) $row['rank_id'];
        $member->points = (int) $row['points'];
        $member->postsCount = (int) $row['posts_count'];
        $member->commentsCount = (int) $row['comments_count'];
        $member->isActive = (bool) $row['is_active'];
        $member->isBanned = (bool) $row['is_banned'];
        $member->registerIp = $row['register_ip'];
        $member->lastIp = $row['last_ip'] ?? null;
        $member->lastActive = (int) $row['last_active'];
        $member->lastLogin = $row['last_login'] !== null ? (int) $row['last_login'] : null;
        $member->registeredAt = (int) $row['registered_at'];
        $member->createdAt = $row['created_at'];
        $member->updatedAt = $row['updated_at'];
        return $member;
    }

    private function hydrateWithConfig(array $row): Member
    {
        $member = $this->hydrate($row);

        $member->avatar = $row['avatar'] ?? '';
        $member->cover = $row['cover'] ?? '';
        $member->bio = $row['bio'] ?? '';
        $member->website = $row['website'] ?? '';
        $member->location = $row['location'] ?? '';
        $member->gender = $row['gender'] ?? 'none';
        $member->countryCode = $row['country_code'] ?? 'XX';
        $member->birthdate = $row['birthdate'] ?? null;
        $member->signature = $row['signature'] ?? '';

        if (!empty($row['social_links'])) {
            $decoded = json_decode($row['social_links'], true);
            $member->socialLinks = is_array($decoded) ? $decoded : [];
        }

        // Settings fields
        $member->privacyProfile = $row['privacy_profile'] ?? 'public';
        $member->privacyPosts = $row['privacy_posts'] ?? 'public';
        $member->privacyComments = $row['privacy_comments'] ?? 'public';
        $member->privacyMessages = $row['privacy_messages'] ?? 'everyone';
        $member->privacyWall = $row['privacy_wall'] ?? 'everyone';
        $member->twoFactorEnabled = (bool) ($row['two_factor_enabled'] ?? 0);
        $member->twoFactorSecret = $row['two_factor_secret'] ?? null;
        $member->twoFactorBackupCodes = $row['two_factor_backup_codes'] ?? null;
        $member->themePreference = $row['theme_preference'] ?? null;

        if (!empty($row['notification_prefs'])) {
            $decoded = json_decode($row['notification_prefs'], true);
            $member->notificationPrefs = is_array($decoded) ? $decoded : [];
        }

        return $member;
    }
}
