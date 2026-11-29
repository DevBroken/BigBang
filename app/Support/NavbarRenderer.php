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

use App\Auth\AuthService;
use App\Models\MenuItem;
use App\Repository\MenuRepository;

final class NavbarRenderer
{
    private MenuRepository $menuRepo;
    private AuthService $auth;

    public function __construct(MenuRepository $menuRepo, AuthService $auth)
    {
        $this->menuRepo = $menuRepo;
        $this->auth = $auth;
    }

    public function getFilteredItems(): array
    {
        $items = $this->menuRepo->getHierarchical();
        return $this->filterByPermissions($items);
    }

    public function render(): string
    {
        $items = $this->getFilteredItems();
        return $this->buildHtml($items);
    }

    public function renderAdmin(): string
    {
        $items = $this->menuRepo->getHierarchical();
        return $this->buildAdminHtml($items);
    }

    private function filterByPermissions(array $items): array
    {
        $filtered = [];

        foreach ($items as $item) {
            if ($this->canView($item)) {
                if (!empty($item['children'])) {
                    $item['children'] = $this->filterByPermissions($item['children']);
                }
                $filtered[] = $item;
            }
        }

        return $filtered;
    }

    private function canView(array $item): bool
    {
        switch ($item['visibility']) {
            case 'public':
                return true;

            case 'registered':
                return $this->auth->isLoggedIn();

            case 'rank':
                if (!$this->auth->isLoggedIn()) {
                    return false;
                }
                $user = $this->auth->user();
                if (!$user || !$item['min_rank_id']) {
                    return false;
                }
                return $user->rankId >= $item['min_rank_id'];

            case 'admin':
                return $this->auth->hasPermission('admin.access');

            default:
                return true;
        }
    }

    private function buildHtml(array $items): string
    {
        if (empty($items)) {
            return '';
        }

        $html = '<nav class="navbar"><ul class="navbar-nav">';

        foreach ($items as $item) {
            $hasChildren = !empty($item['children']);
            $class = $hasChildren ? 'navbar-item has-dropdown' : 'navbar-item';

            $html .= "<li class=\"{$class}\">";
            $html .= "<a href=\"{$item['url']}\" class=\"navbar-link\">";
            $html .= "<i class=\"icon-{$item['icon']}\"></i>";
            $html .= "<span>{$item['label']}</span>";
            $html .= '</a>';

            if ($hasChildren) {
                $html .= '<ul class="dropdown-menu">';
                foreach ($item['children'] as $child) {
                    $html .= '<li class="dropdown-item">';
                    $html .= "<a href=\"{$child['url']}\" class=\"dropdown-link\">";
                    $html .= "<i class=\"icon-{$child['icon']}\"></i>";
                    $html .= "<span>{$child['label']}</span>";
                    $html .= '</a></li>';
                }
                $html .= '</ul>';
            }

            $html .= '</li>';
        }

        $html .= '</ul></nav>';

        return $html;
    }

    private function buildAdminHtml(array $items): string
    {
        if (empty($items)) {
            return '<p class="text-secondary">No hay elementos en el menú.</p>';
        }

        $html = '<div class="menu-admin-list">';

        foreach ($items as $item) {
            $html .= $this->buildAdminItem($item);
        }

        $html .= '</div>';

        return $html;
    }

    private function buildAdminItem(array $item, int $level = 0): string
    {
        $visibilityLabels = [
            'public' => 'Público',
            'registered' => 'Registrados',
            'rank' => 'Por rango',
            'admin' => 'Admin',
        ];

        $visibilityBadge = $visibilityLabels[$item['visibility']] ?? $item['visibility'];
        $indent = str_repeat('&nbsp;&nbsp;&nbsp;&nbsp;', $level);
        $arrow = $level > 0 ? '↳ ' : '';

        $html = "<div class=\"menu-admin-item\" data-id=\"{$item['id']}\">";
        $html .= "<div class=\"menu-admin-item-content\">";
        $html .= "<span class=\"menu-admin-item-label\">{$indent}{$arrow}<i class=\"icon-{$item['icon']}\"></i> {$item['label']}</span>";
        $html .= "<span class=\"badge badge-secondary\">{$visibilityBadge}</span>";
        $html .= "<span class=\"menu-admin-item-url\">{$item['url']}</span>";
        $html .= "<div class=\"menu-admin-item-actions\">";
        $html .= "<button class=\"btn btn-sm btn-ghost\" onclick=\"editMenuItem({$item['id']})\"><i class=\"icon-edit\"></i></button>";
        $html .= "<button class=\"btn btn-sm btn-ghost btn-danger\" onclick=\"deleteMenuItem({$item['id']})\"><i class=\"icon-trash-2\"></i></button>";
        $html .= '</div></div>';

        if (!empty($item['children'])) {
            foreach ($item['children'] as $child) {
                $html .= $this->buildAdminItem($child, $level + 1);
            }
        }

        $html .= '</div>';

        return $html;
    }
}
