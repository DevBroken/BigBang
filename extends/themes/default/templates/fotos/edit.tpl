{extends file="layout/base-layout.tpl"}

{block name=content}
<div class="photos-page">
    <header class="photos-head">
        <div class="photos-head-copy">
            <h1>Editar foto</h1>
            <p class="photos-subtitle">Cambios al título, la descripción y los permisos de descarga.</p>
        </div>
        <a href="/fotos/{$photo.id}" class="btn btn-ghost"><i class="icon-arrow-left"></i> Volver a la foto</a>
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

    <section class="upload-panel" aria-labelledby="edit-heading">
        <div class="upload-panel-head">
            <span class="upload-panel-icon"><i class="icon-edit" aria-hidden="true"></i></span>
            <div>
                <h2 id="edit-heading">Datos de la foto</h2>
                <p class="photos-subtitle">La imagen en sí no cambia.</p>
            </div>
        </div>

        <form method="POST" action="/fotos/{$photo.id}/editar">
            <input type="hidden" name="_token" value="{$csrf}">
            {include file="forms.tpl" type="text" name="title" label="Título" placeholder="Ej.: Atardecer en la costa" required=true maxlength=150 value=$photo.title}
            {include file="forms.tpl" type="textarea" name="description" label="Descripción (opcional)" rows=6 placeholder="Contá algo sobre esta foto" value=$photo.description}
            {include file="forms.tpl" type="checkbox" name="allow_downloads" label="" checkbox_label="Permitir que otros usuarios descarguen esta foto" value=$photo.allow_downloads help="Si no lo marcás, la foto solo se podrá ver dentro de la galería: el enlace directo a la imagen mostrará una imagen genérica."}
            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><i class="icon-check"></i> Guardar cambios</button>
            </div>
        </form>
    </section>
</div>
{/block}
