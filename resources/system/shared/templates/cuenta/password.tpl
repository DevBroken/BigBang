{extends file="layout/base-layout.tpl"}

{block name="head"}
    <title>{$title}</title>
{/block}

{block name="content"}
<div class="account-page">
    <h1>Cambiar contraseña</h1>

    {include file="cuenta/nav.tpl" active="password"}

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

        <form method="POST" action="/cuenta/password" class="form">
            <input type="hidden" name="_token" value="{$csrf}">

            <div class="form-group">
                <label for="current_password">Contraseña actual</label>
                <input type="password" name="current_password" id="current_password" required>
            </div>

            <div class="form-group">
                <label for="new_password">Nueva contraseña</label>
                <input type="password" name="new_password" id="new_password" required minlength="8">
                <small class="form-help">Mínimo 8 caracteres, debe incluir mayúsculas, minúsculas y números</small>
            </div>

            <div class="form-group">
                <label for="new_password_confirm">Confirmar nueva contraseña</label>
                <input type="password" name="new_password_confirm" id="new_password_confirm" required>
            </div>

            <button type="submit" class="btn btn-primary">Cambiar contraseña</button>
        </form>
    </div>
</div>
{/block}
