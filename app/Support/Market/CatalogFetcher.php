<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Support\Market
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Support\Market;

/**
 * Descargas HTTP del catálogo y de los paquetes, con host permitido y límite de tamaño.
 */
class CatalogFetcher
{
    public const MAX_CATALOG_BYTES = 1048576;
    public const MAX_ZIP_BYTES = 10485760;

    /** @var list<string> */
    private const ALLOWED_HOSTS = ['raw.githubusercontent.com', 'github.com'];

    /**
     * Solo HTTPS y hosts del repositorio de extensiones: evita SSRF desde un setting manipulado.
     */
    public static function isAllowedUrl(string $url): bool
    {
        $parts = parse_url($url);

        if ($parts === false || strtolower((string) ($parts['scheme'] ?? '')) !== 'https') {
            return false;
        }

        $host = strtolower((string) ($parts['host'] ?? ''));

        if (!in_array($host, self::ALLOWED_HOSTS, true)) {
            return false;
        }

        return !isset($parts['user']) && !isset($parts['pass']);
    }

    /**
     * @return array{ok: bool, body: string, error: string}
     */
    public function fetch(string $url, int $maxBytes = self::MAX_CATALOG_BYTES): array
    {
        if (!self::isAllowedUrl($url)) {
            return ['ok' => false, 'body' => '', 'error' => 'URL del catálogo no permitida (solo HTTPS desde GitHub).'];
        }

        if (!function_exists('curl_init')) {
            return ['ok' => false, 'body' => '', 'error' => 'La extensión cURL de PHP no está habilitada en el servidor.'];
        }

        $body = '';
        $tooLarge = false;
        $ch = curl_init($url);

        if ($ch === false) {
            return ['ok' => false, 'body' => '', 'error' => 'No se pudo iniciar la descarga del catálogo.'];
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT => 'BigBang-Market/1.0',
            CURLOPT_WRITEFUNCTION => static function ($handle, string $data) use (&$body, $maxBytes, &$tooLarge): int {
                $length = strlen($data);
                if (strlen($body) + $length > $maxBytes) {
                    $tooLarge = true;
                    return -1;
                }
                $body .= $data;
                return $length;
            },
        ]);

        $result = curl_exec($ch);
        $error = (string) curl_error($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        if ($tooLarge) {
            return ['ok' => false, 'body' => '', 'error' => 'El catálogo supera el tamaño máximo permitido.'];
        }

        if ($result === false) {
            return ['ok' => false, 'body' => '', 'error' => 'No se pudo descargar el catálogo: ' . $error];
        }

        if ($status < 200 || $status >= 300) {
            return ['ok' => false, 'body' => '', 'error' => 'El catálogo respondió HTTP ' . $status . '.'];
        }

        return ['ok' => true, 'body' => $body, 'error' => ''];
    }

    /**
     * @return array{ok: bool, error: string}
     */
    public function download(string $url, string $target, int $maxBytes = self::MAX_ZIP_BYTES): array
    {
        if (!self::isAllowedUrl($url)) {
            return ['ok' => false, 'error' => 'URL del paquete no permitida (solo HTTPS desde GitHub).'];
        }

        if (!function_exists('curl_init')) {
            return ['ok' => false, 'error' => 'La extensión cURL de PHP no está habilitada en el servidor.'];
        }

        $handle = @fopen($target, 'wb');
        if ($handle === false) {
            return ['ok' => false, 'error' => 'No se pudo crear el archivo temporal del paquete. Revisá los permisos de storage/cache.'];
        }

        $size = 0;
        $tooLarge = false;
        $ch = curl_init($url);

        if ($ch === false) {
            fclose($handle);
            @unlink($target);
            return ['ok' => false, 'error' => 'No se pudo iniciar la descarga del paquete.'];
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT => 'BigBang-Market/1.0',
            CURLOPT_WRITEFUNCTION => static function ($curl, string $data) use ($handle, $maxBytes, &$size, &$tooLarge): int {
                $length = strlen($data);
                if ($size + $length > $maxBytes) {
                    $tooLarge = true;
                    return -1;
                }
                $written = fwrite($handle, $data);
                if ($written === false) {
                    return -1;
                }
                $size += $written;
                return $written;
            },
        ]);

        $result = curl_exec($ch);
        $error = (string) curl_error($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        fclose($handle);

        if ($result === false || $tooLarge || $status < 200 || $status >= 300) {
            @unlink($target);
            $message = $tooLarge
                ? 'El paquete supera el tamaño máximo permitido.'
                : 'No se pudo descargar el paquete: ' . ($error !== '' ? $error : 'HTTP ' . $status);

            return ['ok' => false, 'error' => $message];
        }

        return ['ok' => true, 'error' => ''];
    }
}
