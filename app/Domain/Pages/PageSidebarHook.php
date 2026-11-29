<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Domain\Pages
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Domain\Pages;

/**
 * Hook para cargar dashboard/_Sidebar.tpl de la página activa
 * registrado en admin_sidebar_items (vía hooks_register).
 */
final class PageSidebarHook
{
    public static function render(): string
    {
        // Intentar cargar dashboard/_Sidebar.tpl si existe registro o archivo
        $path = BASE_PATH . '/extends/pages';
        if (!is_dir($path)) {
            return '';
        }
        $files = scandir($path);
        foreach ($files as $f) {
            if ($f === '.' || $f === '..') {
                continue;
            }
            $sidebarFile = $path . '/' . $f . '/dashboard/_Sidebar.tpl';
            if (file_exists($sidebarFile)) {
                // Usar Smarty para renderizar el archivo
                $view = \App\Http\View::class;
                // No hay instancia directa; devolvemos contenido leído (o vacío)
                return file_get_contents($sidebarFile);
            }
        }
        return '';
    }
}
