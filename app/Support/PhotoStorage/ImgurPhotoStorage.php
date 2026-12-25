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

final class ImgurPhotoStorage implements PhotoStorageInterface
{
    private string $clientId;

    public function __construct(string $clientId)
    {
        $this->clientId = trim($clientId);
    }

    public function name(): string
    {
        return 'imgur';
    }

    public function store(array $file, string $folder): array
    {
        if ($this->clientId === '') {
            return $this->fail('Falta el Client ID de Imgur en /admin/settings → Fotos.');
        }

        $contents = file_get_contents((string) ($file['tmp_name'] ?? ''));
        if ($contents === false) {
            return $this->fail('No se pudo leer la imagen para subirla a Imgur.');
        }

        $response = $this->request('POST', 'https://api.imgur.com/3/image', [
            'image' => base64_encode($contents),
            'type' => 'base64',
        ]);

        if ($response['status'] !== 200) {
            return $this->fail('Imgur rechazó la imagen: ' . $this->errorMessage($response));
        }

        $data = $response['body']['data'] ?? null;
        if (!is_array($data) || empty($data['id'])) {
            return $this->fail('Imgur no devolvió un ID de imagen.');
        }

        return [
            'ok' => true,
            'error' => null,
            'path' => (string) $data['id'],
            'meta' => [
                'deletehash' => $data['deletehash'] ?? null,
                'url' => $data['link'] ?? null,
            ],
        ];
    }

    public function url(string $path, ?array $meta = null): string
    {
        if (is_array($meta) && is_string($meta['url'] ?? null) && $meta['url'] !== '') {
            return (string) $meta['url'];
        }

        return str_starts_with($path, 'http') ? $path : 'https://i.imgur.com/' . $path . '.jpg';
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
        $deletehash = is_array($meta) ? (string) ($meta['deletehash'] ?? '') : '';
        if ($deletehash === '' || $this->clientId === '') {
            return false;
        }

        $response = $this->request('DELETE', 'https://api.imgur.com/3/image/' . rawurlencode($deletehash));

        return $response['status'] === 200;
    }

    /**
     * @param array<string, string> $fields
     * @return array{status:int,body:array<string,mixed>}
     */
    private function request(string $method, string $url, array $fields = []): array
    {
        $curl = curl_init($url);
        if ($curl === false) {
            return ['status' => 0, 'body' => []];
        }

        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => ['Authorization: Client-ID ' . $this->clientId],
            CURLOPT_TIMEOUT => 20,
        ];
        if ($fields !== []) {
            $options[CURLOPT_POSTFIELDS] = http_build_query($fields);
        }
        curl_setopt_array($curl, $options);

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
        $message = $response['body']['data']['error'] ?? $response['body']['error'] ?? '';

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
