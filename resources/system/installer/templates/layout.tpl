<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{$stepTitle} - Instalación de BigBang</title>
<link rel="stylesheet" href="/assets/css/lucide.css">
<link rel="stylesheet" href="/assets/css/installer.css">
</head>
<body>
    <div class="installer-container">
        <div class="installer-body">
            {if !empty($errors)}
                <div class="alert alert-error">
                    <strong>Errores</strong>
                    <ul>
                        {foreach from=$errors item=error}
                            <li>{$error}</li>
                        {/foreach}
                    </ul>
                </div>
            {/if}

            <h2 class="step-title">{$stepTitle}</h2>

            {if $step !== 'finish'}
                <form id="install-form" method="POST" action="/install">
                    <input type="hidden" name="step" value="{$step}">
                    <input type="hidden" name="_token" value="{$csrf}">
                    {block name=content}{/block}
                    {block name=form_fields}{/block}

                    <div class="actions">
                        {if $step !== 'welcome' && $step !== 'finish' && $prevStep}
                            <a href="/install?step={$prevStep}" class="btn btn-secondary">← Anterior</a>
                        {else}
                            <div style="flex:1"></div>
                        {/if}
                        <button type="submit" class="btn btn-primary">
                            {if $step === 'welcome'}Comenzar{elseif $step === 'requirements'}Continuar{else}Siguiente →{/if}
                        </button>
                    </div>
                </form>
            {else}
                {block name=content}{/block}
                <div class="actions">
                    {block name=form_fields}{/block}
                </div>
            {/if}
        </div>
    </div>
</body>
</html>
