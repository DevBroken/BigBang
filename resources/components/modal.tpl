{*
 * Modal Component
 * Usage:
 *   {include file="components/modal.tpl" id="myModal" title="Confirmar" body=$content footer=$buttons}
 *}
<div class="modal" id="{$id}" role="dialog" aria-labelledby="{$id}-title" aria-hidden="true">
    <div class="modal-overlay" data-close-modal></div>
    <div class="modal-dialog" role="document">
        <div class="modal-header">
            <h3 id="{$id}-title" class="modal-title">{$title}</h3>
            <button type="button" class="modal-close" aria-label="Cerrar" data-close-modal>&times;</button>
        </div>
        {if $body}
            <div class="modal-body">
                {$body}
            </div>
        {/if}
        {if $footer}
            <div class="modal-footer">
                {$footer}
            </div>
        {/if}
    </div>
</div>
