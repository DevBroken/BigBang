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

use PHPMailer\PHPMailer\PHPMailer;

/**
 * Minimal SMTP mailer using the MAIL_* settings already present in .env.
 *
 * Returns false (without throwing) when SMTP is not configured, so the
 * application keeps working on installs that have no outgoing mail yet.
 */
final class Mailer
{
    public function send(string $to, string $toName, string $subject, string $htmlBody): bool
    {
        $host = (string) ($_ENV['MAIL_HOST'] ?? '');
        $username = (string) ($_ENV['MAIL_USERNAME'] ?? '');

        if ($host === '' || $host === 'null' || $username === '' || $username === 'null') {
            return false;
        }

        try {
            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = $host;
            $mail->Port = (int) ($_ENV['MAIL_PORT'] ?? 587);
            $mail->SMTPAuth = true;
            $mail->Username = $username;
            $mail->Password = (string) ($_ENV['MAIL_PASSWORD'] ?? '');

            $encryption = strtolower((string) ($_ENV['MAIL_ENCRYPTION'] ?? 'tls'));
            $mail->SMTPSecure = $encryption === 'ssl'
                ? PHPMailer::ENCRYPTION_SMTPS
                : PHPMailer::ENCRYPTION_STARTTLS;

            $fromAddress = (string) ($_ENV['MAIL_FROM_ADDRESS'] ?? 'noreply@localhost');
            $fromName = (string) ($_ENV['MAIL_FROM_NAME'] ?? 'BigBang');
            $mail->setFrom($fromAddress, $fromName);
            $mail->addAddress($to, $toName);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $htmlBody;

            return $mail->send();
        } catch (\Throwable $e) {
            return false;
        }
    }
}
