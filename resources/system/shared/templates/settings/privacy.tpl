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
        <div class="settings-card">
            <h2 class="settings-card-title">Configuración de privacidad</h2>
            <p class="settings-card-desc">Controla quién puede ver tu información y contenido.</p>

            <form method="POST" action="/settings/privacy">
                <input type="hidden" name="_token" value="{$csrf}">

                <div class="settings-row">
                    <label class="settings-row-label">Visibilidad del perfil</label>
                    <div class="settings-row-content">
                        <div style="display:flex; flex-direction:column; gap: var(--spacing-sm);">
                            <label class="settings-privacy-option">
                                <input type="radio" name="privacy_profile" value="public" {if ($user.privacyProfile|default:'public') == 'public'}checked{/if}>
                                <div>
                                    <div class="settings-toggle-label">Público</div>
                                    <div class="settings-toggle-desc">Cualquier persona puede ver tu perfil</div>
                                </div>
                            </label>
                            <label class="settings-privacy-option">
                                <input type="radio" name="privacy_profile" value="followers" {if ($user.privacyProfile|default:'public') == 'followers'}checked{/if}>
                                <div>
                                    <div class="settings-toggle-label">Solo seguidores</div>
                                    <div class="settings-toggle-desc">Solo tus seguidores pueden ver tu perfil</div>
                                </div>
                            </label>
                            <label class="settings-privacy-option">
                                <input type="radio" name="privacy_profile" value="private" {if ($user.privacyProfile|default:'public') == 'private'}checked{/if}>
                                <div>
                                    <div class="settings-toggle-label">Privado</div>
                                    <div class="settings-toggle-desc">Nadie puede ver tu perfil</div>
                                </div>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="settings-row">
                    <label class="settings-row-label">Visibilidad de posts</label>
                    <div class="settings-row-content">
                        <div style="display:flex; flex-direction:column; gap: var(--spacing-sm);">
                            <label class="settings-privacy-option">
                                <input type="radio" name="privacy_posts" value="public" {if ($user.privacyPosts|default:'public') == 'public'}checked{/if}>
                                <div>
                                    <div class="settings-toggle-label">Público</div>
                                    <div class="settings-toggle-desc">Tus posts son visibles para todos</div>
                                </div>
                            </label>
                            <label class="settings-privacy-option">
                                <input type="radio" name="privacy_posts" value="followers" {if ($user.privacyPosts|default:'public') == 'followers'}checked{/if}>
                                <div>
                                    <div class="settings-toggle-label">Solo seguidores</div>
                                    <div class="settings-toggle-desc">Solo tus seguidores ven tus posts</div>
                                </div>
                            </label>
                            <label class="settings-privacy-option">
                                <input type="radio" name="privacy_posts" value="private" {if ($user.privacyPosts|default:'public') == 'private'}checked{/if}>
                                <div>
                                    <div class="settings-toggle-label">Privado</div>
                                    <div class="settings-toggle-desc">Solo tú ves tus posts</div>
                                </div>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="settings-row">
                    <label class="settings-row-label">Visibilidad de comentarios</label>
                    <div class="settings-row-content">
                        <div style="display:flex; flex-direction:column; gap: var(--spacing-sm);">
                            <label class="settings-privacy-option">
                                <input type="radio" name="privacy_comments" value="public" {if ($user.privacyComments|default:'public') == 'public'}checked{/if}>
                                <div>
                                    <div class="settings-toggle-label">Público</div>
                                    <div class="settings-toggle-desc">Tus comentarios son visibles para todos</div>
                                </div>
                            </label>
                            <label class="settings-privacy-option">
                                <input type="radio" name="privacy_comments" value="followers" {if ($user.privacyComments|default:'public') == 'followers'}checked{/if}>
                                <div>
                                    <div class="settings-toggle-label">Solo seguidores</div>
                                    <div class="settings-toggle-desc">Solo tus seguidores ven tus comentarios</div>
                                </div>
                            </label>
                            <label class="settings-privacy-option">
                                <input type="radio" name="privacy_comments" value="private" {if ($user.privacyComments|default:'public') == 'private'}checked{/if}>
                                <div>
                                    <div class="settings-toggle-label">Privado</div>
                                    <div class="settings-toggle-desc">Solo tú ves tus comentarios</div>
                                </div>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="settings-row">
                    <label class="settings-row-label">Mensajes privados</label>
                    <div class="settings-row-content">
                        <div style="display:flex; flex-direction:column; gap: var(--spacing-sm);">
                            <label class="settings-privacy-option">
                                <input type="radio" name="privacy_messages" value="everyone" {if ($user.privacyMessages|default:'everyone') == 'everyone'}checked{/if}>
                                <div>
                                    <div class="settings-toggle-label">Todos</div>
                                    <div class="settings-toggle-desc">Cualquier usuario puede escribirte</div>
                                </div>
                            </label>
                            <label class="settings-privacy-option">
                                <input type="radio" name="privacy_messages" value="followers" {if ($user.privacyMessages|default:'everyone') == 'followers'}checked{/if}>
                                <div>
                                    <div class="settings-toggle-label">Solo seguidores</div>
                                    <div class="settings-toggle-desc">Solo quienes te siguen pueden escribirte</div>
                                </div>
                            </label>
                            <label class="settings-privacy-option">
                                <input type="radio" name="privacy_messages" value="nobody" {if ($user.privacyMessages|default:'everyone') == 'nobody'}checked{/if}>
                                <div>
                                    <div class="settings-toggle-label">Nadie</div>
                                    <div class="settings-toggle-desc">No recibir mensajes nuevos</div>
                                </div>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="settings-row">
                    <label class="settings-row-label">Publicaciones en tu muro</label>
                    <div class="settings-row-content">
                        <div style="display:flex; flex-direction:column; gap: var(--spacing-sm);">
                            <label class="settings-privacy-option">
                                <input type="radio" name="privacy_wall" value="everyone" {if ($user.privacyWall|default:'everyone') == 'everyone'}checked{/if}>
                                <div>
                                    <div class="settings-toggle-label">Todos</div>
                                    <div class="settings-toggle-desc">Cualquier usuario puede publicar en tu muro</div>
                                </div>
                            </label>
                            <label class="settings-privacy-option">
                                <input type="radio" name="privacy_wall" value="followers" {if ($user.privacyWall|default:'everyone') == 'followers'}checked{/if}>
                                <div>
                                    <div class="settings-toggle-label">Solo seguidores</div>
                                    <div class="settings-toggle-desc">Solo quienes te siguen pueden publicar en tu muro</div>
                                </div>
                            </label>
                            <label class="settings-privacy-option">
                                <input type="radio" name="privacy_wall" value="following" {if ($user.privacyWall|default:'everyone') == 'following'}checked{/if}>
                                <div>
                                    <div class="settings-toggle-label">Solo a quienes sigo</div>
                                    <div class="settings-toggle-desc">Solo las cuentas que tú sigues pueden publicar en tu muro</div>
                                </div>
                            </label>
                            <label class="settings-privacy-option">
                                <input type="radio" name="privacy_wall" value="nobody" {if ($user.privacyWall|default:'everyone') == 'nobody'}checked{/if}>
                                <div>
                                    <div class="settings-toggle-label">Nadie</div>
                                    <div class="settings-toggle-desc">Solo tú puedes publicar en tu muro</div>
                                </div>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Guardar cambios</button>
                </div>
            </form>
        </div>
    </div>
</div>
{/block}
