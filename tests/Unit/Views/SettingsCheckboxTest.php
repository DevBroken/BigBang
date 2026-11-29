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

use App\Database\DB;
use App\Http\View;
use PHPUnit\Framework\TestCase;

/**
 * Los checkboxes del panel deben enviar un hidden *_seen para poder desmarcarlos.
 */
final class SettingsCheckboxTest extends TestCase
{
    public function testCheckboxEmiteElHiddenSeen(): void
    {
        $container = require BASE_PATH . '/bootstrap/app.php';
        DB::setContainer($container);

        try {
            $html = $container->get(View::class)->render('forms.tpl', [
                'type' => 'checkbox',
                'name' => 'app_minify_html',
                'label' => 'Comprimir HTML',
                'value' => true,
            ]);

            self::assertStringContainsString('name="app_minify_html_seen"', $html);
            self::assertStringContainsString('name="app_minify_html"', $html);
            self::assertStringContainsString('value="1"', $html);
        } finally {
            restore_error_handler();
            restore_exception_handler();
        }
    }
}
