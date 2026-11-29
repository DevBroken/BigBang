{extends file="base-layout-dashboard.tpl"}

{block name=content}
<div class="admin-header">
    <h1>Configuración del Sitio</h1>
</div>

{if $flash}
<script type="module">
import { Toast } from '/assets/js/plugins/toast.js';
const adminFlash = {$flash|json_encode};
Toast[adminFlash.type === 'error' ? 'error' : 'success'](adminFlash.message);
</script>
{/if}

<form method="POST" action="/admin/settings">
    <input type="hidden" name="_token" value="{$csrf}">
    <input type="hidden" name="return_tab" value="{$active_tab|default:'general'}">

    <nav class="settings-tabs" role="tablist" aria-label="Secciones de configuración">
        {foreach $tabs as $tab_key => $tab_label}
        <a href="/admin/settings{if $tab_key !== 'general'}/{$tab_key}{/if}"
           class="settings-tab{if $active_tab|default:'general' == $tab_key} active{/if}"
           role="tab"
           aria-selected="{if $active_tab|default:'general' == $tab_key}true{else}false{/if}"
           aria-controls="settings-tab-content-{$tab_key}"
           id="settings-tab-{$tab_key}">{$tab_label}</a>
        {/foreach}
    </nav>

    <div class="settings-tab-content" id="settings-tab-content-general" role="tabpanel" aria-labelledby="settings-tab-general" style="display:{if $active_tab|default:'general' == 'general'}block{else}none{/if}">
        {capture name="general_content"}
        <div class="grid grid-2 gap-4">
            {include file="forms.tpl" type="text" label="Nombre del sitio" name="app_name" value=$settings.app.name|default:'BigBang'}
            {include file="forms.tpl" type="text" label="URL del sitio" name="app_url" value=$settings.app.url|default:'http://localhost'}
        </div>
        {include file="forms.tpl" type="text" label="Slogan" name="app_slogan" value=$settings.app.slogan|default:'' placeholder="Describe tu comunidad"}
        {include file="forms.tpl" type="checkbox" label="Comprimir HTML" name="app_minify_html" value=$settings.app.minify_html|default:true checkbox_label="Comprimir el HTML en producción (desactivar para depurar)"}
        <div class="form-group">
            <label class="form-label">Tema Actual</label>
            <div class="flex items-center gap-2">
                {if $active_theme}
                <span class="badge badge-info">{$active_theme}</span>
                {else}
                <span class="text-secondary">No configurado</span>
                {/if}
                {include file="buttons.tpl" type="ghost" href="/admin/temas" icon="palette" text="Gestionar Temas"}
            </div>
        </div>
        {/capture}
        {include file="card.tpl" title="Información General" content=$smarty.capture.general_content}
    </div>

    <div class="settings-tab-content" id="settings-tab-content-seo" role="tabpanel" aria-labelledby="settings-tab-seo" style="display:{if $active_tab|default:'general' == 'seo'}block{else}none{/if}">
        {capture name="seo_content"}
        <h3 class="text-sm font-semibold text-secondary mb-3">Metadatos y analítica</h3>
        <div class="grid grid-2 gap-4">
            {include file="forms.tpl" type="text" label="SEO - Título" name="app_seo_title" value=$settings.app.seo_title|default:'' placeholder="Opcional, usa para SEO"}
            {include file="forms.tpl" type="text" label="SEO - Descripción" name="app_seo_description" value=$settings.app.seo_description|default:'' placeholder="Opcional, usa para SEO"}
        </div>
        {include file="forms.tpl" type="text" label="Google Analytics ID (opcional)" name="app_google_analytics_id" value=$settings.app.google_analytics_id|default:'' placeholder="G-XXXXXXXXXX"}

        <hr class="my-4">

        <h3 class="text-sm font-semibold text-secondary mb-3">Robots y sitemap</h3>
        <div class="grid grid-2 gap-4">
            {include file="forms.tpl" type="text" label="URL base (opcional)" name="seo_base_url" value=$seo.base_url|default:'' placeholder="https://tudominio.com" help="Vacío = detectar el host actual del request. Solo completar si hay un proxy inverso."}
            {include file="forms.tpl" type="number" label="Posts máximos en el sitemap" name="seo_sitemap_posts_limit" value=$seo.sitemap_posts_limit|default:500 min="1" max="1000"}
        </div>

        <input type="hidden" name="seo_robots_enabled_seen" value="1">
        {include file="forms.tpl" type="checkbox" label="robots.txt habilitado" name="seo_robots_enabled" value=$seo.robots_enabled checkbox_label="Servir /robots.txt"}

        {include file="forms.tpl" type="textarea" label="Rutas bloqueadas en robots.txt" name="seo_robots_disallow" value=$seo.robots_disallow|default:'' rows=8 help="Una ruta por línea. Solo se aceptan rutas que empiecen con /."}

        <input type="hidden" name="seo_sitemap_enabled_seen" value="1">
        {include file="forms.tpl" type="checkbox" label="sitemap.xml habilitado" name="seo_sitemap_enabled" value=$seo.sitemap_enabled checkbox_label="Servir /sitemap.xml"}

        <input type="hidden" name="seo_sitemap_include_posts_seen" value="1">
        {include file="forms.tpl" type="checkbox" label="Incluir posts publicados" name="seo_sitemap_include_posts" value=$seo.sitemap_include_posts checkbox_label="Incluir posts publicados en el sitemap"}

        {include file="forms.tpl" type="textarea" label="URLs adicionales del sitemap" name="seo_sitemap_extra_urls" value=$seo.sitemap_extra_urls|default:'' rows=5 help="Una URL por línea (ruta relativa o del mismo dominio)."}

        <hr class="my-4">

        <h3 class="text-sm font-semibold text-secondary mb-3">Verificación de dominio</h3>
        {include file="forms.tpl" type="textarea" label="Etiquetas de verificación" name="seo_verification_tags" value=$seo.verification_tags|default:'' rows=5 placeholder="Ej.: google-site-verification=abc123 | msvalidate.01=token-abc | yandex-verification=otro-token" help="Una por línea con formato nombre=contenido. Ejemplos: Google Search Console (google-site-verification), Bing (msvalidate.01) y Yandex (yandex-verification). No acepta HTML."}

        <div class="form-actions">
            {include file="buttons.tpl" type="ghost" href="/robots.txt" icon="file-text" text="Ver robots.txt"}
            {include file="buttons.tpl" type="ghost" href="/sitemap.xml" icon="file-text" text="Ver sitemap.xml"}
        </div>
        <small class="form-help">Se generan en cada pedido con el dominio actual: no hay que regenerar archivos al cambiar de host.</small>
        {/capture}
        {include file="card.tpl" title="SEO y rastreadores" content=$smarty.capture.seo_content}
    </div>

    <div class="settings-tab-content" id="settings-tab-content-registro" role="tabpanel" aria-labelledby="settings-tab-registro" style="display:{if $active_tab|default:'general' == 'registro'}block{else}none{/if}">
        {capture name="registro_content"}
        {include file="forms.tpl" type="checkbox" label="Registro habilitado" name="registration_enabled" value=$settings.registration.enabled|default:true checkbox_label="Registro habilitado"}
        {include file="forms.tpl" type="checkbox" label="Requiere activación (email)" name="registration_activation_required" value=$settings.registration.activation_required|default:true checkbox_label="Requiere activación (email)"}
        <div class="grid grid-2 gap-4">
            {include file="forms.tpl" type="select" label="Rango por defecto" name="registration_default_rank" options=[
                ['value' => '1', 'label' => 'Novato'],
                ['value' => '2', 'label' => 'Iniciado'],
                ['value' => '3', 'label' => 'Semi-Nuevo'],
                ['value' => '4', 'label' => 'Nuevo'],
                ['value' => '5', 'label' => 'Regular'],
                ['value' => '6', 'label' => 'Full User'],
                ['value' => '7', 'label' => 'Great User'],
                ['value' => '8', 'label' => 'Gold User'],
                ['value' => '9', 'label' => 'Platinum User'],
                ['value' => '10', 'label' => 'Legendario'],
                ['value' => '11', 'label' => 'Veterano']
            ] value=$settings.registration.default_rank|default:1}
            {include file="forms.tpl" type="number" label="Mínimo de caracteres en usuario" name="registration_min_username_length" value=$settings.registration.min_username_length|default:6 min="3" max="50"}
            {include file="forms.tpl" type="number" label="Mínimo de caracteres en contraseña" name="registration_min_password_length" value=$settings.registration.min_password_length|default:8 min="4" max="100"}
        </div>

        <hr class="my-4">

        <h3 class="text-sm font-semibold text-secondary mb-3">Protección Anti-Spam (Captcha)</h3>
        {include file="forms.tpl" type="select" label="Proveedor de Captcha" name="registration_captcha_provider" options=[
            ['value' => 'none', 'label' => 'Sin captcha'],
            ['value' => 'recaptcha', 'label' => 'Google reCAPTCHA v3'],
            ['value' => 'hcaptcha', 'label' => 'hCaptcha'],
            ['value' => 'turnstile', 'label' => 'Cloudflare Turnstile']
        ] value=$settings.registration.captcha_provider|default:'none'}
        <div id="captcha-fields" style="{if $settings.registration.captcha_provider|default:'none' === 'none'}display:none{/if}">
            <div class="grid grid-2 gap-4">
                {include file="forms.tpl" type="text" label="Site Key" name="registration_captcha_site_key" value=$settings.registration.captcha_site_key|default:'' placeholder="Clave pública"}
                <div>
                    {include file="forms.tpl" type="password" label="Secret Key" name="registration_captcha_secret_key" value=$settings.registration.captcha_secret_key|default:'' placeholder="Clave secreta" show_value=true}
                    <div class="flex items-center gap-2 mt-1">
                        <button type="button" class="btn btn-sm btn-ghost" data-toggle-secret="registration_captcha_secret_key">
                            <i class="icon-eye"></i> <span>Ver clave</span>
                        </button>
                        {if $settings.registration.captcha_secret_key|default:''}
                            <span class="badge badge-success">Configurada</span>
                        {else}
                            <span class="badge badge-warning">Sin configurar</span>
                        {/if}
                    </div>
                    <small class="form-help">
                        Si lo dejás vacío se mantiene la clave que ya está guardada.
                        Para cambiarla, escribí la nueva. Para borrarla, tildá la casilla de abajo.
                    </small>
                    <label class="form-check mt-1">
                        <input type="checkbox" name="registration_captcha_secret_key_clear" value="1">
                        <span class="text-xs text-secondary">Borrar la clave secreta guardada</span>
                    </label>
                </div>
            </div>
        </div>
        {/capture}
        {include file="card.tpl" title="Configuración de Registro" content=$smarty.capture.registro_content}
    </div>

    <div class="settings-tab-content" id="settings-tab-content-security" role="tabpanel" aria-labelledby="settings-tab-security" style="display:{if $active_tab|default:'general' == 'security'}block{else}none{/if}">
        {capture name="security_content"}
        <div class="grid grid-2 gap-4">
            <div class="form-group">
                <label class="form-label">Intentos de login antes de bloqueo</label>
                <input type="number" name="security_login_attempts" value={$settings.security.login_attempts|default:5} min="1" max="20" class="form-control">
            </div>
            <div class="form-group">
                <label class="form-label">Duración del bloqueo (minutos)</label>
                <input type="number" name="security_lockout_duration" value={$settings.security.lockout_duration|default:30} min="1" max="1440" class="form-control">
            </div>
            <div class="form-group">
                <label class="form-label">Vida de la sesión (segundos)</label>
                <input type="number" name="security_session_lifetime" value={$settings.security.session_lifetime|default:7200} min="1800" max="86400" class="form-control">
            </div>
        </div>
        {/capture}
        {include file="card.tpl" title="Configuración de Seguridad" content=$smarty.capture.security_content}
    </div>

    <div class="settings-tab-content" id="settings-tab-content-points" role="tabpanel" aria-labelledby="settings-tab-points" style="display:{if $active_tab|default:'general' == 'points'}block{else}none{/if}">
        {capture name="points_content"}
        <div class="grid grid-2 gap-4">
            {include file="forms.tpl" type="number" label="Puntos por día" name="points_daily_points" value=$settings.points.daily_points|default:10 min="0" max="1000"}
            {include file="forms.tpl" type="number" label="Máximo por post" name="points_max_points_per_post" value=$settings.points.max_points_per_post|default:50 min="0" max="500"}
        </div>
        {/capture}
        {include file="card.tpl" title="Puntos por Actividad" content=$smarty.capture.points_content}
    </div>

    <div class="settings-tab-content" id="settings-tab-content-home" role="tabpanel" aria-labelledby="settings-tab-home" style="display:{if $active_tab|default:'general' == 'home'}block{else}none{/if}">
        {capture name="home_content"}
        {include file="forms.tpl" type="number" label="Posts por página" name="home_posts_per_page" value=$settings.home.posts_per_page|default:10 min="1" max="100"}
        {/capture}
        {include file="card.tpl" title="Página Principal" content=$smarty.capture.home_content}
    </div>

    <div class="settings-tab-content" id="settings-tab-content-fotos" role="tabpanel" aria-labelledby="settings-tab-fotos" style="display:{if $active_tab|default:'general' == 'fotos'}block{else}none{/if}">
        {capture name="fotos_content"}
        {include file="forms.tpl" type="select" label="Almacenamiento de fotos" name="photos_storage" options=[
            ['value' => 'local', 'label' => 'Servidor propio (storage/uploads/photos)'],
            ['value' => 'imgur', 'label' => 'Imgur'],
            ['value' => 'cloudinary', 'label' => 'Cloudinary']
        ] value=$settings.photos.storage|default:'local' help="Las fotos ya subidas conservan su backend original."}

        <hr class="my-4">

        <h3 class="text-sm font-semibold text-secondary mb-3">Imgur</h3>
        {include file="forms.tpl" type="text" label="Client ID" name="photos_imgur_client_id" value=$settings.photos.imgur_client_id|default:'' placeholder="Client-ID de tu aplicación Imgur"}

        <hr class="my-4">

        <h3 class="text-sm font-semibold text-secondary mb-3">Cloudinary</h3>
        <div class="grid grid-2 gap-4">
            {include file="forms.tpl" type="text" label="Cloud name" name="photos_cloudinary_cloud_name" value=$settings.photos.cloudinary_cloud_name|default:''}
            {include file="forms.tpl" type="text" label="Upload preset (unsigned)" name="photos_cloudinary_upload_preset" value=$settings.photos.cloudinary_upload_preset|default:''}
        </div>
        <div class="grid grid-2 gap-4">
            {include file="forms.tpl" type="text" label="API key" name="photos_cloudinary_api_key" value=$settings.photos.cloudinary_api_key|default:''}
            <div>
                {include file="forms.tpl" type="password" label="API secret" name="photos_cloudinary_api_secret" value=$settings.photos.cloudinary_api_secret|default:'' show_value=true placeholder="Solo para borrar fotos"}
                <label class="form-check mt-1">
                    <input type="checkbox" class="form-check-input" name="photos_cloudinary_api_secret_clear" value="1">
                    <span class="form-check-label">Borrar el API secret guardado</span>
                </label>
            </div>
        </div>
        <small class="form-help">
            Se deja vacío y se conserva el valor actual. El secret solo se usa para eliminar fotos en Cloudinary.
        </small>
        {/capture}
        {include file="card.tpl" title="Almacenamiento de Fotos" content=$smarty.capture.fotos_content}
    </div>

    <div class="settings-tab-content" id="settings-tab-content-mantenimiento" role="tabpanel" aria-labelledby="settings-tab-mantenimiento" style="display:{if $active_tab|default:'general' == 'mantenimiento'}block{else}none{/if}">
        {capture name="maintenance_content"}
        {include file="forms.tpl" type="checkbox" label="Activar modo mantenimiento" name="maintenance_mode" value=$settings.maintenance.mode|default:0 checkbox_label="Activar modo mantenimiento"}
        {include file="forms.tpl" type="textarea" label="Mensaje de mantenimiento" name="maintenance_message" value=$settings.maintenance.message|default:'El sitio está en mantenimiento. Prueba más tarde.' rows=3}
        {/capture}
        {include file="card.tpl" title="Modo Mantenimiento" content=$smarty.capture.maintenance_content}
    </div>

    <div class="form-actions">
        {include file="buttons.tpl" type="primary" button_type="submit" icon="check" text="Guardar cambios"}
    </div>
</form>

<script>
(function() {
    'use strict';
    // Las pestañas son enlaces a /admin/settings/TAB: el servidor decide
    // qué panel se muestra, así que acá solo queda la lógica de los campos.

    var captchaSelect = document.querySelector('select[name="registration_captcha_provider"]');
    var captchaFields = document.getElementById('captcha-fields');
    if (captchaSelect && captchaFields) {
        captchaSelect.addEventListener('change', function() {
            captchaFields.style.display = this.value === 'none' ? 'none' : 'block';
        });
    }

    // Mostrar / ocultar la clave secreta
    document.querySelectorAll('[data-toggle-secret]').forEach(function(button) {
        button.addEventListener('click', function() {
            var input = document.getElementById(this.getAttribute('data-toggle-secret'));

            if (!input) {
                return;
            }

            var hidden = input.type === 'password';
            input.type = hidden ? 'text' : 'password';

            var icon = this.querySelector('i');
            if (icon) {
                icon.className = hidden ? 'icon-eye-off' : 'icon-eye';
            }

            var label = this.querySelector('span');
            if (label) {
                label.textContent = hidden ? 'Ocultar clave' : 'Ver clave';
            }
        });
    });
})();
</script>
{/block}
