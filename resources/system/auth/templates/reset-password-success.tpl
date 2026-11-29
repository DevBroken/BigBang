{extends file="layout-auth.tpl"}

{block name=content}
<div class="auth-success">
    <div class="auth-success-icon">
        <i class="icon-check" aria-hidden="true"></i>
    </div>
    <h2 class="auth-success-title">Contraseña Restablecida</h2>
    <p class="auth-success-desc">
        Tu contraseña ha sido restablecida correctamente. Ahora puedes iniciar sesión con tu nueva contraseña.
    </p>
    <div class="auth-form">
        <a href="/login" class="btn btn-primary btn-block btn-lg">Iniciar Sesión</a>
    </div>
</div>
{/block}
