<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social Modular y self-hosted.
 *
 * @package   BigBang\Tests\Unit\Views
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace Tests\Unit\Views;

use PHPUnit\Framework\TestCase;

/**
 * La interfaz usa Lucide; la documentación usa texto plano. Sin emojis.
 */
final class NoEmojisTest extends TestCase
{
    public function testNoEmojiCharactersInSourceOrDocs(): void
    {
        $roots = [
            BASE_PATH . '/app',
            BASE_PATH . '/assets',
            BASE_PATH . '/routes',
            BASE_PATH . '/resources',
            BASE_PATH . '/extends',
            BASE_PATH . '/scripts',
            BASE_PATH . '/database',
            BASE_PATH . '/.wiki',
            BASE_PATH . '/README.md',
        ];

        $emoji = '/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}\x{FE0F}\x{2B00}-\x{2BFF}]/u';
        $offenders = [];

        foreach ($roots as $root) {
            if (is_file($root)) {
                $files = [$root];
            } elseif (is_dir($root)) {
                $iterator = new \RecursiveIteratorIterator(
                    new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS)
                );
                $files = [];
                foreach ($iterator as $file) {
                    if ($file->isFile()) {
                        $files[] = $file->getPathname();
                    }
                }
            } else {
                continue;
            }

            foreach ($files as $file) {
                $content = (string) file_get_contents($file);
                if (preg_match($emoji, $content) === 1) {
                    $offenders[] = str_replace(BASE_PATH . '/', '', $file);
                }
            }
        }

        self::assertSame([], $offenders, 'Emojis pendientes de reemplazar por Lucide o texto.');
    }
}
