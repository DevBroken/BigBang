<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Support\PhotoStorage
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Support\PhotoStorage;

interface PhotoStorageInterface
{
    /**
     * @param array<string, mixed> $file
     * @return array{ok:bool,error:?string,path?:string,meta?:array<string,mixed>}
     */
    public function store(array $file, string $folder): array;

    /**
     * @param array<string, mixed>|null $meta
     */
    public function url(string $path, ?array $meta = null): string;

    /**
     * Contenido binario de la imagen almacenada (para servirla desde el
     * controlador sin exponer la URL directa del almacenamiento).
     *
     * @param array<string, mixed>|null $meta
     */
    public function read(string $path, ?array $meta = null): ?string;

    /**
     * @param array<string, mixed>|null $meta
     */
    public function delete(string $path, ?array $meta = null): bool;

    public function name(): string;
}
