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

/**
 * Simple file-based logger
 *
 * Stores logs in storage/logs/ with daily rotation.
 * Levels: debug, info, warning, error, critical
 */
final class Logger
{
    private const LEVELS = [
        'debug'     => 0,
        'info'      => 1,
        'warning'   => 2,
        'error'     => 3,
        'critical'  => 4,
    ];

    private string $logDir;
    private string $channel;
    private int $minLevel;

    public function __construct(?string $logDir = null, string $channel = 'app', string $minLevel = 'debug')
    {
        $this->logDir = $logDir ?? (defined('BASE_PATH') ? BASE_PATH . '/storage/logs' : dirname(__DIR__, 2) . '/storage/logs');
        $this->channel = $channel;
        $this->minLevel = self::LEVELS[$minLevel] ?? 0;

        if (!is_dir($this->logDir)) {
            @mkdir($this->logDir, 0775, true);
        }
    }

    public function debug(string $message, array $context = []): void
    {
        $this->log('debug', $message, $context);
    }

    public function info(string $message, array $context = []): void
    {
        $this->log('info', $message, $context);
    }

    public function warning(string $message, array $context = []): void
    {
        $this->log('warning', $message, $context);
    }

    public function error(string $message, array $context = []): void
    {
        $this->log('error', $message, $context);
    }

    public function critical(string $message, array $context = []): void
    {
        $this->log('critical', $message, $context);
    }

    public function log(string $level, string $message, array $context = []): void
    {
        $levelValue = self::LEVELS[$level] ?? 0;
        if ($levelValue < $this->minLevel) {
            return;
        }

        $date = date('Y-m-d');
        $file = $this->logDir . '/' . $date . '-' . $this->channel . '.log';

        $time = date('Y-m-d H:i:s');
        $contextStr = !empty($context) ? ' ' . json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '';
        $line = "[{$time}] [{$level}] {$message}{$contextStr}" . PHP_EOL;

        @file_put_contents($file, $line, FILE_APPEND | LOCK_EX);
    }

    /**
     * Get log files
     */
    public function getFiles(): array
    {
        $files = glob($this->logDir . '/*.log');
        return array_map('basename', $files ?: []);
    }

    /**
     * Read a log file
     */
    public function read(string $filename, int $lines = 200): array
    {
        $file = $this->logDir . '/' . basename($filename);
        if (!file_exists($file)) {
            return [];
        }

        $content = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($content === false) {
            return [];
        }

        return array_slice($content, -$lines);
    }

    /**
     * Clear old logs
     */
    public function clear(int $daysOld = 30): int
    {
        $count = 0;
        $cutoff = time() - ($daysOld * 86400);

        foreach (glob($this->logDir . '/*.log') ?: [] as $file) {
            if (filemtime($file) < $cutoff) {
                @unlink($file);
                $count++;
            }
        }

        return $count;
    }
}
