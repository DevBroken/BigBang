{*
 * Toast Component (notification popup)
 * Usage:
 *   {include file="components/toast.tpl" type="success" message="Guardado"}
 *}
<div class="toast toast-{$type|default:'info'}" role="alert" aria-live="polite">
    <div class="toast-content">
        {if $icon}<i class="icon-{$icon}"></i>{/if}
        <span>{$message}</span>
    </div>
    <button type="button" class="toast-close" aria-label="Cerrar">&times;</button>
</div>
