{extends file="layout-auth.tpl"}

{block name=content}
<div class="auth-success">
    <div class="auth-success-icon">
        <i class="icon-check" aria-hidden="true"></i>
    </div>
    <h2 class="auth-success-title">Email Enviado</h2>
    <p class="auth-success-desc">
        Si el email está registrado, recibirás un enlace para restablecer tu contraseña.
    </p>
    <div class="auth-form">
        <a href="/login" class="btn btn-primary btn-block btn-lg">Volver al Inicio de Sesión</a>
    </div>
</div>
{/block}
