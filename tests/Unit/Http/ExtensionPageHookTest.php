<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Tests\Unit\Http
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace Tests\Unit\Http;

use App\Core\HookManager;
use App\Database\DB;
use App\Http\View;
use PHPUnit\Framework\TestCase;

/**
 * La página genérica del admin debe renderizar el hook de la extensión activa.
 */
final class ExtensionPageHookTest extends TestCase
{
    public function testRenderizaElContenidoDelHook(): void
    {
        $container = require BASE_PATH . '/bootstrap/app.php';
        DB::setContainer($container);

        HookManager::getInstance()->addAction(
            'admin_page_scaffolding-test',
            static fn(): string => '<p>Contenido del plugin de prueba</p>',
            10,
            'scaffolding-test'
        );

        try {
            $html = $container->get(View::class)->render('extensions/manage', [
                'title' => 'Extensión de prueba',
                'slug' => 'scaffolding-test',
                'currentPage' => 'admin/extensions',
            ]);

            self::assertStringContainsString('Contenido del plugin de prueba', $html);
            self::assertStringContainsString('Extensión de prueba', $html);
        } finally {
            restore_error_handler();
            restore_exception_handler();
        }
    }
}
