{*
 * Forms Component
 * Usage:
 *   {include file="components/forms.tpl" type="text" label="Nombre" name="name" required=true}
 *   {include file="components/forms.tpl" type="textarea" label="Bio" name="bio" rows=4}
 *   {include file="components/forms.tpl" type="select" label="Género" name="gender" options=$gender_options}
 *}
<div class="form-group">
    {if $label}
        <div class="form-label-row">
            <label for="{$name}" class="form-label">
                {$label}
                {if $required}<span class="required">*</span>{/if}
            </label>
            <span class="field-feedback" data-field="{$name}"></span>
        </div>
    {/if}

    {if $type === 'textarea'}
        <textarea name="{$name}" id="{$name}" class="form-control" rows="{$rows|default:'3'}"{if $placeholder} placeholder="{$placeholder}"{/if}{if $required} required{/if}{if $maxlength} maxlength="{$maxlength}"{/if}>{$value|default:''}</textarea>
    {elseif $type === 'select'}
        <select name="{$name}" id="{$name}" class="form-control"{if $required} required{/if}>
            {foreach from=$options item=opt}
                <option value="{$opt.value}"{if $value == $opt.value} selected{/if}>{$opt.label}</option>
            {/foreach}
        </select>
    {elseif $type === 'file'}
        <input type="file" name="{$name}" id="{$name}" class="form-control"{if $accept} accept="{$accept}"{/if}{if $required} required{/if}>
    {elseif $type === 'checkbox'}
        <label class="form-check">
            {* Un checkbox desmarcado no viaja en el POST; este hidden permite
               al controlador distinguir "desmarcado" de "campo no mostrado". *}
            <input type="hidden" name="{$name}_seen" value="1">
            <input type="checkbox" class="form-check-input" name="{$name}" id="{$name}" value="1"{if $value} checked{/if}>
            <span class="form-check-label">{$checkbox_label|default:$label}</span>
        </label>
    {elseif $type === 'password'}
        {*
          * Por defecto el campo de contraseña NO muestra el valor (nunca se
          * quiere recargar una contraseña en el HTML). Pero algunas claves
          * secretas de la configuración sí necesitan verse (ej. la Secret Key
          * del captcha): para eso se pasa show_value=true.
        *}
        <input type="password" name="{$name}" id="{$name}" class="form-control" autocomplete="new-password"{if $show_value} value="{$value|default:''}"{/if}{if $placeholder} placeholder="{$placeholder}"{/if}{if $required} required{/if}{if $minlength} minlength="{$minlength}"{/if}>
    {else}
        <input type="{$type|default:'text'}" name="{$name}" id="{$name}" class="form-control" value="{$value|default:''}"{if $placeholder} placeholder="{$placeholder}"{/if}{if $required} required{/if}{if $minlength} minlength="{$minlength}"{/if}{if $maxlength} maxlength="{$maxlength}"{/if}{if $pattern} pattern="{$pattern}"{/if}{if $autocomplete} autocomplete="{$autocomplete}"{/if}{if $autofocus} autofocus{/if}>
    {/if}
    {if $help}<small class="form-help">{$help}</small>{/if}
</div>
