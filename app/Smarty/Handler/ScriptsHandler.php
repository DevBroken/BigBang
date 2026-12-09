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

class ScriptsHandler extends Base
{
    use AssetHelper;

    public function handle(mixed $params, Template $template): string
    {
        $vars = $template->getTemplateVars();
        $activeTheme = $vars['active_theme'] ?? 'default';
        $pageSlug = (string) ($vars['currentPage'] ?? '');
        $parentTheme = $this->parentThemeFromVars($vars);
        $themePath = $this->getThemePath($activeTheme);
        $systemPath = $this->getSystemPath();
        $dashboardPath = $this->getDashboardPath();
        $baseUrl = $this->getBaseUrl();
        $allowTheme = !$this->isAdminPage($pageSlug);

        $module = isset($params['module']) ? ' type="module"' : '';
        $defer = isset($params['defer']) ? ' defer' : '';

        $output = '';
        $scripts = $this->resolveFiles($params, 'files', 'file');

        foreach ($scripts as $script) {
            $relativePath = ltrim('js/' . $script, '/');

            $path = $this->resolveDashboardPath($relativePath, $dashboardPath)
                ?? $this->resolvePagePath($relativePath, $pageSlug)
                ?? $this->resolveAssetPath($relativePath, $themePath, $systemPath, $activeTheme, $parentTheme, '', $allowTheme);

            if ($path !== null) {
                if (isset($params['cache'])) {
                    $path .= $this->cacheBuster();
                }
                $output .= '<script src="' . $baseUrl . $path . '"' . $module . $defer . '></script>' . "\n";
            }
        }

        return trim($output);
    }
}
