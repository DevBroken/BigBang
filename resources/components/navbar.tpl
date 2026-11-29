{*
 * Navbar Component
 * Usage: {include file="components/navbar.tpl" items=$menu_items}
 *}
{if $items}
<ul class="navbar-nav" id="navbar-nav">
        {foreach from=$items item=item}
            {if isset($item['children']) && !empty($item['children'])}
                <li class="navbar-item has-dropdown">
                    <a href="{$item['url']}" class="navbar-link">
                        <i class="icon-{$item['icon']|default:'link'}"></i>
                        <span>{$item['label']}</span>
                        <i class="icon-chevron-down"></i>
                    </a>
                    <ul class="dropdown-menu">
                        {foreach from=$item['children'] item=child}
                            <li class="dropdown-item">
                                <a href="{$child['url']}" class="dropdown-link">
                                    <i class="icon-{$child['icon']|default:'link'}"></i>
                                    <span>{$child['label']}</span>
                                </a>
                            </li>
                        {/foreach}
                    </ul>
                </li>
            {else}
                <li class="navbar-item">
                    <a href="{$item['url']}" class="navbar-link">
                        <i class="icon-{$item['icon']|default:'link'}"></i>
                        <span>{$item['label']}</span>
                    </a>
                </li>
            {/if}
        {/foreach}
    </ul>
{/if}