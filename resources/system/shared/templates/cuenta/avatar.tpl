{extends file="layout/base-layout.tpl"}

{block name="head"}
    <title>{$title}</title>
{/block}

{block name="content"}
<div class="account-page">
    <h1>Avatar y portada</h1>

    {include file="cuenta/nav.tpl" active="avatar"}

    <div class="account-content">
        <div class="media-section">
            <h2>Avatar</h2>
            <p class="form-help">Tamaño máximo: 5MB. Formatos: JPG, PNG, GIF, WebP</p>

            {if !empty($config.avatar)}
            <div class="current-media">
                <picture>
                    <source srcset="/uploads/avatars/{$config.avatar}-120.webp" type="image/webp">
                    <img src="/uploads/avatars/{$config.avatar}-120.png" alt="Avatar actual" class="avatar-preview">
                </picture>
            </div>
            {/if}

            <form method="POST" action="/cuenta/avatar" enctype="multipart/form-data" class="form media-form" id="avatar-form">
                <input type="hidden" name="_token" value="{$csrf}">
                <div class="form-group">
                    <label for="avatar" class="file-label">
                        <span>Seleccionar imagen</span>
                        <input type="file" name="avatar" id="avatar" accept="image/jpeg,image/png,image/gif,image/webp">
                    </label>
                </div>
                <button type="submit" class="btn btn-primary">Subir avatar</button>
            </form>
        </div>

        <div class="media-section">
            <h2>Portada</h2>
            <p class="form-help">Tamaño máximo: 10MB. Se recortará a 1200x300px. Formatos: JPG, PNG, GIF, WebP</p>

            {if !empty($config.cover)}
            <div class="current-media">
                <picture>
                    <source srcset="/uploads/covers/{$config.cover}.webp" type="image/webp">
                    <img src="/uploads/covers/{$config.cover}.png" alt="Portada actual" class="cover-preview">
                </picture>
            </div>
            {/if}

            <form method="POST" action="/cuenta/cover" enctype="multipart/form-data" class="form media-form" id="cover-form">
                <input type="hidden" name="_token" value="{$csrf}">
                <div class="form-group">
                    <label for="cover" class="file-label">
                        <span>Seleccionar imagen</span>
                        <input type="file" name="cover" id="cover" accept="image/jpeg,image/png,image/gif,image/webp">
                    </label>
                </div>
                <button type="submit" class="btn btn-primary">Subir portada</button>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('avatar-form').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    fetch('/cuenta/avatar', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            window.BBModal.alert('Avatar actualizado correctamente', 'Avatar');
            location.reload();
        } else {
            window.BBModal.alert(data.error || 'Error al subir', 'No se pudo actualizar');
        }
    });
});

document.getElementById('cover-form').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    fetch('/cuenta/cover', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            window.BBModal.alert('Portada actualizada correctamente', 'Portada');
            location.reload();
        } else {
            window.BBModal.alert(data.error || 'Error al subir', 'No se pudo actualizar');
        }
    });
});
</script>
{/block}
