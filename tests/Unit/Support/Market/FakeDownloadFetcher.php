<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Tests\Unit\Support\Market
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace Tests\Unit\Support\Market;

use App\Support\Market\CatalogFetcher;

/**
 * Fetcher de prueba que escribe un archivo local en vez de descargar.
 */
final class FakeDownloadFetcher extends CatalogFetcher
{
    public function download(string $url, string $target, int $maxBytes = self::MAX_ZIP_BYTES): array
    {
        file_put_contents($target, 'contenido de prueba');
        return ['ok' => true, 'error' => ''];
    }
}
