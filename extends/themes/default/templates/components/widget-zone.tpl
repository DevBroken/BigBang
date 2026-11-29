{* Widgets de una zona, en el orden fijado en /admin/mods. *}
{* Uso: {include file="components/widget-zone.tpl"} con $sidebar_widgets cargado. *}
{if !empty($sidebar_widgets)}
    {foreach $sidebar_widgets as $widget}
        {if $widget.type === 'theme' && !empty($widget.template)}
            {include file=$widget.template}
        {elseif !empty($widget.html)}
            {$widget.html nofilter}
        {/if}
    {/foreach}
{/if}
