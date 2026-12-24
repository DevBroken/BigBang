{extends file="layout/base-layout.tpl"}

{block name="head_extra"}
    <link rel="stylesheet" href="/assets/vendor/cropper.min.css">
    <script src="/assets/vendor/cropper.min.js" defer></script>
{/block}

{block name="content"}
<div class="settings-page">
    <h1>Configuración de cuenta</h1>

    {include file="settings-nav.tpl" active=$active}

    {if !empty($errors)}
        <div class="alert alert-error" role="alert">
            <i class="icon-alert-circle alert-icon" aria-hidden="true"></i>
            <div class="alert-content">
                {foreach $errors as $error}
                    <p class="alert-message">{$error}</p>
                {/foreach}
            </div>
        </div>
    {/if}

    {if !empty($success)}
        <div class="alert alert-success" role="alert">
            <i class="icon-check-circle alert-icon" aria-hidden="true"></i>
            <div class="alert-content">
                <p class="alert-message">{$success}</p>
            </div>
        </div>
    {/if}

    <div class="settings-content">
        {*  Theme  *}
        <div class="settings-card">
            <h2 class="settings-card-title">Tema</h2>
            <p class="settings-card-desc">Elige entre modo oscuro o claro.</p>

            <div class="settings-theme-grid" id="theme-selector">
                <label class="settings-theme-option {if ($config.theme_preference|default:'dark') == 'dark'}active{/if}" data-theme="dark">
                    <input type="radio" name="theme" value="dark" {if ($config.theme_preference|default:'dark') == 'dark'}checked{/if}>
                    <div class="settings-theme-preview dark"></div>
                    <span class="settings-theme-name">Oscuro</span>
                </label>
                <label class="settings-theme-option {if ($config.theme_preference|default:'dark') == 'light'}active{/if}" data-theme="light">
                    <input type="radio" name="theme" value="light" {if ($config.theme_preference|default:'dark') == 'light'}checked{/if}>
                    <div class="settings-theme-preview light"></div>
                    <span class="settings-theme-name">Claro</span>
                </label>
            </div>
        </div>

        {*  Cover  *}
        <div class="settings-card">
            <h2 class="settings-card-title">Portada</h2>
            <p class="settings-card-desc">Imagen de portada en tu perfil. Tamaño sugerido: 1200×300px. Si la imagen es exactamente de ese tamaño se subirá tal cual; si no, podrás recortar la sección que quieras.</p>

            <div class="settings-cover-section">
                {if !empty($config.cover)}
                    <div>
                        <picture>
                            <source srcset="/uploads/covers/{$config.cover}.webp" type="image/webp">
                            <img src="/uploads/covers/{$config.cover}.png" alt="Portada actual" class="settings-cover-preview">
                        </picture>
                    </div>
                {/if}

                <form id="cover-form" enctype="multipart/form-data">
                    <input type="hidden" name="_token" value="{$csrf}">
                    <div style="display:flex; gap: var(--spacing-sm); align-items:center;">
                        <label class="btn btn-secondary" style="cursor:pointer;">
                            <i class="icon-upload" aria-hidden="true"></i> Seleccionar imagen
                            <input type="file" name="cover" accept="image/jpeg,image/png,image/gif,image/webp" style="display:none;" id="cover-input">
                        </label>
                        <small class="settings-row-help">JPG, PNG, GIF o WebP. Máximo 10MB.</small>
                    </div>
                </form>
            </div>
        </div>

        {*  Avatar  *}
        <div class="settings-card">
            <h2 class="settings-card-title">Avatar</h2>
            <p class="settings-card-desc">Tu foto de perfil, visible junto a tus publicaciones. Se recomienda una imagen cuadrada (512×512px); si la tuya no lo es, podrás recortarla antes de subirla.</p>

            <div class="settings-avatar-section">
                <div class="settings-avatar-preview">
                    {if !empty($config.avatar)}
                        <div class="avatar avatar-2xl">
                            <picture>
                                <source srcset="/uploads/avatars/{$config.avatar}-120.webp" type="image/webp">
                                <img src="/uploads/avatars/{$config.avatar}-120.png" alt="Avatar actual">
                            </picture>
                        </div>
                    {else}
                        <div class="avatar avatar-2xl avatar-fallback">
                            {$user.username|truncate:1:''|upper}
                        </div>
                    {/if}
                </div>
                <div class="settings-avatar-actions">
                    <form id="avatar-form-settings" enctype="multipart/form-data">
                        <input type="hidden" name="_token" value="{$csrf}">
                        <label class="btn btn-secondary" style="cursor:pointer;">
                            <i class="icon-upload" aria-hidden="true"></i> Seleccionar imagen
                            <input type="file" name="avatar" accept="image/jpeg,image/png,image/gif,image/webp" style="display:none;" id="avatar-input-settings">
                        </label>
                    </form>
                    <small class="settings-row-help">JPG, PNG, GIF o WebP. Máximo 5MB.</small>
                </div>
            </div>
        </div>
    </div>
</div>
{/block}
