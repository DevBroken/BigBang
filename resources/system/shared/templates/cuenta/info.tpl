{extends file="layout/base-layout.tpl"}

{block name="head"}
    <title>{$title}</title>
{/block}

{block name="content"}
<div class="account-page">
    <h1>Editar información personal</h1>

    {include file="cuenta/nav.tpl" active="perfil"}

    <div class="account-content">
        {if !empty($errors)}
            <div class="alert alert-error">
                <ul>
                    {foreach from=$errors item=error}
                        <li>{$error}</li>
                    {/foreach}
                </ul>
            </div>
        {/if}

        {if !empty($success)}
            <div class="alert alert-success">{$success}</div>
        {/if}

        <form method="POST" action="/cuenta/info" class="form">
            <input type="hidden" name="_token" value="{$csrf}">

            <div class="form-group">
                <label for="bio">Biografía</label>
                <textarea name="bio" id="bio" rows="4" maxlength="500">{$old.bio|default:$user->bio}</textarea>
            </div>

            <div class="form-group">
                <label for="website">Sitio web</label>
                <input type="url" name="website" id="website" value="{$old.website|default:$user->website}">
            </div>

            <div class="form-group">
                <label for="location">Ubicación</label>
                <input type="text" name="location" id="location" value="{$old.location|default:$user->location}" maxlength="100">
            </div>

            <div class="form-group">
                <label for="gender">Género</label>
                <select name="gender" id="gender">
                    <option value="none" {if ($old.gender|default:$user->gender) == 'none'}selected{/if}>No especificar</option>
                    <option value="male" {if ($old.gender|default:$user->gender) == 'male'}selected{/if}>Masculino</option>
                    <option value="female" {if ($old.gender|default:$user->gender) == 'female'}selected{/if}>Femenino</option>
                    <option value="other" {if ($old.gender|default:$user->gender) == 'other'}selected{/if}>Otro</option>
                </select>
            </div>

            <div class="form-group">
                <label for="country_code">País (código)</label>
                <input type="text" name="country_code" id="country_code" value="{$old.country_code|default:$user->countryCode}" maxlength="2" placeholder="AR, MX, ES...">
            </div>

            <div class="form-group">
                <label for="birthdate">Fecha de nacimiento</label>
                <input type="date" name="birthdate" id="birthdate" value="{$old.birthdate|default:$user->birthdate}">
            </div>

            <div class="form-group">
                <label for="signature">Firma</label>
                <textarea name="signature" id="signature" rows="2" maxlength="300">{$old.signature|default:$user->signature}</textarea>
            </div>

            <fieldset class="form-group">
                <legend>Redes sociales</legend>
                <div class="social-inputs">
                    <div class="social-field">
                        <label for="social_facebook">Facebook</label>
                        <input type="url" name="social_facebook" id="social_facebook" value="{$old.social_facebook|default:''}">
                    </div>
                    <div class="social-field">
                        <label for="social_twitter">Twitter / X</label>
                        <input type="url" name="social_twitter" id="social_twitter" value="{$old.social_twitter|default:''}">
                    </div>
                    <div class="social-field">
                        <label for="social_instagram">Instagram</label>
                        <input type="url" name="social_instagram" id="social_instagram" value="{$old.social_instagram|default:''}">
                    </div>
                    <div class="social-field">
                        <label for="social_youtube">YouTube</label>
                        <input type="url" name="social_youtube" id="social_youtube" value="{$old.social_youtube|default:''}">
                    </div>
                    <div class="social-field">
                        <label for="social_twitch">Twitch</label>
                        <input type="url" name="social_twitch" id="social_twitch" value="{$old.social_twitch|default:''}">
                    </div>
                </div>
            </fieldset>

            <button type="submit" class="btn btn-primary">Guardar cambios</button>
        </form>
    </div>
</div>
{/block}
