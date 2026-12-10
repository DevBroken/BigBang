<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Tests\Unit\Core
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace Tests\Unit\Core;

use App\Core\ExtensionDownMigration;
use PHPUnit\Framework\TestCase;

final class ExtensionDownMigrationTest extends TestCase
{
    private string $base;
    private bool $createdPagesDir = false;

    protected function setUp(): void
    {
        $this->base = sys_get_temp_dir() . '/bb_down_test_' . bin2hex(random_bytes(6));
        mkdir($this->base . '/extends/pages', 0777, true);

        // En un checkout limpio extends/pages no existe (no está versionado).
        // El runner espera el directorio de extensiones: lo creamos para el test.
        $pages = BASE_PATH . '/extends/pages';
        if (!is_dir($pages)) {
            mkdir($pages, 0777, true);
            $this->createdPagesDir = true;
        }
    }

    protected function tearDown(): void
    {
        $this->remove($this->base);

        if ($this->createdPagesDir) {
            @rmdir(BASE_PATH . '/extends/pages');
            $this->createdPagesDir = false;
        }
    }

    private function remove(string $path): void
    {
        if (!is_dir($path)) {
            return;
        }
        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($path, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($files as $file) {
            $file->isDir() ? @rmdir($file->getPathname()) : @unlink($file->getPathname());
        }
        @rmdir($path);
    }

    private function withBase(string $base): ExtensionDownMigration
    {
        return new ExtensionDownMigration();
    }

    public function testRechazaTipoInvalido(): void
    {
        $result = (new ExtensionDownMigration())->run('invalid', 'mi-pagina');

        $this->assertFalse($result['ok']);
        $this->assertFalse($result['executed']);
    }

    public function testRechazaSlugConTraversal(): void
    {
        foreach (['../otro', 'foo/bar', '..', 'foo..bar'] as $slug) {
            $result = (new ExtensionDownMigration())->run('page', $slug);
            $this->assertFalse($result['ok'], "El slug {$slug} debería rechazarse");
        }
    }

    public function testSinDownNoEjecutaNada(): void
    {
        // No existe extends/pages/inexistente en el proyecto de pruebas.
        $result = (new ExtensionDownMigration())->run('page', '__no_existe__');

        $this->assertTrue($result['ok']);
        $this->assertFalse($result['executed']);
        $this->assertNull($result['error']);
    }

    public function testEjecutaDownDePaqueteTemporal(): void
    {
        // El runner se prueba con un paquete creado por el propio test: el core
        // no debe depender de qué páginas instalables tenga el usuario.
        $slug = 'down_fixture';
        $dir = BASE_PATH . '/extends/pages/' . $slug . '/migration';
        @mkdir($dir, 0777, true);
        $down = $dir . '/down.php';
        file_put_contents($down, "<?php\nfile_put_contents(__DIR__ . '/executed.marker', '1');\n");

        try {
            $result = (new ExtensionDownMigration())->run('page', $slug);

            $this->assertTrue($result['ok']);
            $this->assertTrue($result['executed']);
            $this->assertNull($result['error']);
            $this->assertFileExists($dir . '/executed.marker');
        } finally {
            $this->remove(BASE_PATH . '/extends/pages/' . $slug);
        }
    }

    public function testExcepcionEnDownSeReportaComoError(): void
    {
        // Un down.php que lanza excepción dentro del directorio permitido.
        $slug = 'test_failing_down';
        $dir = BASE_PATH . '/extends/pages/' . $slug . '/migration';
        mkdir($dir, 0777, true);
        file_put_contents($dir . '/down.php', '<?php throw new \RuntimeException("boom");');

        try {
            $result = (new ExtensionDownMigration())->run('page', $slug);
            $this->assertFalse($result['ok']);
            $this->assertStringContainsString('boom', (string) $result['error']);
        } finally {
            $this->remove(BASE_PATH . '/extends/pages/' . $slug);
        }
    }
}
