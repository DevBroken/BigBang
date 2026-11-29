{extends file="layout-auth.tpl"}

{block name=content}
<div class="auth-card">
    <h1 class="auth-title">Iniciar Sesión</h1>
    <p class="auth-subtitle">Accede a tu cuenta de BigBang para gestionar el sitio.</p>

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

    <form method="POST" action="/login">
        <input type="hidden" name="_token" value="{$csrf}">

        {include file="forms.tpl" type="text" label="Email o usuario" name="username" autocomplete="username" value="{$old.username|default:''}" autofocus=true required=true}

        {include file="forms.tpl" type="password" label="Contraseña" name="password" required=true}

        <div class="form-group">
            <label class="form-check">
                <input type="checkbox" name="remember" value="1" class="form-check-input">
                <span class="form-check-label">Recordarme</span>
            </label>
        </div>

        <div class="auth-form">
            <button type="submit" class="btn btn-primary btn-block btn-lg">Iniciar Sesión</button>
        </div>
    </form>

    <div class="auth-form-row">
        <a href="/forgot-password" class="btn-link">¿Olvidaste tu contraseña?</a>
        <a href="/register" class="btn-link">No tienes cuenta, regístrate</a>
    </div>
</div>
{/block}
