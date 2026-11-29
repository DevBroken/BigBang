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

class DoActionHandler extends Base
{
    public function handle($params, Template $template): string
    {
        $hook = $params['hook'] ?? null;
        if (!$hook) {
            return '';
        }

        $output = \App\Core\HookManager::getInstance()->getActionOutput($hook);
        if ($output !== '') {
            return $output;
        }

        if ($hook === 'admin_sidebar_items') {
            return $this->renderPageSidebars();
        }

        return '';
    }

    private function renderPageSidebars(): string
    {
        $pagesPath = BASE_PATH . '/extends/pages';
        if (!is_dir($pagesPath)) {
            return '';
        }

        $output = '';
        $dirs = glob($pagesPath . '/*', GLOB_ONLYDIR) ?: [];
        foreach ($dirs as $dir) {
            $sidebarFile = $dir . '/dashboard/_Sidebar.tpl';
            if (file_exists($sidebarFile)) {
                $content = @file_get_contents($sidebarFile);
                if ($content === false) {
                    continue;
                }
                // This path bypasses Smarty's security policy, so never emit
                // extension-controlled markup verbatim into the admin page.
                $output .= htmlspecialchars($content, ENT_QUOTES, 'UTF-8') . "\n";
            }
        }

        return $output;
    }
}
