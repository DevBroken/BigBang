{extends file="layout/base-layout.tpl"}

{block name="head"}
    <title>{$title}</title>
{/block}

{block name="content"}
<div class="account-page">
    <h1>Cambiar nombre de usuario</h1>

    {include file="cuenta/nav.tpl" active="nick"}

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

        <form method="POST" action="/cuenta/nick" class="form">
            <input type="hidden" name="_token" value="{$csrf}">

            <div class="form-group">
                <label for="username">Nuevo nombre de usuario</label>
                <input type="text" name="username" id="username" value="{$user->username}" required minlength="3" pattern="[a-zA-Z0-9_]+">
                <small class="form-help">Solo letras, números y guiones bajos. Mínimo 3 caracteres.</small>
            </div>

            <button type="submit" class="btn btn-primary">Cambiar nombre</button>
        </form>
    </div>
</div>
{/block}
