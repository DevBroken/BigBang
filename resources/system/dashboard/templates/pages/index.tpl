{extends file="base-layout-dashboard.tpl"}

{block name=content}
<div class="admin-header">
    <h1>Páginas</h1>
    <div class="flex items-center gap-2">
        {include file="buttons.tpl" type="secondary" href="/admin/extensions/create?type=page" text="Crear Página" icon="plus"}
        {include file="buttons.tpl" type="primary" href="/admin/pages/install" text="Instalar Página" icon="upload"}
    </div>
</div>

{if $created|default:''}
    <div class="alert alert-success" role="status">
        <i class="icon-check-circle alert-icon" aria-hidden="true"></i>
        <div class="alert-content">
            <p class="alert-message">Página <strong>{$created}</strong> creada correctamente.</p>
            {if $packaged|default:false}
                <p class="alert-message"><a href="/admin/extensions/download/{$created}" class="btn btn-sm btn-ghost"><i class="icon-download"></i> Descargar ZIP</a></p>
            {/if}
        </div>
    </div>
{/if}
{if $zip_error|default:''}
    <div class="alert alert-error" role="alert">
        <div class="alert-content"><p class="alert-message">No se pudo generar el ZIP: {$zip_error}</p></div>
    </div>
{/if}

<div class="admin-table-wrap">
    <table class="admin-table">
        <thead>
            <tr>
                <th>Nombre</th>
                <th>Slug</th>
                <th>Versión</th>
                <th>Autor</th>
                <th>Estado</th>
                <th class="admin-actions-head">Acciones</th>
            </tr>
        </thead>
        <tbody>
            {if $pages}
                {foreach $pages as $p}
                <tr>
                    <td>
                        <strong>{$p->name}</strong>
                        {if $p->description}<br><code class="text-xs text-secondary">{$p->description|truncate:50}</code>{/if}
                    </td>
                    <td><code class="text-xs">{$p->slug}</code></td>
                    <td>{$p->version}</td>
                    <td>{$p->author|default:'-'}</td>
                    <td>
                        {if $p->status === 'active'}
                            <span class="badge badge-success">Activo</span>
                        {elseif $p->status === 'installed'}
                            <span class="badge badge-warning">Instalado</span>
                        {else}
                            <span class="badge badge-hidden">Desactivado</span>
                        {/if}
                    </td>
                    <td class="admin-actions">
                        {if $zip_available|default:false}
                        <form method="POST" action="/admin/extensions/package/page/{$p->slug}" style="display:inline">
                            <input type="hidden" name="_token" value="{$csrf}">
                            <button type="submit" class="btn btn-sm btn-ghost" title="Crear / actualizar ZIP">
                                <i class="icon-download"></i>
                            </button>
                        </form>
                        {/if}
                        <a href="/admin/pages/edit/{$p->slug}" class="btn btn-sm btn-ghost" title="Editar">
                            <i class="icon-edit"></i>
                        </a>
                        {if $p->status !== 'active'}
                        <form method="POST" action="/admin/pages/activate/{$p->slug}" style="display:inline">
                            <input type="hidden" name="_token" value="{$csrf}">
                            <button type="submit" class="btn btn-sm btn-ghost" title="Activar">
                                <i class="icon-power"></i>
                            </button>
                        </form>
                        {/if}
                        {if $p->status === 'active'}
                        <form method="POST" action="/admin/pages/deactivate/{$p->slug}" style="display:inline">
                            <input type="hidden" name="_token" value="{$csrf}">
                            <button type="submit" class="btn btn-sm btn-ghost" title="Desactivar">
                                <i class="icon-pause"></i>
                            </button>
                        </form>
                        {/if}
                        <form method="POST" action="/admin/pages/uninstall/{$p->slug}" style="display:inline" data-confirm="¿Desinstalar esta página? Las tablas y sus datos se conservarán.">
                            <input type="hidden" name="_token" value="{$csrf}">
                            <button type="submit" class="btn btn-sm btn-danger" title="Desinstalar (conservar datos)">
                                <i class="icon-trash-2"></i>
                            </button>
                        </form>
                        <form method="POST" action="/admin/pages/uninstall/{$p->slug}" style="display:inline" data-confirm="ATENCIÓN: se borrarán las tablas de esta página y TODOS sus datos. Esta acción no se puede deshacer. ¿Continuar?" data-confirm-danger="1">
                            <input type="hidden" name="_token" value="{$csrf}">
                            <input type="hidden" name="drop_data" value="1">
                            <button type="submit" class="btn btn-sm btn-danger" title="Desinstalar y borrar datos">
                                <i class="icon-database"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                {/foreach}
            {else}
                <tr><td colspan="6" class="admin-table-empty">No hay páginas instaladas.</td></tr>
            {/if}
        </tbody>
    </table>
</div>
{/block}
