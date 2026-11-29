<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Tests\Unit\Support
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace Tests\Unit\Support;

use App\Support\ExtensionScanner;
use PHPUnit\Framework\TestCase;

/**
 * Regressions for the "security scan is trivially evadable" finding.
 *
 * These tests only exercise the scanner's pure analysis methods: no target
 * code is executed and no network access is required.
 */
final class ExtensionScannerSecurityTest extends TestCase
{
    private ExtensionScanner $scanner;

    protected function setUp(): void
    {
        $this->scanner = new ExtensionScanner();
    }

    private function titles(array $findings): array
    {
        return array_column($findings, 'title');
    }

    public function testCommandExecutionPatternsAreDetected(): void
    {
        $findings = $this->scanner->scanContent(
            '<?php eval($_GET["x"]); system("id"); exec("whoami"); assert("x");',
            'install.php'
        );

        $this->assertContains('Ejecución de comandos o código dinámico', $this->titles($findings));

        foreach ($findings as $finding) {
            if ($finding['title'] === 'Ejecución de comandos o código dinámico') {
                $this->assertSame(ExtensionScanner::CRITICAL, $finding['severity']);
            }
        }
    }

    public function testVariableFunctionCallUsingRequestInputIsDetected(): void
    {
        $findings = $this->scanner->scanContent(
            '<?php $f = "sys" . "tem"; $f($_GET["c"]);',
            'Evil.php'
        );

        $this->assertContains('Instanciación dinámica de clases', $this->titles($findings));
        $this->assertFalse($this->scanner->evaluate(['findings' => $findings])['allowed']);
    }

    public function testRequestInputWrittenToDiskIsCriticalExfiltration(): void
    {
        $findings = $this->scanner->scanContent(
            '<?php file_put_contents("/tmp/shell.php", $_GET["code"]);',
            'install.php'
        );

        $this->assertContains(
            'Exfiltración de datos: lee información sensible y la envía fuera',
            $this->titles($findings)
        );
        $this->assertFalse($this->scanner->evaluate(['findings' => $findings])['allowed']);
    }

    public function testHighFindingsBlockInstallation(): void
    {
        $result = ['findings' => [[
            'severity' => ExtensionScanner::HIGH,
            'title' => 'Escritura de archivos',
            'file' => 'install.php',
        ]]];

        $this->assertFalse($this->scanner->evaluate($result)['allowed']);
    }

    public function testOrdinaryClosureCallIsNotFlaggedAsDynamicCall(): void
    {
        $findings = $this->scanner->scanContent(
            '<?php $slugify = fn($v) => $v; $slug = $slugify($title);',
            'index.php'
        );

        $this->assertNotContains('Instanciación dinámica de clases', $this->titles($findings));
    }

    public function testOversizedFileFindingIsBlocking(): void
    {
        $result = ['findings' => [[
            'severity' => ExtensionScanner::CRITICAL,
            'title' => 'Archivo excesivamente grande',
            'file' => 'install.php',
        ]]];

        $this->assertFalse($this->scanner->evaluate($result)['allowed']);
    }
}
