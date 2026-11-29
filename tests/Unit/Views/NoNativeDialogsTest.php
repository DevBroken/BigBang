<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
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
 * El panel y el sitio no deben usar los diálogos nativos del navegador.
 */
final class NoNativeDialogsTest extends TestCase
{
    public function testTemplatesAndScriptsUseTheGlobalModal(): void
    {
        $roots = [
            BASE_PATH . '/resources/system/dashboard/templates',
            BASE_PATH . '/resources/system/shared/templates',
            BASE_PATH . '/resources/system/dashboard/assets/js',
            BASE_PATH . '/extends/themes/default/templates',
            BASE_PATH . '/extends/themes/default/assets/js',
        ];

        $offenders = [];
        foreach ($roots as $root) {
            if (!is_dir($root)) {
                continue;
            }
            $files = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS)
            );
            foreach ($files as $file) {
                if (!$file->isFile() || !in_array($file->getExtension(), ['tpl', 'js'], true)) {
                    continue;
                }
                $content = (string) file_get_contents($file->getPathname());
                if (preg_match('/(^|[^\.\w])(alert|confirm|prompt)\s*\(/i', $content) === 1) {
                    $offenders[] = str_replace(BASE_PATH . '/', '', $file->getPathname());
                }
            }
        }

        self::assertSame([], $offenders, 'Diálogos nativos pendientes de migrar al modal.');
    }
}
