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

final class InstallerWelcomeTest extends TestCase
{
    public function testMuestraElCampoDeTokenCuandoEsObligatorio(): void
    {
        $container = require BASE_PATH . '/bootstrap/app.php';
        DB::setContainer($container);

        try {
            $html = $container->get(View::class)->render('welcome', [
                'step' => 'welcome',
                'stepTitle' => 'Bienvenida',
                'steps' => ['welcome' => 'Bienvenida'],
                'currentIndex' => 0,
                'prevStep' => null,
                'totalSteps' => 5,
                'csrf' => 'token',
                'install_token_required' => true,
                'licenseText' => 'Licencia MIT',
            ]);

            self::assertStringContainsString('name="install_token"', $html);
            self::assertStringContainsString('bin/setup', $html);
        } finally {
            restore_error_handler();
            restore_exception_handler();
        }
    }
}
