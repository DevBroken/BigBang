{*
 * Menu item recursive template
 * Usage: {include file="menu/menu_item.tpl" item=$item level=0}
 *}
<div class="menu-admin-item" data-id="{$item.id}" style="margin-left: {$level * 20}px">
    <div class="menu-admin-item-content">
        <span class="menu-admin-item-label">
            {if $level > 0}<i class="icon-corner-down-right"></i>{/if}
            <i class="icon-{$item.icon|default:'link'}"></i>
            {$item.label|escape}
        </span>
        <span class="badge badge-{if $item.visibility == 'public'}success{elseif $item.visibility == 'registered'}info{elseif $item.visibility == 'rank'}warning{else}danger{/if}">
            {if $item.visibility == 'public'}Público{/if}
            {if $item.visibility == 'registered'}Registrados{/if}
            {if $item.visibility == 'rank'}Rango{/if}
            {if $item.visibility == 'admin'}Admin{/if}
        </span>
        <span class="menu-admin-item-url">{$item.url|escape}</span>
        <div class="menu-admin-item-actions">
            <button class="btn btn-sm btn-ghost" onclick="editMenuItem({$item.id})" title="Editar">
                <i class="icon-edit"></i>
            </button>
            <button class="btn btn-sm btn-ghost btn-danger" onclick="deleteMenuItem({$item.id})" title="Eliminar">
                <i class="icon-trash-2"></i>
            </button>
        </div>
    </div>
</div>

{if !empty($item.children)}
    {foreach from=$item.children item=child}
        {include file="menu/menu_item.tpl" item=$child level=$level + 1}
    {/foreach}
{/if}