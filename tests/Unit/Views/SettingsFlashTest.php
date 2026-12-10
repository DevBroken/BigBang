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

use App\Auth\Session;
use App\Database\DB;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Request;
use App\Http\Response;
use App\Http\View;
use App\Support\Csrf;
use App\Support\SettingsTabs;
use PHPUnit\Framework\TestCase;

/**
 * Guardar ajustes debe dejar un mensaje que se muestra como toast tras el redirect.
 */
final class SettingsFlashTest extends TestCase
{
    public function testUpdateDejaFlashDeExito(): void
    {
        if (\App\Support\InstallState::hasPlaceholders()) {
            self::markTestSkipped('Base de datos no configurada (.env con placeholders).');
        }

        $container = require BASE_PATH . '/bootstrap/app.php';
        DB::setContainer($container);

        $session = $container->get(Session::class);
        $token = $container->get(Csrf::class)->generate();
        $post = $_POST;

        try {
            $_POST = ['_token' => $token, 'return_tab' => 'general'];
            $container->get(SettingsController::class)->update(new Request(), new Response());

            $flash = $session->getFlash('admin_settings');
            self::assertIsArray($flash);
            self::assertSame('success', $flash['type']);
            self::assertSame('Configuración guardada correctamente.', $flash['message']);
        } finally {
            $_POST = $post;
            restore_error_handler();
            restore_exception_handler();
        }
    }

    public function testTemplateMuestraElToast(): void
    {
        $container = require BASE_PATH . '/bootstrap/app.php';
        DB::setContainer($container);

        try {
            $html = $container->get(View::class)->render('settings/index', [
                'title' => 'Configuración',
                'currentPage' => 'admin/settings',
                'settings' => [],
                'seo' => \App\Support\SeoService::defaults(),
                'themes' => [],
                'active_theme' => 'default',
                'tabs' => SettingsTabs::all(),
                'active_tab' => 'general',
                'csrf' => 'token',
                'flash' => ['type' => 'success', 'message' => 'Configuración guardada correctamente.'],
            ]);

            self::assertStringContainsString("import { Toast } from '/assets/js/plugins/toast.js'", $html);
            self::assertStringContainsString('Toast[adminFlash.type', $html);
            self::assertStringContainsString('Configuraci\u00f3n guardada correctamente.', $html);
        } finally {
            restore_error_handler();
            restore_exception_handler();
        }
    }
}
