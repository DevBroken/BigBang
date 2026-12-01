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

class ComponentsHandler extends Base
{
    use AssetHelper;

    public function handle($params, Template $template): string
    {
        $vars = $template->getTemplateVars();
        $pageSlug = (string) ($vars['currentPage'] ?? '');
        $activeTheme = $vars['active_theme'] ?? 'default';
        $parentTheme = $this->parentThemeFromVars($vars);
        $themePath = $this->getThemePath($activeTheme);
        $systemPath = $this->getSystemPath();
        $baseUrl = $this->getBaseUrl();

        $output = '';
        $components = $this->resolveFiles($params, 'files', 'file');

        foreach ($components as $component) {
            $relativePath = ltrim('css/components/' . $component, '/');

            $path = $this->resolveAssetPath($relativePath, $themePath, $systemPath, $activeTheme, $parentTheme, '', !$this->isAdminPage($pageSlug));

            if ($path !== null) {
                $output .= '<link rel="stylesheet" href="' . $baseUrl . $path . '">' . "\n";
            }
        }

        return trim($output);
    }
}
