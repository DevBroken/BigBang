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

class AssetsHandler extends Base
{
    use AssetHelper;

    public function handle($params, Template $template): string
    {
        $vars = $template->getTemplateVars();
        $activeTheme = $vars['active_theme'] ?? 'default';
        $parentTheme = $this->parentThemeFromVars($vars);
        $themePath = $this->getThemePath($activeTheme, 'images');
        $systemPath = $this->getSystemPath('images');
        $baseUrl = $this->getBaseUrl();

        $output = '';
        $favicons = [];

        if (!empty($params['favicon'])) {
            $favicons[] = $params['favicon'];
        }
        if (!empty($params['favicons'])) {
            $favicons = array_merge($favicons, (array) $params['favicons']);
        }

        foreach ($favicons as $favicon) {
            $relativePath = ltrim($favicon, '/');

            $path = $this->resolveAssetPath(
                $relativePath,
                $themePath,
                $systemPath,
                $activeTheme,
                $parentTheme,
                'images'
            );

            if ($path !== null) {
                $ext = strtolower(pathinfo($favicon, PATHINFO_EXTENSION));
                $mime = match ($ext) {
                    'png' => 'image/png',
                    'jpg', 'jpeg' => 'image/jpeg',
                    'gif' => 'image/gif',
                    'svg' => 'image/svg+xml',
                    'webp' => 'image/webp',
                    default => 'image/x-icon',
                };
                $output .= '<link rel="icon" type="' . $mime . '" href="' . $baseUrl . $path . '">' . "\n";
            }
        }

        return trim($output);
    }
}
