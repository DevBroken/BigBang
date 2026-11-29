{extends file="layout-main.tpl"}

{block name=content}
<div class="error-page">
    <p class="error-code">{$status}</p>
    <h1 class="error-title">{$error_message}</h1>
    <p class="error-desc">
        {if $status == 404}
            La página que buscas no existe o fue movida.
        {elseif $status == 403}
            No tienes permiso para acceder a esta página.
        {elseif $status == 500}
            Algo salió mal. Nuestro equipo ha sido notificado.
        {elseif $status == 503}
            El servicio no está disponible temporalmente.
        {else}
            Ha ocurrido un error inesperado.
        {/if}
    </p>
    <div class="error-actions">
        <a href="/" class="btn btn-primary">
            <i class="icon-home" aria-hidden="true" style="font-size: 16px; vertical-align: middle; margin-right: 6px;"></i>
            Volver al Inicio
        </a>
    </div>
    <p class="error-meta">
        Codigo: <code>{$error_code}</code> · Si el problema persiste, contacta a soporte con este código.
    </p>
</div>
{/block}
