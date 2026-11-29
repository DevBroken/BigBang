{extends file="base-layout-dashboard.tpl"}

{block name=content}
<div class="admin-header">
    <h1>Editar: {$page->name}</h1>
    {include file="buttons.tpl" type="secondary" href="/admin/pages" text="Volver" icon="arrow-left"}
</div>

<div class="admin-card">
    <div class="admin-card-body">
        <form method="post" action="/admin/pages/edit/{$slug}">
            <input type="hidden" name="_token" value="{$csrf}" />

            {include file="forms.tpl" type="text" label="Nombre" name="name" value=$page->name required=true}

            {include file="forms.tpl" type="text" label="Slug" name="slug" value=$slug help="No se puede cambiar"}

            {include file="forms.tpl" type="text" label="Versión" name="version" value=$page->version}

            {include file="forms.tpl" type="text" label="Autor" name="author" value=$page->author}

            {include file="forms.tpl" type="textarea" label="Descripción" name="description" value=$page->description rows=3}

            {include file="forms.tpl" type="select" label="Estado" name="status" value=$page->status options=[
                ['value' => 'active', 'label' => 'Activo'],
                ['value' => 'installed', 'label' => 'Instalado'],
                ['value' => 'disabled', 'label' => 'Desactivado']
            ]}

            <div style="margin-top: var(--spacing-lg);">
                {include file="buttons.tpl" type="primary" text="Guardar cambios" icon="save"}
            </div>
        </form>
    </div>
</div>
{/block}
