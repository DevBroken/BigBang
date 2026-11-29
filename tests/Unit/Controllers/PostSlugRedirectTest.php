<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Tests\Unit\Controllers
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace Tests\Unit\Controllers;

use PHPUnit\Framework\TestCase;

/**
 * /posts/{id} debe redirigir canónicamente a /posts/{slug}.
 */
final class PostSlugRedirectTest extends TestCase
{
    public function testNumericIdResolvesToSlug(): void
    {
        if (\App\Support\InstallState::hasPlaceholders()) {
            self::markTestSkipped('Base de datos no configurada (.env con placeholders).');
        }

        $container = require BASE_PATH . '/bootstrap/app.php';
        \App\Database\DB::setContainer($container);

        // bootstrap/app.php registra un error handler y uno de excepciones.
        // Un único finally los devuelve a PHPUnit también en el caso skip.
        try {
            $posts = $container->get(\App\Repository\PostRepository::class)->getLatest(1);
            if ($posts === []) {
                self::markTestSkipped('No hay posts en la BD de pruebas.');
            }
            $post = $posts[0];

            $request = new \App\Http\Request();
            $request->setParams(['slug' => (string) $post->id]);
            $response = $container->get(\App\Http\Response::class);

            $container->get(\App\Http\Controllers\Post\PostController::class)->show($request, $response);
            self::assertSame('/posts/' . $post->slug, $response->getHeaders()['Location'] ?? null);
        } finally {
            restore_error_handler();
            restore_exception_handler();
        }
    }
}
