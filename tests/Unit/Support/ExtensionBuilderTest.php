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

use App\Support\ExtensionBuilder;
use PHPUnit\Framework\TestCase;

final class ExtensionBuilderTest extends TestCase
{
    private string $base;
    private ExtensionBuilder $builder;

    protected function setUp(): void
    {
        $this->base = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'bb-builder-' . bin2hex(random_bytes(6));
        mkdir($this->base . '/extends', 0775, true);
        $this->builder = new ExtensionBuilder($this->base);
    }

    protected function tearDown(): void
    {
        if (is_dir($this->base)) {
            $items = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($this->base, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::CHILD_FIRST
            );
            foreach ($items as $item) {
                $item->isDir() && !$item->isLink() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
            }
            @rmdir($this->base);
        }
    }

    public function testCreatesModWithManifestClassAndMigration(): void
    {
        $result = $this->builder->create('mod', 'mi-widget', 'Mi Widget', ['migration' => true]);

        self::assertTrue($result['ok'], (string) $result['error']);
        self::assertSame(['mod.json', 'MiWidget.php', 'migration/install.php'], $result['files']);
        self::assertFileExists($result['path'] . '/mod.json');

        $manifest = json_decode((string) file_get_contents($result['path'] . '/mod.json'), true);
        self::assertSame('Mi Widget', $manifest['name']);
        self::assertSame('Extends\\Mods\\MiWidget\\MiWidget', $manifest['hooks'][0]['class']);
        self::assertStringContainsString('final class MiWidget', (string) file_get_contents($result['path'] . '/MiWidget.php'));
    }

    public function testCreatesPageWithMenuAndTemplates(): void
    {
        $result = $this->builder->create('page', 'mi-pagina', 'Mi Página', ['menu' => true]);

        self::assertTrue($result['ok'], (string) $result['error']);
        self::assertFileExists($result['path'] . '/route/index.php');
        self::assertFileExists($result['path'] . '/templates/index.tpl');

        $manifest = json_decode((string) file_get_contents($result['path'] . '/page.json'), true);
        self::assertSame('/mi-pagina', $manifest['menu_items'][0]['url']);
    }

    public function testRejectsInvalidTypeSlugAndDuplicates(): void
    {
        self::assertFalse($this->builder->create('tema', 'mi-tema', 'Tema')['ok']);
        self::assertFalse($this->builder->create('mod', '../malo', 'Malo')['ok']);
        self::assertFalse($this->builder->create('mod', 'ab', '')['ok']);

        self::assertTrue($this->builder->create('mod', 'mi-mod', 'Mi Mod')['ok']);
        self::assertFalse($this->builder->create('mod', 'mi-mod', 'Otro')['ok']);
    }

    public function testPackageFailsGracefullyWhenZipIsUnavailable(): void
    {
        $this->builder->create('mod', 'mi-mod', 'Mi Mod');

        if ($this->builder->hasZip()) {
            $result = $this->builder->package('mod', 'mi-mod');
            self::assertTrue($result['ok'], (string) $result['error']);
            self::assertFileExists($result['file']);
        } else {
            $result = $this->builder->package('mod', 'mi-mod');
            self::assertFalse($result['ok']);
            self::assertStringContainsString('ZIP', (string) $result['error']);
        }
    }
}
