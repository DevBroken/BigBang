<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Support
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Support;

/**
 * Extrae paquetes ZIP de extensiones (mods, páginas) al disco.
 *
 * A diferencia de un `ZipArchive::extractTo()` a pelo, esta clase:
 *
 *  - Comprueba el resultado de la extracción y devuelve un error claro.
 *  - Verifica que la carpeta destino existe y es escribible.
 *  - Deduce el slug del paquete a partir del **contenido del ZIP**, no del
 *    disco. Si la extracción falla, el slug sigue siendo el correcto y no se
 *    registra el mod equivocado.
 *  - Tiene un método de reserva: si `extractTo()` falla, escribe los archivos
 *    uno a uno (funciona en algunos hostings con `open_basedir` restrictivo).
 *
 * @see .wiki/15-auditoria-seguridad-extensiones.md
 */
final class PackageExtractor
{
    private ?Logger $logger;

    public function __construct(?Logger $logger = null)
    {
        $this->logger = $logger;
    }

    /**
     * Extrae el ZIP en la carpeta de destino.
     *
     * @return array{ok: bool, slug: string, error: string, path: string}
     */
    public function extract(string $zipPath, string $destination, string $manifest = 'mod.json'): array
    {
        $result = ['ok' => false, 'slug' => '', 'error' => '', 'path' => ''];

        if (!class_exists(\ZipArchive::class)) {
            $result['error'] = 'La extensión "zip" de PHP no está habilitada en el servidor. '
                . 'Pedile al hosting que la habilite, o subí la carpeta del mod por FTP '
                . 'en ' . $destination . '.';

            return $result;
        }

        if (!is_file($zipPath)) {
            $result['error'] = 'No se encontró el archivo subido (' . $zipPath . ').';

            return $result;
        }

        $zip = new \ZipArchive();
        $opened = $zip->open($zipPath);

        if ($opened !== true) {
            $result['error'] = 'No se pudo abrir el ZIP (código ' . $opened . '). '
                . 'Puede que el archivo esté corrupto o que el hosting bloquee el acceso '
                . 'a la carpeta temporal de subida.';

            $this->logger?->error('Package open failed', ['zip' => $zipPath, 'code' => $opened]);

            return $result;
        }

        $roots = $this->detectRootFolders($zip, $manifest);

        if ($roots === []) {
            $zip->close();
            $result['error'] = 'El ZIP no tiene la forma esperada: debe contener una carpeta raíz '
                . 'con un ' . $manifest . ' dentro.';

            return $result;
        }

        if (count($roots) > 1) {
            $zip->close();
            $result['error'] = 'El ZIP contiene varias extensiones (' . implode(', ', $roots) . '). '
                . 'Subí un paquete por vez.';

            return $result;
        }

        $slug = $this->sanitizeSlug($roots[0]);

        if ($slug === '') {
            $zip->close();
            $result['error'] = 'El nombre de la carpeta del paquete no es válido (' . $roots[0] . ').';

            return $result;
        }

        // Carpeta de destino
        if (!is_dir($destination) && !@mkdir($destination, 0775, true) && !is_dir($destination)) {
            $zip->close();
            $result['error'] = 'No existe la carpeta de destino y no se pudo crear: ' . $destination;

            $this->logger?->error('Package destination missing', ['destination' => $destination]);

            return $result;
        }

        if (!is_writable($destination)) {
            $zip->close();
            $result['error'] = 'La carpeta de destino no tiene permisos de escritura: ' . $destination . '. '
                . 'En el panel del hosting (InfinityFree, cPanel, Plesk...) hay que marcar esa carpeta '
                . 'como escribible, o subí la carpeta del mod por FTP.';

            $this->logger?->error('Package destination not writable', ['destination' => $destination]);

            return $result;
        }

        $extracted = $zip->extractTo($destination);

        if (!$extracted) {
            $this->logger?->warning('extractTo() failed, retrying file by file', [
                'destination' => $destination,
            ]);

            $extracted = $this->extractEntryByEntry($zip, $destination);
        }

        $zip->close();

        $manifestPath = $destination . '/' . $slug . '/' . $manifest;

        if (!$extracted || !is_file($manifestPath)) {
            $result['error'] = 'No se pudieron extraer los archivos en ' . $destination . '/' . $slug . '. '
                . 'Revisá los permisos de escritura de la carpeta y el tamaño máximo de subida '
                . '(upload_max_filesize = ' . (string) ini_get('upload_max_filesize') . ').';

            $this->logger?->error('Package extraction failed', [
                'slug' => $slug,
                'destination' => $destination,
            ]);

            return $result;
        }

        $result['ok'] = true;
        $result['slug'] = $slug;
        $result['path'] = $destination . '/' . $slug;

        return $result;
    }

    /**
     * Carpetas raíz del ZIP que contienen el manifiesto.
     *
     * @return string[]
     */
    private function detectRootFolders(\ZipArchive $zip, string $manifest): array
    {
        $roots = [];

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);

            if ($name === false || $name === '') {
                continue;
            }

            $name = str_replace('\\', '/', $name);

            // Nada de rutasTraversal.
            if (str_contains($name, '..')) {
                continue;
            }

            $parts = explode('/', $name);

            // <carpeta raíz>/<manifiesto>
            if (count($parts) !== 2 || $parts[1] !== $manifest) {
                continue;
            }

            $root = $parts[0];

            if ($root !== '' && !in_array($root, $roots, true)) {
                $roots[] = $root;
            }
        }

        return $roots;
    }

    /**
     * Extrae archivo por archivo (reserva para hostings donde extractTo() falla).
     */
    private function extractEntryByEntry(\ZipArchive $zip, string $destination): bool
    {
        $ok = true;

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);

            if ($name === false || $name === '') {
                continue;
            }

            $name = str_replace('\\', '/', $name);

            // Nunca escribir fuera de la carpeta de destino.
            // ($name === '' ya se descartó arriba; aquí solo falsificamos '../' y rutas absolutas.)
            if (str_contains($name, '..') || str_starts_with($name, '/')) {
                $ok = false;
                continue;
            }

            $target = $destination . '/' . $name;

            if (str_ends_with($name, '/')) {
                if (!is_dir($target)) {
                    @mkdir($target, 0775, true);
                }

                continue;
            }

            $dir = dirname($target);

            if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
                $ok = false;
                continue;
            }

            $content = $zip->getFromIndex($i);

            if ($content === false || @file_put_contents($target, $content) === false) {
                $ok = false;
            }
        }

        return $ok;
    }

    /**
     * Validate an uploaded ZIP before it is scanned or extracted.
     *
     * @param array<string, mixed> $file Raw entry from $_FILES.
     * @return string|null Error message, or null when the upload is acceptable.
     */
    public static function validateUpload(array $file, int $maxBytes = 16777216): ?string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || empty($file['tmp_name'])) {
            return 'No se recibió ningún archivo o la subida falló.';
        }

        if (!is_uploaded_file((string) $file['tmp_name'])) {
            return 'La subida del archivo no es válida.';
        }

        $size = @filesize((string) $file['tmp_name']);
        if ($size === false || $size > $maxBytes) {
            return 'El archivo supera el tamaño máximo permitido (' . (int) ($maxBytes / 1048576) . ' MB).';
        }

        $extension = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        if ($extension !== 'zip') {
            return 'El archivo debe tener extensión .zip.';
        }

        if (class_exists(\finfo::class)) {
            $mime = (new \finfo(FILEINFO_MIME_TYPE))->file((string) $file['tmp_name']);
            // ZipArchive::open() below still verifies that the file is a real
            // ZIP, so octet-stream is accepted only as a fallback for hosts
            // that report a generic MIME type for uploads.
            $allowed = ['application/zip', 'application/x-zip-compressed', 'multipart/x-zip', 'application/octet-stream'];
            if (!in_array($mime, $allowed, true)) {
                return 'El tipo de archivo no es un ZIP válido (' . (string) $mime . ').';
            }
        }

        return null;
    }

    /**
     * Remove an extracted directory, but only when it stays inside $base.
     * Used when the post-extraction security scan rejects a package.
     */
    public function removeDirectory(string $path, string $base): bool
    {
        $realBase = realpath($base);
        $realPath = realpath($path);

        if ($realBase === false || $realPath === false) {
            return false;
        }

        if (!str_starts_with($realPath, $realBase . DIRECTORY_SEPARATOR)) {
            return false;
        }

        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($realPath, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($files as $file) {
            if ($file->isDir() && !$file->isLink()) {
                @rmdir($file->getPathname());
            } else {
                @unlink($file->getPathname());
            }
        }

        return @rmdir($realPath);
    }

    /**
     * Normaliza el nombre de la carpeta del paquete.
     */
    private function sanitizeSlug(string $slug): string
    {
        $slug = strtolower(trim($slug));
        $slug = preg_replace('/[^a-z0-9\-_]/', '', $slug) ?? '';

        return trim($slug, '-_');
    }
}
