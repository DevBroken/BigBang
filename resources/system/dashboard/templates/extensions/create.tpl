{extends file="base-layout-dashboard.tpl"}

{block name=content}
<div class="admin-header">
    <h1>Crear extensión</h1>
    {include file="buttons.tpl" type="secondary" href="/admin/{$types[$type]}" text="Volver al listado" icon="arrow-left"}
</div>

{if count($errors) > 0}
    <div class="alert alert-error" role="alert">
        <i class="icon-alert-circle alert-icon" aria-hidden="true"></i>
        <div class="alert-content">
            {foreach $errors as $error}
                <p class="alert-message">{$error}</p>
            {/foreach}
        </div>
    </div>
{/if}

{if !$zip_available}
    <div class="alert alert-warning" role="status">
        <i class="icon-alert-triangle alert-icon" aria-hidden="true"></i>
        <div class="alert-content">
            <p class="alert-message">La extensión ZIP de PHP no está habilitada. Se creará la carpeta, pero no se podrá generar el paquete hasta activarla en el servidor.</p>
        </div>
    </div>
{/if}

<div class="settings-tabs" role="tablist" aria-label="Tipo de extensión">
    {foreach $types as $key => $folder}
        <a href="/admin/extensions/create?type={$key}" class="settings-tab{if $type == $key} active{/if}" role="tab" aria-selected="{if $type == $key}true{else}false{/if}">
            {if $key === 'mod'}Mod{/if}{if $key === 'plugin'}Plugin{/if}{if $key === 'page'}Página{/if}
        </a>
    {/foreach}
</div>

<div class="admin-section">
    <div class="admin-card">
        <div class="admin-card-header">
            <h3 class="card-title">Datos de la nueva extensión</h3>
        </div>
        <div class="admin-card-body">
            <form method="POST" action="/admin/extensions/create">
                <input type="hidden" name="_token" value="{$csrf}">
                <input type="hidden" name="type" value="{$type}">

                <div class="grid grid-2 gap-4">
                    {include file="forms.tpl" type="text" label="Slug" name="slug" value=$values.slug placeholder="mi-mod" required=true help="Minúsculas, números y guiones. Se usa como nombre de carpeta."}
                    {include file="forms.tpl" type="text" label="Nombre" name="name" value=$values.name placeholder="Mi Mod" required=true}
                </div>

                {include file="forms.tpl" type="textarea" label="Descripción" name="description" value=$values.description rows=3 placeholder="Describe qué hace la extensión"}

                <div class="grid grid-2 gap-4">
                    {include file="forms.tpl" type="text" label="Autor" name="author" value=$values.author}

                    {if $type === 'mod' || $type === 'plugin'}
                        {include file="forms.tpl" type="text" label="Hook" name="hook" value=$values.hook help="Zona donde se ejecutará por defecto."}
                    {else}
                        {include file="forms.tpl" type="checkbox" label="Agregar al menú" name="menu" value=$values.menu checkbox_label="Agregar un ítem al menú principal"}
                    {/if}
                </div>

                {include file="forms.tpl" type="checkbox" label="Crear migración base" name="migration" value=$values.migration checkbox_label="Incluir migration/install.php (sin tablas)"}
                {include file="forms.tpl" type="checkbox" label="Generar ZIP automáticamente" name="create_zip" value=$values.create_zip checkbox_label="Generar ZIP en storage/downloads/"}

                <p class="text-xs text-secondary mt-2">
                    La carpeta se crea en <code>extends/{$types[$type]}/{$values.slug|default:'slug'}/</code>.
                    Después podés editar los archivos y usar el botón <strong>ZIP</strong> en el listado para regenerar el paquete.
                    Si no existe en GitHub, el ZIP es la forma de distribuirlo.
                </p>

                <div class="form-actions">
                    {include file="buttons.tpl" type="primary" button_type="submit" icon="plus" text="Crear extensión"}
                </div>
            </form>
        </div>
    </div>
</div>
{/block}
