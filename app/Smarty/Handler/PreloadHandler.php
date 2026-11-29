<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Smarty\Handler
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Smarty\Handler;

use Smarty\FunctionHandler\Base;
use Smarty\Template;

class PreloadHandler extends Base
{
    use AssetHelper;

    public function handle($params, Template $template): string
    {
        $vars = $template->getTemplateVars();
        $activeTheme = $vars['active_theme'] ?? 'default';
        $parentTheme = $this->parentThemeFromVars($vars);
        $themePath = $this->getThemePath($activeTheme);
        $systemPath = $this->getSystemPath();
        $baseUrl = $this->getBaseUrl();

        $output = '';
        $fonts = $this->resolveFiles($params, 'fonts', 'font');

        foreach ($fonts as $font) {
            $relativePath = ltrim('fonts/' . $font, '/');

            $path = $this->resolveAssetPath($relativePath, $themePath, $systemPath, $activeTheme, $parentTheme);

            if ($path !== null) {
                $ext = pathinfo($font, PATHINFO_EXTENSION);
                $mime = match ($ext) {
                    'woff2' => 'font/woff2',
                    'woff' => 'font/woff',
                    'ttf' => 'font/ttf',
                    'otf' => 'font/otf',
                    'eot' => 'application/vnd.ms-fontobject',
                    default => 'font/woff2',
                };
                $output .= '<link rel="preload" href="' . $baseUrl . $path . '" as="font" type="' . $mime . '" crossorigin>' . "\n";
            }
        }

        return trim($output);
    }
}
