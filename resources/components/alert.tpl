{*
 * Alert Component
 * Usage:
 *   {include file="components/alert.tpl" type="error" messages=$errors}
 *   {include file="components/alert.tpl" type="success" message="Guardado correctamente"}
 *}
<div class="alert alert-{$type|default:'info'}" role="alert">
    {if $message}
        <p>{$message}</p>
    {/if}

    {if !empty($messages)}
        {if is_array($messages)}
            <ul>
                {foreach from=$messages item=msg}
                    <li>{$msg}</li>
                {/foreach}
            </ul>
        {else}
            <span>{$messages}</span>
        {/if}
    {/if}
</div>
