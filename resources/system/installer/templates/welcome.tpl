{extends file="layout.tpl"}

{block name=content}
<div style="text-align: center; padding: 2rem 0;">
    <div style="width: 80px; height: 80px; border-radius: 50%; background: linear-gradient(135deg, #0A84FF 0%, #0070E0 100%); display: inline-flex; align-items: center; justify-content: center; margin-bottom: 1.5rem;">
        <svg width="80" height="80" viewBox="0 0 76 76" xmlns="http://www.w3.org/2000/svg" baseProfile="full" xml:space="preserve"><path fill="#fff" d="m24.902 43.038.194.392C26.17 49.585 31.538 54.265 38 54.265s11.831-4.68 12.904-10.835l.194-.392c0-2.274 1.594-3.742 3.868-3.742 1.977 0 3.22 1.883 3.617 3.742C57.638 52.765 47.976 61.75 38 61.75s-19.638-8.985-20.583-18.712c.397-1.859 1.64-3.743 3.617-3.743 2.274 0 3.867 1.47 3.867 3.743m1.87-22.455a5.614 5.614 0 1 1 0 11.228 5.614 5.614 0 0 1 0-11.228m22.455 0a5.614 5.614 0 1 1 0 11.228 5.614 5.614 0 0 1 0-11.228"/></svg>
    </div>
    <h2 style="font-size: 1.5rem; font-weight: 700; margin-bottom: 1rem;">Bienvenido a BigBang</h2>
    <p style="color: #666; line-height: 1.7; max-width: 400px; margin: 0 auto 2rem;">
        BigBang es una plataforma moderna de link-sharing construida con PHP 8+, diseñada para ser rápida, segura y extensible.
    </p>
    
    <div class="info-box" style="text-align: left; max-height: 300px; overflow-y: auto;">
        <div class="info-box-title">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                <polyline points="14 2 14 8 20 8"></polyline>
                <line x1="16" y1="13" x2="8" y2="13"></line>
                <line x1="16" y1="17" x2="8" y2="17"></line>
                <polyline points="10 9 9 9 8 9"></polyline>
            </svg>
            Licencia MIT
        </div>
        <pre class="pre-license">{$licenseText|default:'Licencia MIT - Ver archivo LICENSE en el repositorio'}</pre>
    </div>

    <div class="checkbox-group">
        <input type="checkbox" name="agree_license" id="agree_license" required>
        <label for="agree_license">
            Acepto los términos de la licencia MIT y confirmo que tengo los requisitos del servidor.
        </label>
    </div>
{/block}

{block name=form_fields}
    <input type="hidden" name="agree_license" value="1">
    {if $install_token_required|default:false}
        <div class="form-group" style="text-align: left; margin-top: 1rem;">
            <label for="install_token" style="display: block; margin-bottom: .35rem; font-weight: 600;">Token de instalación</label>
            <input type="password" name="install_token" id="install_token" class="form-control" autocomplete="off" required style="width: 100%; padding: .6rem; box-sizing: border-box;">
            <small style="display: block; margin-top: .35rem; color: #666;">Generado por <code>bin/setup</code>. Lo pedimos una sola vez para evitar que otra persona ocupe la instalación.</small>
        </div>
    {/if}
{/block}