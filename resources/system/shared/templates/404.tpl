{extends file="layout-main.tpl"}

{block name=content}
<div class="error-page is-404">
    <p class="error-code">404</p>
    <h1 class="error-title">Página no encontrada</h1>
    <p class="error-desc">
        Ups, se nos escapó esa página. Ya la estamos buscando.
    </p>
    <div class="error-actions">
        <a href="/" class="btn btn-primary">
            <i class="icon-home" aria-hidden="true" style="font-size: 16px; vertical-align: middle; margin-right: 6px;"></i>
            Volver al Inicio
        </a>
    </div>
    <p class="error-meta">
        Codigo: <code>ROUTE_000001</code> · Si el problema persiste, contacta a soporte con este código.
    </p>
</div>
{/block}
