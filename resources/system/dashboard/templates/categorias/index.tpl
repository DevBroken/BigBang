{extends file="base-layout-dashboard.tpl"}

{block name=content}
<div class="admin-header">
    <h1>Categorías</h1>
    <a href="/admin/categories/new" class="btn btn-primary">
        <i class="icon-plus"></i> Nueva Categoría
    </a>
</div>

<div class="admin-table-wrap">
    <table class="admin-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Color</th>
                <th>Nombre</th>
                <th>Slug</th>
                <th>Posts</th>
                <th>Estado</th>
                <th>Orden</th>
                <th class="admin-actions-head">Acciones</th>
            </tr>
        </thead>
        <tbody>
            {if $categories}
                {foreach $categories as $cat}
                <tr>
                    <td>{$cat.id}</td>
                    <td>
                        <span class="color-dot" style="background: {$cat.color|default:'#6366f1'}"></span>
                    </td>
                    <td>{$cat.name}</td>
                    <td><code>{$cat.slug}</code></td>
                    <td>{$cat.posts_count}</td>
                    <td>
                        {if $cat.is_active}
                            <span class="badge badge-success">Activa</span>
                        {else}
                            <span class="badge badge-warning">Inactiva</span>
                        {/if}
                    </td>
                    <td>{$cat.sort_order}</td>
                    <td class="admin-actions">
                        <a href="/admin/categories/edit/{$cat.id}" class="btn btn-sm btn-ghost" title="Editar">
                            <i class="icon-edit"></i>
                        </a>
                        <form method="POST" action="/admin/categories/{$cat.id}" style="display:inline">
                            <input type="hidden" name="_token" value="{$csrf}">
                            <input type="hidden" name="name" value="{$cat.name}">
                            <input type="hidden" name="description" value="{$cat.description|default:''}">
                            <input type="hidden" name="color" value="{$cat.color|default:'#6366f1'}">
                            <input type="hidden" name="sort_order" value="{$cat.sort_order}">
                            <input type="hidden" name="is_active" value="{if $cat.is_active}0{else}1{/if}">
                            <button type="submit" class="btn btn-sm btn-ghost" title="{if $cat.is_active}Desactivar{else}Activar{/if}">
                                <i class="icon-{if $cat.is_active}eye-off{else}eye{/if}"></i>
                            </button>
                        </form>
                        <form method="POST" action="/admin/categories/{$cat.id}/delete" style="display:inline" data-confirm="¿Eliminar esta categoría?">
                            <input type="hidden" name="_token" value="{$csrf}">
                            <button type="submit" class="btn btn-sm btn-ghost text-danger" title="Eliminar">
                                <i class="icon-trash-2"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                {/foreach}
            {else}
                <tr><td colspan="8" class="text-center text-secondary">No hay categorías.</td></tr>
            {/if}
        </tbody>
    </table>
</div>
{/block}