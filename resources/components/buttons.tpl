{*
 * Buttons Component
 * Usage:
 *   {include file="components/buttons.tpl" type="primary" text="Guardar"}
 *   {include file="components/buttons.tpl" type="secondary" href="/url" text="Ir"}
 *}
{if $href}
<a href="{$href}" class="btn btn-{$type|default:'primary'}{$rounded|default:''}"{if $id} id="{$id}"{/if}{if $style} style="{$style}"{/if}>{$text}</a>
{else}
<button type="{$button_type|default:'button'}" class="btn btn-{$type|default:'primary'}"{if $id} id="{$id}"{/if}{if $name} name="{$name}"{/if}{if $value} value="{$value}"{/if}{if $style} style="{$style}"{/if}{if $disabled} disabled{/if}>
    {if $icon}<i class="icon-{$icon}"></i>{/if}
    {$text}
</button>
{/if}
