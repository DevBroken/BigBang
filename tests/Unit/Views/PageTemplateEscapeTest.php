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
use Smarty\Smarty;

/**
 * El core garantiza el modifier de escape usado por las plantillas de páginas
 * instalables. La comprobación de cada paquete corresponde a ese paquete.
 */
final class PageTemplateEscapeTest extends TestCase
{
    public function testBothBodiesAreEscaped(): void
    {
        $smarty = new Smarty();
        $html = $smarty->fetch(
            "string:<div>{\$post.body|escape:'html'|nl2br nofilter}</div>"
            . "<div>{\$r.body|escape:'html'|nl2br nofilter}</div>",
            [
                'post' => ['body' => "<script>post()</script>\nlinea uno"],
                'r' => ['body' => "<script>reply()</script>\nlinea dos"],
            ]
        );

        self::assertStringNotContainsString('<script>', $html);
        self::assertStringContainsString('&lt;script&gt;post()&lt;/script&gt;', $html);
        self::assertStringContainsString('&lt;script&gt;reply()&lt;/script&gt;', $html);
        self::assertStringContainsString('<br />', $html);
    }

    public function testEscapeModifierNeutralizesScriptAndKeepsLineBreaks(): void
    {
        $smarty = new Smarty();
        $html = $smarty->fetch(
            "string:{\$x|escape:'html'|nl2br nofilter}",
            ['x' => "<script>alert(1)</script>\nlinea"]
        );

        self::assertStringNotContainsString('<script>', $html);
        self::assertStringContainsString('&lt;script&gt;', $html);
        self::assertStringContainsString('<br />', $html);
    }
}
