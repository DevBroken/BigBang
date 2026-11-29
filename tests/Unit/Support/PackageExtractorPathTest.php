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

use App\Support\PackageExtractor;
use PHPUnit\Framework\TestCase;

/**
 * La contención de rutas debe comportarse igual en Windows y en Linux.
 */
final class PackageExtractorPathTest extends TestCase
{
    private string $root;
    private string $base;
    private PackageExtractor $extractor;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'bb-paths-' . bin2hex(random_bytes(6));
        $this->base = $this->root . DIRECTORY_SEPARATOR . 'mods';
        mkdir($this->base, 0775, true);
        $this->extractor = new PackageExtractor();
    }

    protected function tearDown(): void
    {
        if (is_dir($this->root)) {
            $this->removeTree($this->root);
        }
    }

    public function testRemovesDirectoryInsideBase(): void
    {
        $child = $this->base . DIRECTORY_SEPARATOR . 'mi-mod';
        mkdir($child . DIRECTORY_SEPARATOR . 'migration', 0775, true);
        file_put_contents($child . DIRECTORY_SEPARATOR . 'mod.json', '{}');
        file_put_contents($child . DIRECTORY_SEPARATOR . 'migration' . DIRECTORY_SEPARATOR . 'install.php', '<?php');

        self::assertTrue($this->extractor->removeDirectory($child, $this->base));
        self::assertDirectoryDoesNotExist($child);
        self::assertDirectoryExists($this->base);
    }

    public function testRefusesDirectoryOutsideBase(): void
    {
        $outside = $this->root . DIRECTORY_SEPARATOR . 'fuera';
        mkdir($outside, 0775, true);
        file_put_contents($outside . DIRECTORY_SEPARATOR . 'keep.txt', 'no borrar');

        self::assertFalse($this->extractor->removeDirectory($outside, $this->base));
        self::assertFileExists($outside . DIRECTORY_SEPARATOR . 'keep.txt');
    }

    public function testRefusesTraversalThatResolvesOutsideBase(): void
    {
        $outside = $this->root . DIRECTORY_SEPARATOR . 'fuera';
        mkdir($outside, 0775, true);
        $traversal = $this->base . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'fuera';

        self::assertFalse($this->extractor->removeDirectory($traversal, $this->base));
        self::assertDirectoryExists($outside);
    }

    private function removeTree(string $path): void
    {
        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($items as $item) {
            $item->isDir() && !$item->isLink() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
        }
        @rmdir($path);
    }
}
