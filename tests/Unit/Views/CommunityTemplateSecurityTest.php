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
 * Regression for the stored XSS in community topics and replies.
 */
final class CommunityTemplateSecurityTest extends TestCase
{
    private const TEMPLATE = 'extends/pages/comunidades/templates/topic.tpl';

    public function testTopicTemplateEscapesBothBodies(): void
    {
        $template = file_get_contents(BASE_PATH . '/' . self::TEMPLATE);
        $this->assertNotFalse($template);

        $this->assertStringContainsString("{\$post.body|escape:'html'|nl2br nofilter}", $template);
        $this->assertStringContainsString("{\$r.body|escape:'html'|nl2br nofilter}", $template);
    }

    public function testEscapeModifierNeutralizesScriptAndKeepsLineBreaks(): void
    {
        $smarty = new Smarty();
        $html = $smarty->fetch(
            "string:{\$x|escape:'html'|nl2br nofilter}",
            ['x' => "<script>alert(1)</script>\nlinea"]
        );

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringContainsString('<br />', $html);
    }
}
