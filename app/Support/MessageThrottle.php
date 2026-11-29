<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Support
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Support;

use App\Database\DatabaseInterface;
use App\Repository\SettingsRepository;

/**
 * Rate limiting por ventana fija para envío de mensajes.
 *
 * Falla en abierto si la tabla no existe: es defensa en profundidad, no un
 * bloqueo funcional del sitio.
 */
final class MessageThrottle
{
    private DatabaseInterface $db;
    private int $perUser;
    private int $perIp;

    public function __construct(DatabaseInterface $db, SettingsRepository $settings)
    {
        $this->db = $db;

        try {
            $this->perUser = max(1, min(200, (int) ($settings->get('security', 'messages_per_hour') ?? 30)));
            $this->perIp = max(1, min(500, (int) ($settings->get('security', 'messages_per_ip_hour') ?? 90)));
        } catch (\Throwable $e) {
            $this->perUser = 30;
            $this->perIp = 90;
        }
    }

    /**
     * Comprueba ambos scopes y, si pasan, incrementa los contadores.
     *
     * @return array{ok:bool,error:?string}
     */
    public function allow(int $userId, string $ip): array
    {
        $window = 3600;

        foreach ([
            ['message_user', (string) $userId, $this->perUser, 'Demasiados mensajes en poco tiempo. Espera un momento.'],
            ['message_ip', $ip, $this->perIp, 'Demasiados mensajes desde esta conexión. Espera un momento.'],
        ] as [$scope, $subject, $limit, $error]) {
            if (!$this->hit((string) $scope, $subject, $limit, $window)) {
                return ['ok' => false, 'error' => $error];
            }
        }

        return ['ok' => true, 'error' => null];
    }

    private function hit(string $scope, string $subject, int $limit, int $window): bool
    {
        try {
            $hash = hash('sha256', $scope . '|' . $subject);
            $row = $this->db->fetch(
                'SELECT window_start, hits FROM @rate_limits WHERE scope = :s AND subject_hash = :h LIMIT 1',
                ['s' => $scope, 'h' => $hash]
            );

            $now = time();
            if ($row === null) {
                $this->db->insert('rate_limits', [
                    'scope' => $scope,
                    'subject_hash' => $hash,
                    'window_start' => $now,
                    'hits' => 1,
                ]);
                return true;
            }

            $started = (int) $row['window_start'];
            $hits = $started + $window <= $now ? 0 : (int) $row['hits'];
            if ($hits >= $limit) {
                return false;
            }

            $this->db->update(
                'rate_limits',
                ['window_start' => $started + $window <= $now ? $now : $started, 'hits' => $hits + 1],
                'scope = :s AND subject_hash = :h',
                ['s' => $scope, 'h' => $hash]
            );

            return true;
        } catch (\Throwable $e) {
            return true;
        }
    }
}
