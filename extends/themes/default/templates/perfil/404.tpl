{extends file="layout/base-layout.tpl"}

{block name="head"}
    <title>{$title}</title>
{/block}

{block name="content"}
<div class="error-page">
    <h1>Usuario no encontrado</h1>
    <p>El usuario que buscas no existe o ha sido eliminado.</p>
    <a href="/" class="btn btn-primary">Volver al inicio</a>
</div>
{/block}
