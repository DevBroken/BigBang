{extends file="layout-auth.tpl"}

{block name=content}
<div class="auth-card">
    <h1 class="auth-title">Restablecer Contraseña</h1>

    {if isset($errors) && count($errors) > 0}
        <div class="alert alert-error" role="alert">
            <i class="icon-alert-circle alert-icon" aria-hidden="true"></i>
            <div class="alert-content">
                {foreach $errors as $error}
                    <p class="alert-message">{$error}</p>
                {/foreach}
            </div>
        </div>
    {/if}

    <form method="POST" action="/reset-password">
        <input type="hidden" name="_token" value="{$csrf}">
        <input type="hidden" name="token" value="{$token}">

        {include file="forms.tpl" type="password" label="Nueva Contraseña" name="password" required=true help="Mínimo 8 caracteres." minlength="8"}

        {include file="forms.tpl" type="password" label="Confirmar Contraseña" name="password_confirm" required=true}

        <div class="auth-form">
            <button type="submit" class="btn btn-primary btn-block btn-lg">Restablecer Contraseña</button>
        </div>
    </form>
</div>
{/block}
