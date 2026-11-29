{extends file="layout-auth.tpl"}

{block name=content}
<div class="auth-card">
    <h1 class="auth-title">Recuperar Contraseña</h1>
    <p class="auth-subtitle">Ingresa tu email y te enviaremos un enlace para restablecer tu contraseña.</p>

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

    <form method="POST" action="/forgot-password">
        <input type="hidden" name="_token" value="{$csrf}">

        {include file="forms.tpl" type="email" label="Email" name="email" required=true autofocus=true}

        <div class="auth-form">
            <button type="submit" class="btn btn-primary btn-block btn-lg">Enviar Enclave</button>
        </div>
    </form>

    <div class="auth-form-row">
        <a href="/login" class="btn-link">Volver al inicio de sesión</a>
    </div>
</div>
{/block}
