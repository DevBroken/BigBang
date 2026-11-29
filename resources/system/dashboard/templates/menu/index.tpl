{extends file="base-layout-dashboard.tpl"}

{block name=content}
    <div class="admin-header">
        <h1>Navegación</h1>
        <a href="/admin/menu/new" class="btn btn-primary">
            <i class="icon-plus"></i> Nuevo Elemento
        </a>
    </div>

    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Etiqueta</th>
                    <th>URL</th>
                    <th>Icono</th>
                    <th>Padre</th>
                    <th>Visibilidad</th>
                    <th>Estado</th>
                    <th class="admin-actions-head">Acciones</th>
                </tr>
            </thead>
            <tbody>
                {foreach $items as $item}
                <tr{if !$item.is_active} class="row-inactive{/if}">
                    <td>{$item.id}</td>
                    <td>
                        <span class="font-semibold">{$item.label}</span>
                    </td>
                    <td><code>{$item.url}</code></td>
                    <td>
                        {if $item.icon}
                            <i class="icon-{$item.icon}"></i> {$item.icon}
                        {else}
                            <span class="text-secondary">-</span>
                        {/if}
                    </td>
                    <td>
                        {if $item.parent_id}
                            {foreach $items as $p}
                                {if $p.id == $item.parent_id}
                                    <span class="badge badge-secondary">{$p.label}</span>
                                {/if}
                            {/foreach}
                        {else}
                            <span class="text-secondary">-</span>
                        {/if}
                    </td>
                    <td>
                        {if $item.visibility == 'public'}
                            <span class="badge badge-success">Público</span>
                        {elseif $item.visibility == 'registered'}
                            <span class="badge badge-info">Registrados</span>
                        {elseif $item.visibility == 'rank'}
                            <span class="badge badge-warning">Por rango</span>
                        {elseif $item.visibility == 'admin'}
                            <span class="badge badge-error">Admin</span>
                        {/if}
                    </td>
                    <td>
                        {if $item.is_active}
                            <span class="badge badge-success">Activo</span>
                        {else}
                            <span class="badge badge-hidden">Inactivo</span>
                        {/if}
                    </td>
                    <td class="admin-actions">
                        <form method="POST" action="/admin/menu/{$item.id}/up" style="display:inline">
                            <input type="hidden" name="_token" value="{$csrf}">
                            <button type="submit" class="btn btn-sm btn-ghost" title="Subir">
                                <i class="icon-arrow-up"></i>
                            </button>
                        </form>
                        <form method="POST" action="/admin/menu/{$item.id}/down" style="display:inline">
                            <input type="hidden" name="_token" value="{$csrf}">
                            <button type="submit" class="btn btn-sm btn-ghost" title="Bajar">
                                <i class="icon-arrow-down"></i>
                            </button>
                        </form>
                        <a href="/admin/menu/edit/{$item.id}" class="btn btn-sm btn-ghost" title="Editar">
                            <i class="icon-edit"></i>
                        </a>
                        <form method="POST" action="/admin/menu/{$item.id}/toggle" style="display:inline">
                            <input type="hidden" name="_token" value="{$csrf}">
                            <button type="submit" class="btn btn-sm btn-ghost" title="{if $item.is_active}Desactivar{else}Activar{/if}">
                                <i class="icon-{if $item.is_active}eye-off{else}eye{/if}"></i>
                            </button>
                        </form>
                        <form method="POST" action="/admin/menu/{$item.id}/delete" style="display:inline" data-confirm="¿Eliminar este elemento del menú?">
                            <input type="hidden" name="_token" value="{$csrf}">
                            <button type="submit" class="btn btn-sm btn-danger" title="Eliminar">
                                <i class="icon-trash-2"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                {/foreach}
            </tbody>
        </table>
    </div>

    {if empty($items)}
    <div class="admin-card mt-4">
        <div class="admin-card-body text-center py-8">
            <p class="text-secondary">No hay elementos en el menú.</p>
            <a href="/admin/menu/new" class="btn btn-primary mt-2">
                <i class="icon-plus"></i> Crear primer elemento
            </a>
        </div>
    </div>
    {/if}
{/block}
