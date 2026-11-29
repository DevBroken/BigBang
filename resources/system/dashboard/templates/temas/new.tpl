{extends file="base-layout-dashboard.tpl"}

{block name=content}
<div class="admin-header">
    <h1>Subir Nuevo Tema</h1>
    <p class="text-secondary">Sube un archivo ZIP o descarga un tema desde GitHub. Solo se permiten repositorios y versiones fijadas en la whitelist.</p>
</div>

<div class="card">
    <div class="card-header">
        <h3>Subir Tema (ZIP)</h3>
        <span class="text-secondary">El archivo ZIP debe contener el archivo <code>.theme.json</code> con los datos del tema.</span>
    </div>
    <div class="card-body">
        <form action="/admin/temas/subir" method="post" enctype="multipart/form-data">
            <input type="hidden" name="_token" value="{$csrf}" />
            {include file="forms.tpl" type="file" label="Archivo del Tema (.zip)" name="tema" required=true accept=".zip" help="Máximo 10MB"}

            {include file="buttons.tpl" type="primary" button_type="submit" icon="upload" text="Subir e Instalar"}
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3>Descargar desde GitHub</h3>
    </div>
    <div class="card-body">
        <form action="/admin/temas/github" method="post">
            <input type="hidden" name="_token" value="{$csrf}" />
            {include file="forms.tpl" type="select" label="Repositorio y versión" name="github_target" required=true options=$github_options|default:[] help="Elegí una combinación repositorio/versión. No se aceptan branches arbitrarios."}

            {include file="buttons.tpl" type="primary" button_type="submit" icon="download" text="Descargar versión fijada"}
        </form>
        <div class="alert alert-info mt-4">
            Solo las combinaciones de <strong>repositorio + tag o commit</strong> configuradas en <code>config/themes.php</code> están permitidas.
        </div>
    </div>
</div>
{/block}