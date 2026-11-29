{extends file="layout-auth.tpl"}

{block name=content}
<div class="auth-card">
    <h1 class="auth-title">Verificación de seguridad</h1>
    <p class="auth-subtitle">Ingresa el código de 6 dígitos de tu app de autenticación.</p>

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

    <form method="POST" action="/login/2fa">
        <input type="hidden" name="_token" value="{$csrf}">

        {include file="forms.tpl" type="text" label="Código de verificación" name="code" placeholder="123456" required=true maxlength=7 autocomplete="one-time-code" autofocus=true}

        <div class="auth-form">
            <button type="submit" class="btn btn-primary btn-block btn-lg">Verificar</button>
        </div>
    </form>

    <div class="auth-form-row">
        <a href="/login" class="btn-link">Volver al login</a>
    </div>
</div>
{/block}
