{extends file="layout/base-layout.tpl"}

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
        {*  Avatar  *}
        <div class="settings-card">
            <h2 class="settings-card-title">Avatar</h2>
            <p class="settings-card-desc">Tu foto de perfil visible para otros usuarios.</p>

            <div class="settings-avatar-section">
                <div class="settings-avatar-preview">
                    {if !empty($user.avatar)}
                        <div class="avatar avatar-xl">
                            <picture>
                                <source srcset="/uploads/avatars/{$user.avatar}-120.webp" type="image/webp">
                                <img src="/uploads/avatars/{$user.avatar}-120.png" alt="Avatar actual">
                            </picture>
                        </div>
                    {else}
                        <div class="avatar avatar-xl avatar-fallback">
                            {$user.username|truncate:1:''|upper}
                        </div>
                    {/if}
                </div>
            </div>
        </div>

        {*  Username  *}
        <div class="settings-card">
            <h2 class="settings-card-title">Nombre de usuario</h2>
            <p class="settings-card-desc">Tu identificador único en la plataforma.</p>

            <form method="POST" action="/settings/username">
                <input type="hidden" name="_token" value="{$csrf}">
                <div class="settings-row">
                    <label class="settings-row-label" for="username">Usuario</label>
                    <div class="settings-row-content">
                        <input type="text" name="username" id="username" class="form-control" value="{$old.username|default:$user.username}" minlength="3" maxlength="50" pattern="[a-zA-Z0-9_]+" required>
                        <small class="settings-row-help">Mínimo 3 caracteres. Solo letras, números y guiones bajos.</small>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Actualizar usuario</button>
                </div>
            </form>
        </div>

        {*  Email  *}
        <div class="settings-card">
            <h2 class="settings-card-title">Email</h2>
            <p class="settings-card-desc">Tu dirección de email. Se usa para notificaciones y recuperación de cuenta.</p>

            <form method="POST" action="/settings/email">
                <input type="hidden" name="_token" value="{$csrf}">
                <div class="settings-row">
                    <label class="settings-row-label" for="email">Email</label>
                    <div class="settings-row-content">
                        <input type="email" name="email" id="email" class="form-control" value="{$old.email|default:$user.email}" required>
                    </div>
                </div>
                <div class="settings-row">
                    <label class="settings-row-label" for="current_password_email">Contraseña actual</label>
                    <div class="settings-row-content">
                        <input type="password" name="current_password" id="current_password_email" class="form-control" required>
                        <small class="settings-row-help">Confirma tu contraseña para cambiar el email.</small>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Actualizar email</button>
                </div>
            </form>
        </div>

        {*  Bio & Info  *}
        <div class="settings-card">
            <h2 class="settings-card-title">Información personal</h2>
            <p class="settings-card-desc">Cuéntale a la gente sobre ti.</p>

            <form method="POST" action="/settings">
                <input type="hidden" name="_token" value="{$csrf}">

                <div class="settings-row">
                    <label class="settings-row-label" for="bio">Biografía</label>
                    <div class="settings-row-content">
                        <textarea name="bio" id="bio" class="form-control" rows="4" maxlength="500" placeholder="Cuéntanos algo sobre ti...">{$old.bio|default:$user.bio}</textarea>
                        <small class="settings-row-help">Máximo 500 caracteres.</small>
                    </div>
                </div>

                <div class="settings-row">
                    <label class="settings-row-label" for="website">Sitio web</label>
                    <div class="settings-row-content">
                        <input type="url" name="website" id="website" class="form-control" value="{$old.website|default:$user.website}" placeholder="https://...">
                    </div>
                </div>

                <div class="settings-row">
                    <label class="settings-row-label" for="location">Ubicación</label>
                    <div class="settings-row-content">
                        <input type="text" name="location" id="location" class="form-control" value="{$old.location|default:$user.location}" maxlength="100" placeholder="Ciudad, País">
                    </div>
                </div>

                <div class="settings-row">
                    <label class="settings-row-label" for="gender">Género</label>
                    <div class="settings-row-content">
                        <select name="gender" id="gender" class="form-select">
                            <option value="none" {if ($old.gender|default:$user.gender) == 'none'}selected{/if}>No especificar</option>
                            <option value="male" {if ($old.gender|default:$user.gender) == 'male'}selected{/if}>Masculino</option>
                            <option value="female" {if ($old.gender|default:$user.gender) == 'female'}selected{/if}>Femenino</option>
                            <option value="other" {if ($old.gender|default:$user.gender) == 'other'}selected{/if}>Otro</option>
                        </select>
                    </div>
                </div>

                <div class="settings-row">
                    <label class="settings-row-label" for="country_code">País</label>
                    <div class="settings-row-content">
                        <input type="text" name="country_code" id="country_code" class="form-control" value="{$old.country_code|default:$user.countryCode}" maxlength="2" placeholder="AR, MX, ES...">
                        <small class="settings-row-help">Código de país de 2 letras.</small>
                    </div>
                </div>

                <div class="settings-row">
                    <label class="settings-row-label" for="birthdate">Fecha de nacimiento</label>
                    <div class="settings-row-content">
                        <input type="date" name="birthdate" id="birthdate" class="form-control" value="{$old.birthdate|default:$user.birthdate}">
                    </div>
                </div>

                <div class="settings-row">
                    <label class="settings-row-label" for="signature">Firma</label>
                    <div class="settings-row-content">
                        <textarea name="signature" id="signature" class="form-control" rows="2" maxlength="300" placeholder="Aparece en tus posts...">{$old.signature|default:$user.signature}</textarea>
                        <small class="settings-row-help">Máximo 300 caracteres.</small>
                    </div>
                </div>

                {*  Social Links  *}
                <fieldset style="border:none; padding:0; margin:0;">
                    <legend class="settings-row-label" style="margin-bottom: var(--spacing-md);">Redes sociales</legend>
                    <div class="settings-social-list" id="social-links-list">
                        {* Redes por defecto (siempre visibles) *}
                        <div class="settings-social-row">
                            <input type="text" name="social_network[]" class="form-control settings-social-name" list="social-network-suggestions" value="facebook" maxlength="30" pattern="[a-zA-Z0-9_-]+" aria-label="Nombre de la red" placeholder="Red (ej. github)">
                            <input type="url" name="social_url[]" class="form-control" value="{$user.socialLinks.facebook|default:''|escape:'htmlall'}" placeholder="https://facebook.com/..." maxlength="255" aria-label="URL de Facebook">
                            <button type="button" class="btn btn-ghost settings-social-remove" aria-label="Eliminar red">
                                <i class="icon-trash" aria-hidden="true"></i>
                            </button>
                        </div>
                        <div class="settings-social-row">
                            <input type="text" name="social_network[]" class="form-control settings-social-name" list="social-network-suggestions" value="twitter" maxlength="30" pattern="[a-zA-Z0-9_-]+" aria-label="Nombre de la red" placeholder="Red (ej. github)">
                            <input type="url" name="social_url[]" class="form-control" value="{$user.socialLinks.twitter|default:''|escape:'htmlall'}" placeholder="https://x.com/..." maxlength="255" aria-label="URL de Twitter / X">
                            <button type="button" class="btn btn-ghost settings-social-remove" aria-label="Eliminar red">
                                <i class="icon-trash" aria-hidden="true"></i>
                            </button>
                        </div>
                        <div class="settings-social-row">
                            <input type="text" name="social_network[]" class="form-control settings-social-name" list="social-network-suggestions" value="instagram" maxlength="30" pattern="[a-zA-Z0-9_-]+" aria-label="Nombre de la red" placeholder="Red (ej. github)">
                            <input type="url" name="social_url[]" class="form-control" value="{$user.socialLinks.instagram|default:''|escape:'htmlall'}" placeholder="https://instagram.com/..." maxlength="255" aria-label="URL de Instagram">
                            <button type="button" class="btn btn-ghost settings-social-remove" aria-label="Eliminar red">
                                <i class="icon-trash" aria-hidden="true"></i>
                            </button>
                        </div>
                        <div class="settings-social-row">
                            <input type="text" name="social_network[]" class="form-control settings-social-name" list="social-network-suggestions" value="youtube" maxlength="30" pattern="[a-zA-Z0-9_-]+" aria-label="Nombre de la red" placeholder="Red (ej. github)">
                            <input type="url" name="social_url[]" class="form-control" value="{$user.socialLinks.youtube|default:''|escape:'htmlall'}" placeholder="https://youtube.com/..." maxlength="255" aria-label="URL de YouTube">
                            <button type="button" class="btn btn-ghost settings-social-remove" aria-label="Eliminar red">
                                <i class="icon-trash" aria-hidden="true"></i>
                            </button>
                        </div>
                        <div class="settings-social-row">
                            <input type="text" name="social_network[]" class="form-control settings-social-name" list="social-network-suggestions" value="twitch" maxlength="30" pattern="[a-zA-Z0-9_-]+" aria-label="Nombre de la red" placeholder="Red (ej. github)">
                            <input type="url" name="social_url[]" class="form-control" value="{$user.socialLinks.twitch|default:''|escape:'htmlall'}" placeholder="https://twitch.tv/..." maxlength="255" aria-label="URL de Twitch">
                            <button type="button" class="btn btn-ghost settings-social-remove" aria-label="Eliminar red">
                                <i class="icon-trash" aria-hidden="true"></i>
                            </button>
                        </div>
                        {* Otras redes guardadas que no son las por defecto *}
                        {foreach from=$user.socialLinks key=name item=url}
                            {if $name != 'facebook' && $name != 'twitter' && $name != 'instagram' && $name != 'youtube' && $name != 'twitch'}
                                <div class="settings-social-row">
                                    <input type="text" name="social_network[]" class="form-control settings-social-name" list="social-network-suggestions" value="{$name|escape:'htmlall'}" maxlength="30" pattern="[a-zA-Z0-9_-]+" aria-label="Nombre de la red" placeholder="Red (ej. github)">
                                    <input type="url" name="social_url[]" class="form-control" value="{$url|escape:'htmlall'}" placeholder="https://..." maxlength="255" aria-label="URL de la red social" required>
                                    <button type="button" class="btn btn-ghost settings-social-remove" aria-label="Eliminar red">
                                        <i class="icon-trash" aria-hidden="true"></i>
                                    </button>
                                </div>
                            {/if}
                        {/foreach}
                    </div>
                    <datalist id="social-network-suggestions">
                        <option value="facebook">Facebook</option>
                        <option value="twitter">Twitter / X</option>
                        <option value="instagram">Instagram</option>
                        <option value="youtube">YouTube</option>
                        <option value="twitch">Twitch</option>
                        <option value="github">GitHub</option>
                        <option value="linkedin">LinkedIn</option>
                        <option value="tiktok">TikTok</option>
                        <option value="discord">Discord</option>
                        <option value="telegram">Telegram</option>
                        <option value="website">Sitio web</option>
                    </datalist>
                    <template id="social-link-template">
                        <div class="settings-social-row">
                            <input type="text" name="social_network[]" class="form-control settings-social-name" list="social-network-suggestions" placeholder="Red (ej. github)" maxlength="30" pattern="[a-zA-Z0-9_-]+" aria-label="Nombre de la red">
                            <input type="url" name="social_url[]" class="form-control" placeholder="https://..." maxlength="255" aria-label="URL de la red social" required>
                            <button type="button" class="btn btn-ghost settings-social-remove" aria-label="Eliminar red">
                                <i class="icon-trash" aria-hidden="true"></i>
                            </button>
                        </div>
                    </template>
                    <button type="button" class="btn btn-ghost" id="add-social-link" style="margin-top: var(--spacing-sm);">
                        <i class="icon-plus" aria-hidden="true"></i> Añadir red
                    </button>
                </fieldset>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Guardar cambios</button>
                </div>
            </form>
        </div>
    </div>
</div>
{/block}
