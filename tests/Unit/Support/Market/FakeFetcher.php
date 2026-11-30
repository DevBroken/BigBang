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
 * Fetcher de prueba: devuelve un cuerpo fijo sin hacer red.
 */
final class FakeFetcher extends CatalogFetcher
{
    private string $body;
    private string $error;

    public function __construct(string $body, string $error = '')
    {
        $this->body = $body;
        $this->error = $error;
    }

    /** @return array{ok: bool, body: string, error: string} */
    public function fetch(string $url, int $maxBytes = self::MAX_CATALOG_BYTES): array
    {
        return [
            'ok' => $this->error === '',
            'body' => $this->body,
            'error' => $this->error,
        ];
    }
}
