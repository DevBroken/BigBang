{extends file="layout/base-layout.tpl"}

{block name=content}
<div class="photos-page">
    <header class="photos-head">
        <div class="photos-head-copy">
            <h1>Subir foto</h1>
            <p class="photos-subtitle">Un título claro ayuda a encontrarla después.</p>
        </div>
        <a href="/fotos" class="btn btn-ghost"><i class="icon-arrow-left"></i> Galería</a>
    </header>

    {if count($errors) > 0}
        <div class="alert alert-error" role="alert">
            <i class="icon-alert-circle alert-icon" aria-hidden="true"></i>
            <div class="alert-content">
                {foreach $errors as $error}
                    <p class="alert-message">{$error}</p>
                {/foreach}
            </div>
        </div>
    {/if}

    <section class="upload-panel" aria-labelledby="upload-heading">
        <div class="upload-panel-head">
            <span class="upload-panel-icon"><i class="icon-image" aria-hidden="true"></i></span>
            <div>
                <h2 id="upload-heading">Nueva imagen</h2>
                <p class="photos-subtitle">JPG, PNG, GIF o WebP · hasta 10 MB</p>
            </div>
        </div>

        <form method="POST" action="/fotos" enctype="multipart/form-data">
            <input type="hidden" name="_token" value="{$csrf}">
            {include file="forms.tpl" type="file" name="image" label="Archivo de imagen" accept="image/jpeg,image/png,image/gif,image/webp" required=true}
            {include file="forms.tpl" type="text" name="title" label="Título" placeholder="Ej.: Atardecer en la costa"}
            {include file="forms.tpl" type="textarea" name="description" label="Descripción (opcional)" rows=4 placeholder="Contá algo sobre esta foto"}
            {include file="forms.tpl" type="checkbox" name="allow_downloads" label="" checkbox_label="Permitir que otros usuarios descarguen esta foto" help="Si no lo marcás, la foto solo se podrá ver dentro de la galería: el enlace directo a la imagen mostrará una imagen genérica."}
            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><i class="icon-upload"></i> Publicar foto</button>
            </div>
        </form>
    </section>
</div>
{/block}
