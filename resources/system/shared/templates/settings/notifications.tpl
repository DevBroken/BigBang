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

    {assign var="prefs" value=$user.notificationPrefs|default:[]}

    <div class="settings-content">
        <div class="settings-card">
            <h2 class="settings-card-title">Preferencias de notificación</h2>
            <p class="settings-card-desc">Elige qué notificaciones quieres recibir y cómo recibirlas.</p>

            <form method="POST" action="/settings/notifications">
                <input type="hidden" name="_token" value="{$csrf}">

                <div class="settings-notif-grid" style="margin-bottom: var(--spacing-lg);">
                    <div class="settings-notif-grid-header">Tipo</div>
                    <div class="settings-notif-grid-header" style="text-align:center;">Web</div>
                    <div class="settings-notif-grid-header" style="text-align:center;">Email</div>

                    <div class="settings-notif-label">Menciones</div>
                    <div style="text-align:center;">
                        <label class="form-toggle">
                            <input type="checkbox" name="notif_mentions" value="1" {if $prefs.mentions|default:true}checked{/if}>
                            <span class="form-toggle-slider"></span>
                        </label>
                    </div>
                    <div style="text-align:center;">
                        <label class="form-toggle">
                            <input type="checkbox" name="notif_email_mentions" value="1" {if $prefs.email_mentions|default:false}checked{/if}>
                            <span class="form-toggle-slider"></span>
                        </label>
                    </div>

                    <div class="settings-notif-label">Comentarios</div>
                    <div style="text-align:center;">
                        <label class="form-toggle">
                            <input type="checkbox" name="notif_comments" value="1" {if $prefs.comments|default:true}checked{/if}>
                            <span class="form-toggle-slider"></span>
                        </label>
                    </div>
                    <div style="text-align:center;">
                        <label class="form-toggle">
                            <input type="checkbox" name="notif_email_comments" value="1" {if $prefs.email_comments|default:false}checked{/if}>
                            <span class="form-toggle-slider"></span>
                        </label>
                    </div>

                    <div class="settings-notif-label">Nuevos seguidores</div>
                    <div style="text-align:center;">
                        <label class="form-toggle">
                            <input type="checkbox" name="notif_follows" value="1" {if $prefs.follows|default:true}checked{/if}>
                            <span class="form-toggle-slider"></span>
                        </label>
                    </div>
                    <div style="text-align:center;">
                        <label class="form-toggle">
                            <input type="checkbox" name="notif_email_follows" value="1" {if $prefs.email_follows|default:false}checked{/if}>
                            <span class="form-toggle-slider"></span>
                        </label>
                    </div>

                    <div class="settings-notif-label">Me gusta</div>
                    <div style="text-align:center;">
                        <label class="form-toggle">
                            <input type="checkbox" name="notif_likes" value="1" {if $prefs.likes|default:true}checked{/if}>
                            <span class="form-toggle-slider"></span>
                        </label>
                    </div>
                    <div style="text-align:center;">-</div>

                    <div class="settings-notif-label">Mensajes</div>
                    <div style="text-align:center;">
                        <label class="form-toggle">
                            <input type="checkbox" name="notif_messages" value="1" {if $prefs.messages|default:true}checked{/if}>
                            <span class="form-toggle-slider"></span>
                        </label>
                    </div>
                    <div style="text-align:center;">-</div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Guardar preferencias</button>
                </div>
            </form>
        </div>
    </div>
</div>
{/block}
