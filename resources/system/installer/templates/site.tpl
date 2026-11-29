{extends file="layout.tpl"}

{block name=content}
<div class="info-box">
    <div class="info-box-title">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="12" cy="12" r="10"></circle>
            <path d="M2 12h20M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
        </svg>
        Configuración del Sitio
    </div>
    <p style="font-size: 0.9rem; color: #0369a1;">Información básica que se mostrará públicamente.</p>
</div>

<div class="form-group">
    <label class="form-label">Título del Sitio <span class="required">*</span></label>
    <input type="text" name="site_title" class="form-input" value="{$old.site_title|default:'BigBang'}" required placeholder="Mi Comunidad">
</div>

<div class="form-group">
    <label class="form-label">Eslogan / Descripción breve</label>
    <input type="text" name="site_slogan" class="form-input" value="{$old.site_slogan|default:'Tu comunidad de link-sharing'}" placeholder="Tu red social de link-sharing favorita">
</div>

<div class="form-group">
    <label class="form-label">URL del Sitio <span class="required">*</span></label>
    <input type="url" name="site_url" class="form-input" value="{$old.site_url|default:$detected_url}" required placeholder="https://misitio.com">
    <p class="form-help">URL detectada automáticamente. Ajústala si es necesario.</p>
</div>

<div class="form-group">
    <label class="form-label">Email de Contacto <span class="required">*</span></label>
    <input type="email" name="site_email" class="form-input" value="{$old.site_email|default:''}" required placeholder="admin@misitio.com">
</div>

<hr style="margin: 1.5rem 0; border-color: #eee;">

<h3 style="font-size: 1rem; font-weight: 600; margin-bottom: 1rem; color: #333;">Protección Anti-Spam (Opcional)</h3>
<p style="font-size: 0.9rem; color: #666; margin-bottom: 1rem;">Configura un proveedor de captcha para formularios públicos (registro, login, contacto).</p>

<div class="form-group">
    <label class="form-label">Proveedor de Captcha</label>
    <select name="captcha_provider" class="form-select" onchange="toggleCaptchaFields(this.value)">
        <option value="none" {if ($old.captcha_provider|default:'none') == 'none'}selected{/if}>Sin captcha (no recomendado)</option>
        <option value="recaptcha" {if ($old.captcha_provider|default:'') == 'recaptcha'}selected{/if}>Google reCAPTCHA v3</option>
        <option value="hcaptcha" {if ($old.captcha_provider|default:'') == 'hcaptcha'}selected{/if}>hCaptcha</option>
        <option value="turnstile" {if ($old.captcha_provider|default:'') == 'turnstile'}selected{/if}>Cloudflare Turnstile</option>
    </select>
</div>

<div id="captcha-fields" style="display: {if ($old.captcha_provider|default:'none') !== 'none'}block{else}none{/if};">
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Site Key <span class="required">*</span></label>
            <input type="text" name="captcha_site_key" class="form-input" value="{$old.captcha_site_key|default:''}" placeholder="Clave pública del sitio">
        </div>
        <div class="form-group">
            <label class="form-label">Secret Key <span class="required">*</span></label>
            <input type="password" name="captcha_secret_key" class="form-input" value="{$old.captcha_secret_key|default:''}" placeholder="Clave secreta del servidor">
        </div>
    </div>
    <p class="form-help">Obtén las claves en la consola del proveedor elegido.</p>
</div>

<script>
function toggleCaptchaFields(provider) {
    document.getElementById('captcha-fields').style.display = provider !== 'none' ? 'block' : 'none';
}
</script>
{/block}