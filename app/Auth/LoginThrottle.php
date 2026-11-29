<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Auth
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Auth;

use App\Database\DatabaseInterface;
use App\Repository\SettingsRepository;

/**
 * Bounded authentication throttling backed by the login_attempts table.
 *
 * Keys are SHA-256 hashes so no raw identifier or IP is stored, and the
 * configured thresholds come from the existing `security` settings group.
 */
final class LoginThrottle
{
    private DatabaseInterface $db;
    private int $maxAttempts;
    private int $lockMinutes;

    public function __construct(DatabaseInterface $db, SettingsRepository $settings)
    {
        $this->db = $db;

        try {
            $configuredAttempts = (int) ($settings->get('security', 'login_attempts') ?? 5);
            $configuredMinutes = (int) ($settings->get('security', 'lockout_duration') ?? 30);
        } catch (\Throwable $e) {
            $configuredAttempts = 5;
            $configuredMinutes = 30;
        }

        $this->maxAttempts = max(1, min(20, $configuredAttempts));
        $this->lockMinutes = max(1, min(1440, $configuredMinutes));
    }

    public function isLocked(string $scope, string $subject): bool
    {
        try {
            $row = $this->row($scope, $subject);
            if ($row === null || empty($row['locked_until'])) {
                return false;
            }

            $until = strtotime((string) $row['locked_until']);
            if ($until !== false && $until > time()) {
                return true;
            }

            // An expired lockout starts a fresh window.
            $this->clear($scope, $subject);
        } catch (\Throwable $e) {
            // Migration not applied yet: fail open rather than break login.
            return false;
        }

        return false;
    }

    public function recordFailure(string $scope, string $subject): void
    {
        try {
            $row = $this->row($scope, $subject);
            $attempts = $row === null ? 1 : (int) $row['attempts'] + 1;
            $lockedUntil = $attempts >= $this->maxFor($scope)
                ? date('Y-m-d H:i:s', time() + $this->lockMinutes * 60)
                : null;
            $now = date('Y-m-d H:i:s');

            if ($row === null) {
                $this->db->insert('login_attempts', [
                    'attempt_key' => $this->key($scope, $subject),
                    'attempts' => $attempts,
                    'locked_until' => $lockedUntil,
                    'last_attempt_at' => $now,
                ]);
                return;
            }

            $this->db->update(
                'login_attempts',
                [
                    'attempts' => $attempts,
                    'locked_until' => $lockedUntil,
                    'last_attempt_at' => $now,
                ],
                'attempt_key = :k',
                ['k' => $this->key($scope, $subject)]
            );
        } catch (\Throwable $e) {
            // Fail open: throttling is defense in depth, not the login itself.
        }
    }

    public function clear(string $scope, string $subject): void
    {
        try {
            $this->db->delete('login_attempts', 'attempt_key = :k', ['k' => $this->key($scope, $subject)]);
        } catch (\Throwable $e) {
            // Ignore: nothing to clear if the table is unavailable.
        }
    }

    /**
     * Read-only availability checks tolerate more volume than password guesses.
     */
    private function maxFor(string $scope): int
    {
        return $scope === 'lookup' ? 30 : $this->maxAttempts;
    }

    private function row(string $scope, string $subject): ?array
    {
        return $this->db->fetch(
            'SELECT attempts, locked_until FROM @login_attempts WHERE attempt_key = :k',
            ['k' => $this->key($scope, $subject)]
        );
    }

    private function key(string $scope, string $subject): string
    {
        return hash('sha256', $scope . '|' . mb_strtolower($subject));
    }
}
