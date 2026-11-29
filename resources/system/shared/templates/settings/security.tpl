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
        {*  Change Password  *}
        <div class="settings-card">
            <h2 class="settings-card-title">Cambiar contraseña</h2>
            <p class="settings-card-desc">Actualiza tu contraseña regularmente para mantener tu cuenta segura.</p>

            <form method="POST" action="/settings/password">
                <input type="hidden" name="_token" value="{$csrf}">

                <div class="settings-row">
                    <label class="settings-row-label" for="current_password">Contraseña actual</label>
                    <div class="settings-row-content">
                        <input type="password" name="current_password" id="current_password" class="form-control" required>
                    </div>
                </div>

                <div class="settings-row">
                    <label class="settings-row-label" for="new_password">Nueva contraseña</label>
                    <div class="settings-row-content">
                        <input type="password" name="new_password" id="new_password" class="form-control" minlength="8" required>
                        <small class="settings-row-help">Mínimo 8 caracteres. Debe incluir mayúsculas, minúsculas y números.</small>
                    </div>
                </div>

                <div class="settings-row">
                    <label class="settings-row-label" for="new_password_confirm">Confirmar contraseña</label>
                    <div class="settings-row-content">
                        <input type="password" name="new_password_confirm" id="new_password_confirm" class="form-control" required>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Cambiar contraseña</button>
                </div>
            </form>
        </div>

        {*  Two-Factor Authentication  *}
        <div class="settings-card">
            <h2 class="settings-card-title">Autenticación de dos factores (2FA)</h2>
            <p class="settings-card-desc">Añade una capa extra de seguridad a tu cuenta. Necesitarás una app como Google Authenticator o Authy.</p>

            {if $user.twoFactorEnabled}
                {* 2FA is enabled - show disable option *}
                <div class="alert alert-info" role="alert">
                    <i class="icon-shield-check alert-icon" aria-hidden="true"></i>
                    <div class="alert-content">
                        <p class="alert-message">La autenticación de dos factores está <strong>activada</strong>.</p>
                    </div>
                </div>

                <div id="two-fa-disable-section" style="display:none;">
                    <form id="disable-two-fa-form">
                        <input type="hidden" name="_token" value="{$csrf}">

                        <div class="settings-row">
                            <label class="settings-row-label" for="disable_password">Contraseña</label>
                            <div class="settings-row-content">
                                <input type="password" name="password" id="disable_password" class="form-control" required>
                            </div>
                        </div>

                        <div class="settings-row">
                            <label class="settings-row-label" for="disable_code">Código 2FA o de respaldo</label>
                            <div class="settings-row-content">
                                <input type="text" name="code" id="disable_code" class="form-control" placeholder="123456 o 1234-5678" required>
                                <small class="settings-row-help">Ingresa un código de tu app o un código de respaldo.</small>
                            </div>
                        </div>

                        <div id="disable-two-fa-error" style="display:none;"></div>

                        <div class="form-actions">
                            <button type="button" class="btn btn-ghost" onclick="document.getElementById('two-fa-disable-section').style.display='none'; document.getElementById('two-fa-enable-btn').style.display='inline-flex';">Cancelar</button>
                            <button type="submit" class="btn btn-danger">Desactivar 2FA</button>
                        </div>
                    </form>
                </div>

                <button type="button" class="btn btn-secondary" id="two-fa-enable-btn" onclick="document.getElementById('two-fa-disable-section').style.display='block'; this.style.display='none';">
                    <i class="icon-shield-off" aria-hidden="true"></i> Desactivar 2FA
                </button>
            {else}
                {* 2FA is disabled - show enable option *}

                <div id="two-fa-setup" style="display:none;">
                    <div class="settings-two-fa-setup">
                        <div>
                            <h3 style="font-size: var(--font-size-base); font-weight: 600; margin-bottom: var(--spacing-sm);">Paso 1: Escanea el código QR</h3>
                            <div class="settings-two-fa-qr">
                                <div>
                                    <img id="two-fa-qr-image" src="" alt="QR Code para 2FA" width="200" height="200">
                                </div>
                                <div>
                                    <p style="font-size: var(--font-size-sm); color: var(--color-text-secondary); margin-bottom: var(--spacing-sm);">O ingresa este código manualmente:</p>
                                    <code id="two-fa-secret" style="display:block; padding: var(--spacing-sm); background: var(--color-bg); border: 1px solid var(--color-border); border-radius: var(--radius-md); font-family: var(--font-family-mono); font-size: var(--font-size-sm); word-break: break-all;"></code>
                                </div>
                            </div>
                        </div>

                        <div>
                            <h3 style="font-size: var(--font-size-base); font-weight: 600; margin-bottom: var(--spacing-sm);">Paso 2: Verifica el código</h3>
                            <p style="font-size: var(--font-size-sm); color: var(--color-text-secondary); margin-bottom: var(--spacing-sm);">Ingresa el código de 6 dígitos que aparece en tu app:</p>
                            <form id="verify-two-fa-form" style="display:flex; gap: var(--spacing-sm); align-items: flex-start;">
                                <input type="text" name="code" id="verify-code" class="form-control" placeholder="123456" maxlength="7" pattern="[\d\s\-]+" required style="max-width:200px;">
                                <button type="submit" class="btn btn-primary">Verificar y activar</button>
                            </form>
                            <div id="verify-two-fa-error" style="display:none; margin-top: var(--spacing-sm);"></div>
                        </div>

                        <div>
                            <h3 style="font-size: var(--font-size-base); font-weight: 600; margin-bottom: var(--spacing-sm);">Códigos de respaldo</h3>
                            <p style="font-size: var(--font-size-sm); color: var(--color-text-secondary); margin-bottom: var(--spacing-sm);">Guárdalos en un lugar seguro. Cada código solo se usa una vez.</p>
                            <div class="settings-two-fa-codes" id="two-fa-backup-codes"></div>
                            <button type="button" id="copy-backup-codes" class="btn btn-ghost btn-sm" style="margin-top: var(--spacing-sm);">
                                <i class="icon-copy" aria-hidden="true"></i> Copiar códigos
                            </button>
                        </div>
                    </div>
                </div>

                <div id="two-fa-initial">
                    <p style="font-size: var(--font-size-sm); color: var(--color-text-secondary); margin-bottom: var(--spacing-md);">
                        La 2FA añade una segunda capa de seguridad. Después de activarla, necesitarás tu teléfono para iniciar sesión.
                    </p>
                    <button type="button" class="btn btn-primary" id="two-fa-start-btn">
                        <i class="icon-shield" aria-hidden="true"></i> Activar 2FA
                    </button>
                </div>
            {/if}
        </div>
    </div>
</div>
{/block}
