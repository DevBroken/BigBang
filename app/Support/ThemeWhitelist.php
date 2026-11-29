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
 * Whitelist de temas de GitHub.
 *
 * El formato de config/themes.php es:
 *
 *     'whitelist' => [
 *         'DevBroken/ultramate' => ['refs' => ['v1.0.0', '<sha de 40 hex>']],
 *     ]
 *
 * Solo se aceptan refs inmutables: un tag de versión o un commit SHA completo.
 * Un nombre de branch (main, develop, etc.) no es válido porque el contenido
 * cambia sin aviso y permitiría instalar código distinto del revisado.
 */
final class ThemeWhitelist
{
    private const SHA_PATTERN = '/^[0-9a-f]{40}$/i';
    private const TAG_PATTERN = '/^v?\d+\.\d+\.\d+(?:[-+][0-9A-Za-z.-]+)?$/';

    public static function isValidRef(mixed $ref): bool
    {
        if (!is_string($ref)) {
            return false;
        }

        $ref = trim($ref);

        return preg_match(self::SHA_PATTERN, $ref) === 1
            || preg_match(self::TAG_PATTERN, $ref) === 1;
    }

    /**
     * @return array<string, list<string>>
     */
    public static function normalize(array $config): array
    {
        $result = [];

        foreach (($config['whitelist'] ?? []) as $repo => $entry) {
            if (!is_string($repo) || preg_match('/^[A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+$/', $repo) !== 1) {
                continue;
            }

            $refs = is_array($entry) ? ($entry['refs'] ?? []) : [];
            $clean = [];
            foreach ($refs as $ref) {
                if (self::isValidRef($ref)) {
                    $clean[] = trim($ref);
                }
            }

            if ($clean !== []) {
                $result[$repo] = array_values(array_unique($clean));
            }
        }

        return $result;
    }

    /**
     * Opciones para el <select> del formulario.
     *
     * @return list<array{value:string,label:string}>
     */
    public static function options(array $config): array
    {
        $options = [];
        foreach (self::normalize($config) as $repo => $refs) {
            foreach ($refs as $ref) {
                $options[] = [
                    'value' => $repo . '|' . $ref,
                    'label' => $repo . ' — ' . $ref,
                ];
            }
        }

        return $options;
    }

    /**
     * Resuelve la combinación repo|ref elegida contra la whitelist.
     *
     * @return array{repo:string,ref:string}|null
     */
    public static function resolve(array $config, string $target): ?array
    {
        $parts = explode('|', $target, 2);
        if (count($parts) !== 2) {
            return null;
        }

        $repo = trim($parts[0]);
        $ref = trim($parts[1]);

        $whitelist = self::normalize($config);
        if (!isset($whitelist[$repo]) || !in_array($ref, $whitelist[$repo], true)) {
            return null;
        }

        return ['repo' => $repo, 'ref' => $ref];
    }
}
