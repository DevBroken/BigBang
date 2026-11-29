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

use App\Core\ThemeLoader;
use App\Http\View;
use DI\Container;
use PHPUnit\Framework\TestCase;

/**
 * Regression: output caching must not serve one post's HTML for every other post.
 *
 * Smarty::fetch()'s second argument is a cache id. Using currentPage there
 * made all /posts/{slug} pages share a single cached response, so the first
 * post visited was shown for the next hour on every post page.
 */
final class ViewOutputCacheTest extends TestCase
{
    public function testRenderingTwiceWithDifferentDataUsesFreshValuesInProduction(): void
    {
        $previousEnv = $_ENV['APP_ENV'] ?? null;
        $_ENV['APP_ENV'] = 'production';

        try {
            $view = new View(
                new ThemeLoader(BASE_PATH . '/extends/themes', 'default'),
                new Container()
            );

            $template = 'string:<h1>{$post->title}</h1><p>{$post->body}</p>';

            $first = new \stdClass();
            $first->title = 'Primer post';
            $first->body = 'Contenido del primer post';

            $second = new \stdClass();
            $second->title = 'Segundo post';
            $second->body = 'Contenido del segundo post';

            $htmlA = $view->render($template, ['post' => $first, 'currentPage' => 'posts']);
            $htmlB = $view->render($template, ['post' => $second, 'currentPage' => 'posts']);

            $this->assertStringContainsString('Primer post', $htmlA);
            $this->assertStringContainsString('Contenido del primer post', $htmlA);
            $this->assertStringContainsString('Segundo post', $htmlB);
            $this->assertStringContainsString('Contenido del segundo post', $htmlB);
            $this->assertStringNotContainsString('Primer post', $htmlB);
        } finally {
            if ($previousEnv === null) {
                unset($_ENV['APP_ENV']);
            } else {
                $_ENV['APP_ENV'] = $previousEnv;
            }
        }
    }
}
