{extends file="layout-main.tpl"}

{block name=content}
<div class="error-page">
    <p class="error-code">403</p>
    <h1 class="error-title">Sin Permisos</h1>
    <p class="error-desc">
        {$message|default:'No tienes permiso para acceder a esta página.'}
    </p>
    <div class="error-actions">
        <a href="/" class="btn btn-primary">Volver al Inicio</a>
    </div>
</div>
{/block}
