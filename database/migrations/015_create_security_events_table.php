<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Database\Migrations
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

use App\Database\Migration;

/**
 * Migration: Create security_events table (audit log for authentication/security events)
 */
return new class extends Migration
{
    public function up(): void
    {
        // security_event_types: login_failed, login_success, logout, password_change, email_change, 2fa_enabled, 2fa_disabled, account_locked, account_unlocked, etc.
        $this->createTable('security_event_types', function () {
            return <<<'SQL'
                id          SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                slug        VARCHAR(50) NOT NULL UNIQUE,
                name        VARCHAR(100) NOT NULL,
                description VARCHAR(255) NULL,
                severity    ENUM('info','low','medium','high','critical') NOT NULL DEFAULT 'info',
                is_active   TINYINT(1) NOT NULL DEFAULT 1,
                sort_order  SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            SQL;
        });

        // Insert default event types
        $eventTypes = [
            ['slug' => 'login_failed', 'name' => 'Inicio fallido', 'description' => 'Intento de inicio de sesión con credenciales incorrectas', 'severity' => 'medium', 'sort_order' => 1],
            ['slug' => 'login_success', 'name' => 'Inicio exitoso', 'description' => 'Inicio de sesión correcto', 'severity' => 'info', 'sort_order' => 2],
            ['slug' => 'logout', 'name' => 'Cierre de sesión', 'description' => 'Usuario cerró sesión voluntariamente', 'severity' => 'info', 'sort_order' => 3],
            ['slug' => 'password_change', 'name' => 'Cambio de contraseña', 'description' => 'Usuario cambió su contraseña', 'severity' => 'high', 'sort_order' => 4],
            ['slug' => 'email_change', 'name' => 'Cambio de email', 'description' => 'Usuario cambió su dirección de email', 'severity' => 'high', 'sort_order' => 5],
            ['slug' => '2fa_enabled', 'name' => '2FA activado', 'description' => 'Usuario activó autenticación de dos factores', 'severity' => 'info', 'sort_order' => 6],
            ['slug' => '2fa_disabled', 'name' => '2FA desactivado', 'description' => 'Usuario desactivó autenticación de dos factores', 'severity' => 'medium', 'sort_order' => 7],
            ['slug' => 'account_locked', 'name' => 'Cuenta bloqueada', 'description' => 'Cuenta bloqueada por intentos fallidos', 'severity' => 'high', 'sort_order' => 8],
            ['slug' => 'account_unlocked', 'name' => 'Cuenta desbloqueada', 'description' => 'Cuenta desbloqueada por admin o expiración', 'severity' => 'info', 'sort_order' => 9],
            ['slug' => 'password_reset_request', 'name' => 'Solicitud de reset', 'description' => 'Solicitud de restablecimiento de contraseña', 'severity' => 'medium', 'sort_order' => 10],
            ['slug' => 'password_reset', 'name' => 'Contraseña restablecida', 'description' => 'Contraseña restablecida mediante token', 'severity' => 'high', 'sort_order' => 11],
            ['slug' => 'suspicious_activity', 'name' => 'Actividad sospechosa', 'description' => 'Actividad detectada como sospechosa (ej. login desde nueva ubicación)', 'severity' => 'high', 'sort_order' => 12],
        ];
        if ($this->db->count('security_event_types') > 0) {
            return;
        }
        foreach ($eventTypes as $t) {
            $this->db->insert('security_event_types', $t);
        }

        // security_events table - main audit log
        $this->createTable('security_events', function () {
            return <<<'SQL'
                id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id         BIGINT UNSIGNED NULL,
                event_type_id   SMALLINT UNSIGNED NOT NULL,
                ip_address      VARBINARY(16) NOT NULL,
                user_agent      VARCHAR(500) NULL,
                details         JSON NULL,
                created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_security_events_user (user_id),
                INDEX idx_security_events_type (event_type_id),
                INDEX idx_security_events_ip (ip_address),
                INDEX idx_security_events_created (created_at),
                INDEX idx_security_events_user_created (user_id, created_at)
            SQL;
        });

        // Add foreign keys
        $this->db->query(
            "ALTER TABLE {$this->table('security_events')} ADD CONSTRAINT fk_security_events_user FOREIGN KEY (user_id) REFERENCES {$this->table('members')}(id) ON DELETE SET NULL ON UPDATE CASCADE"
        );
        $this->db->query(
            "ALTER TABLE {$this->table('security_events')} ADD CONSTRAINT fk_security_events_type FOREIGN KEY (event_type_id) REFERENCES {$this->table('security_event_types')}(id) ON DELETE RESTRICT ON UPDATE CASCADE"
        );
    }

    public function down(): void
    {
        $this->db->query("DROP TABLE IF EXISTS {$this->table('security_events')}");
        $this->db->query("DROP TABLE IF EXISTS {$this->table('security_event_types')}");
    }
};