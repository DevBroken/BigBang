{*
 * Card Component
 * Usage:
 *   {include file="components/card.tpl" title="Mi Tarjeta" content=$html}
 *   {include file="components/card.tpl" title="Posts" footer=$pagination}
 *}
<div class="card{$class|default:''}">
    {if $title}
        <div class="card-header">
            <h3 class="card-title">{$title}</h3>
            {if $actions}
                <div class="card-actions">{$actions}</div>
            {/if}
        </div>
    {/if}


    <div class="card-body">
        {$body ?? $content nofilter}
    </div>

    {if $footer}
        <div class="card-footer">
            {$footer nofilter}
        </div>
    {/if}
</div>
