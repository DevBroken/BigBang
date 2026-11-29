{extends file="layout-auth.tpl"}

{block name=content}
<div class="auth-card">
    <h1 class="auth-title">Crear Cuenta</h1>
    <p class="auth-subtitle">Registra tu cuenta en BigBang para comenzar.</p>

    {if isset($errors) && count($errors) > 0}
        <div class="alert alert-error" role="alert">
            <i class="icon-alert-circle alert-icon" aria-hidden="true"></i>
            <div class="alert-content">
                {foreach $errors as $error}
                    <p class="alert-message">{$error}</p>
                {/foreach}
            </div>
        </div>
    {/if}

    <form method="POST" action="/register" id="register-form" novalidate autocomplete="off">
        <input type="hidden" name="_token" value="{$csrf}">

        {include file="forms.tpl" type="text" label="Usuario" name="username" required=true help="Mínimo {$settings.registration.min_username_length|default:6} caracteres. Solo letras, números y guiones bajos." minlength="{$settings.registration.min_username_length|default:6}" autocomplete="off" value="{$old.username|default:''}" autofocus=true}

        {include file="forms.tpl" type="email" label="Email" name="email" required=true autocomplete="off" value="{$old.email|default:''}"}

        {include file="forms.tpl" type="password" label="Contraseña" name="password" required=true help="Mínimo {$settings.registration.min_password_length|default:8} caracteres. Debe incluir mayúsculas, minúsculas y números." minlength="{$settings.registration.min_password_length|default:8}"}

        {include file="forms.tpl" type="password" label="Confirmar Contraseña" name="password_confirm" required=true}

        {if $captcha_provider|default:'none' !== 'none'}
        <div class="form-group" style="margin-bottom: 1.5rem;">
            <div class="captcha-widget">
                {if $captcha_provider === 'recaptcha'}
                    <input type="hidden" name="captcha_token" id="captcha-token">
                    <script src="https://www.google.com/recaptcha/api.js?render={$captcha_site_key}" async defer></script>
                    <script>
                    (function() {
                        var siteKey = '{$captcha_site_key}';
                        function executeCaptcha() {
                            if (typeof grecaptcha === 'undefined') { setTimeout(executeCaptcha, 100); return; }
                            grecaptcha.ready(function() {
                                grecaptcha.execute(siteKey, { action: 'register' }).then(function(token) {
                                    var el = document.getElementById('captcha-token');
                                    if (el) el.value = token;
                                });
                            });
                        }
                        if (document.readyState === 'loading') {
                            document.addEventListener('DOMContentLoaded', executeCaptcha);
                        } else {
                            executeCaptcha();
                        }
                    })();
                    </script>
                {elseif $captcha_provider === 'hcaptcha'}
                    <input type="hidden" name="captcha_token" id="captcha-token">
                    <div class="h-captcha" data-sitekey="{$captcha_site_key}" data-callback="onCaptchaSuccess" data-expired-callback="onCaptchaExpire"></div>
                    <script src="https://js.hcaptcha.com/1/api.js" async defer></script>
                {elseif $captcha_provider === 'turnstile'}
                    <input type="hidden" name="captcha_token" id="captcha-token">
                    <div class="cf-turnstile" data-sitekey="{$captcha_site_key}" data-callback="onCaptchaSuccess" data-expired-callback="onCaptchaExpire"></div>
                    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
                {/if}
            </div>
        </div>
        {/if}

        <div class="auth-form">
            <button type="submit" class="btn btn-primary btn-block btn-lg">Crear Cuenta</button>
        </div>
    </form>

    <div class="auth-form-row">
        <span class="text-muted">¿Ya tienes cuenta?</span>
        <a href="/login" class="btn-link">Inicia sesión</a>
    </div>
</div>

{if $captcha_provider|default:'none' !== 'none'}
<script>
function onCaptchaSuccess(token) {
    document.getElementById('captcha-token').value = token;
}
function onCaptchaExpire() {
    document.getElementById('captcha-token').value = '';
}
</script>
{/if}
{/block}
