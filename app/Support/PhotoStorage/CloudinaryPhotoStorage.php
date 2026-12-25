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

final class CloudinaryPhotoStorage implements PhotoStorageInterface
{
    private string $cloud;
    private string $preset;
    private string $apiKey;
    private string $apiSecret;

    public function __construct(string $cloud, string $preset, string $apiKey, string $apiSecret)
    {
        $this->cloud = trim($cloud);
        $this->preset = trim($preset);
        $this->apiKey = trim($apiKey);
        $this->apiSecret = trim($apiSecret);
    }

    public function name(): string
    {
        return 'cloudinary';
    }

    public function store(array $file, string $folder): array
    {
        if ($this->cloud === '' || $this->preset === '') {
            return $this->fail('Faltan el Cloud name o el Upload preset en /admin/settings → Fotos.');
        }

        $tmp = (string) ($file['tmp_name'] ?? '');
        if (!is_file($tmp)) {
            return $this->fail('No se encontró el archivo subido.');
        }

        $fields = [
            'upload_preset' => $this->preset,
            'folder' => 'bigbang/' . trim($folder, '/'),
            'file' => new \CURLFile($tmp, (string) ($file['type'] ?? 'image/jpeg'), 'photo'),
        ];

        $response = $this->request(
            'https://api.cloudinary.com/v1_1/' . rawurlencode($this->cloud) . '/image/upload',
            $fields
        );

        if ($response['status'] !== 200 || empty($response['body']['secure_url'])) {
            return $this->fail('Cloudinary rechazó la imagen: ' . $this->errorMessage($response));
        }

        return [
            'ok' => true,
            'error' => null,
            'path' => (string) ($response['body']['public_id'] ?? $response['body']['secure_url']),
            'meta' => [
                'public_id' => $response['body']['public_id'] ?? null,
                'url' => $response['body']['secure_url'],
            ],
        ];
    }

    public function url(string $path, ?array $meta = null): string
    {
        if (is_array($meta) && is_string($meta['url'] ?? null) && $meta['url'] !== '') {
            return (string) $meta['url'];
        }

        return str_starts_with($path, 'http') ? $path : '';
    }

    public function read(string $path, ?array $meta = null): ?string
    {
        $url = $this->url($path, $meta);
        if ($url === '') {
            return null;
        }

        $contents = @file_get_contents($url, false, stream_context_create([
            'http' => ['timeout' => 20],
        ]));

        return $contents === false ? null : $contents;
    }

    public function delete(string $path, ?array $meta = null): bool
    {
        if ($this->cloud === '' || $this->apiKey === '' || $this->apiSecret === '') {
            return false;
        }

        $publicId = is_array($meta) ? (string) ($meta['public_id'] ?? '') : '';
        if ($publicId === '') {
            $publicId = $path;
        }
        if ($publicId === '') {
            return false;
        }

        $timestamp = time();
        $signature = sha1('public_id=' . $publicId . '&timestamp=' . $timestamp . $this->apiSecret);

        $response = $this->request(
            'https://api.cloudinary.com/v1_1/' . rawurlencode($this->cloud) . '/image/destroy',
            [
                'public_id' => $publicId,
                'timestamp' => (string) $timestamp,
                'api_key' => $this->apiKey,
                'signature' => $signature,
            ]
        );

        return ($response['body']['result'] ?? '') === 'ok';
    }

    /**
     * @param array<string, mixed> $fields
     * @return array{status:int,body:array<string,mixed>}
     */
    private function request(string $url, array $fields): array
    {
        $curl = curl_init($url);
        if ($curl === false) {
            return ['status' => 0, 'body' => []];
        }

        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $fields,
            CURLOPT_TIMEOUT => 20,
        ]);

        $raw = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        curl_close($curl);

        $body = is_string($raw) ? json_decode($raw, true) : null;

        return ['status' => $status, 'body' => is_array($body) ? $body : []];
    }

    /**
     * @param array<string, mixed> $response
     */
    private function errorMessage(array $response): string
    {
        $message = $response['body']['error']['message'] ?? '';

        return is_string($message) && $message !== '' ? $message : 'error desconocido';
    }

    /**
     * @return array{ok:bool,error:string,path:string,meta:array<string,mixed>}
     */
    private function fail(string $error): array
    {
        return ['ok' => false, 'error' => $error, 'path' => '', 'meta' => []];
    }
}
