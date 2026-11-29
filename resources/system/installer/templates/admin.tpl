{extends file="layout.tpl"}

{block name=content}
<div class="info-box">
    <div class="info-box-title">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
            <circle cx="12" cy="7" r="4"></circle>
            <path d="M12 17v.01"></path>
        </svg>
        Cuenta de Administrador
    </div>
    <p style="font-size: 0.9rem; color: #0369a1;">Esta cuenta tendrá acceso completo al panel de administración.</p>
</div>

<div class="form-group">
    <label class="form-label">Nombre de Usuario <span class="required">*</span></label>
    <input type="text" name="admin_username" class="form-input" value="{$old.admin_username|default:'admin'}" required placeholder="admin" pattern="[a-zA-Z0-9_]{literal}{3,}{/literal}">
    <p class="form-help">Mínimo 3 caracteres. Solo letras, números y guión bajo.</p>
</div>

<div class="form-group">
    <label class="form-label">Email <span class="required">*</span></label>
    <input type="email" name="admin_email" class="form-input" value="{$old.admin_email|default:''}" required placeholder="admin@misitio.com">
</div>

<div class="form-row">
    <div class="form-group">
        <label class="form-label">Contraseña <span class="required">*</span></label>
        <input type="password" name="admin_password" class="form-input" required placeholder="Mínimo 8 caracteres" minlength="8">
    </div>
    <div class="form-group">
        <label class="form-label">Confirmar Contraseña <span class="required">*</span></label>
        <input type="password" name="admin_password_confirm" class="form-input" required placeholder="Repite la contraseña">
    </div>
</div>

<div class="checkbox-group" style="margin-top: 1rem;">
    <input type="checkbox" checked disabled>
    <label style="font-size: 0.85rem; color: #6b7280;">
        Se generará un avatar automático basado en las iniciales del nombre de usuario.
    </label>
</div>

<p style="font-size: 0.85rem; color: #666; margin-top: 1rem;">
    Al hacer clic en "Instalar", se crearán las tablas, se escribirá el archivo <code>.env</code> y se creará el administrador.
</p>
{/block}

{block name=form_fields}
{/block}
