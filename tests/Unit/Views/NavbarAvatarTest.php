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
 * El navbar debe ver la sesión aunque el View se construya antes de iniciarla.
 */
final class NavbarAvatarTest extends TestCase
{
    private function requireConfiguredDatabase(): void
    {
        if (\App\Support\InstallState::hasPlaceholders()) {
            self::markTestSkipped('Base de datos no configurada (.env con placeholders).');
        }
    }

    public function testGuestUserIsRefreshedAtRenderTime(): void
    {
        $this->requireConfiguredDatabase();
        $container = require BASE_PATH . '/bootstrap/app.php';

        try {
            $db = $container->get(\App\Database\DatabaseInterface::class);
            $row = $db->fetch('SELECT user_id, avatar FROM @member_config WHERE avatar IS NOT NULL AND avatar <> "" LIMIT 1');
            if ($row === null) {
                self::markTestSkipped('No hay ningún usuario con avatar en la BD de pruebas.');
            }

            $avatar = (string) $row['avatar'];
            $container->get(\App\Auth\Session::class)->set('user_id', (int) $row['user_id']);

            $html = $container->get(\App\Http\View::class)->render('pages/privacy');
            self::assertStringContainsString('/uploads/avatars/' . $avatar . '-120.webp', $html);
        } finally {
            $container->get(\App\Auth\Session::class)->remove('user_id');
            restore_error_handler();
            restore_exception_handler();
        }
    }

    public function testHomeRouteSuppliesCompleteUserToNavbar(): void
    {
        $this->requireConfiguredDatabase();
        $container = require BASE_PATH . '/bootstrap/app.php';
        \App\Database\DB::setContainer($container);

        try {
            $db = $container->get(\App\Database\DatabaseInterface::class);
            $row = $db->fetch('SELECT user_id, avatar FROM @member_config WHERE avatar IS NOT NULL AND avatar <> "" LIMIT 1');
            if ($row === null) {
                self::markTestSkipped('No hay ningún usuario con avatar en la BD de pruebas.');
            }

            $avatar = (string) $row['avatar'];
            $container->get(\App\Auth\Session::class)->set('user_id', (int) $row['user_id']);
            $_SERVER['REQUEST_URI'] = '/';

            require BASE_PATH . '/routes/web.php';
            $request = $container->get(\App\Http\Request::class);
            $response = $container->get(\App\Http\Response::class);

            ob_start();
            $container->get(\App\Core\Router::class)->dispatch($request, $response);
            ob_end_clean();

            self::assertStringContainsString('/uploads/avatars/' . $avatar . '-120.webp', $response->getBody());
        } finally {
            $container->get(\App\Auth\Session::class)->remove('user_id');
            restore_error_handler();
            restore_exception_handler();
        }
    }
}
