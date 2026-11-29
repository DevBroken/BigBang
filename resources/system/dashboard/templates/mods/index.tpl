{extends file="base-layout-dashboard.tpl"}

{block name=content}
<div class="admin-header">
    <h1>Mods</h1>
    <div class="flex items-center gap-2">
        {include file="buttons.tpl" type="secondary" href="/admin/extensions/create?type=mod" text="Crear Mod" icon="plus"}
        {include file="buttons.tpl" type="secondary" href="/admin/mods/widgets" text="Widgets" icon="layout"}
        {include file="buttons.tpl" type="primary" href="/admin/mods/install" text="Instalar Mod" icon="upload"}
    </div>
</div>

{if $created|default:''}
    <div class="alert alert-success" role="status">
        <i class="icon-check-circle alert-icon" aria-hidden="true"></i>
        <div class="alert-content">
            <p class="alert-message">Mod <strong>{$created}</strong> creado correctamente.</p>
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
            {if $mods}
                {foreach $mods as $m}
                <tr>
                    <td>
                        <strong>{$m->name}</strong>
                        {if $m->description}<br><code class="text-xs text-secondary">{$m->description|truncate:50}</code>{/if}
                    </td>
                    <td><code class="text-xs">{$m->slug}</code></td>
                    <td>{$m->version}</td>
                    <td>{$m->author|default:'-'}</td>
                    <td>
                        {if $m->status === 'active'}
                            <span class="badge badge-success">Activo</span>
                        {elseif $m->status === 'installed'}
                            <span class="badge badge-warning">Instalado</span>
                        {else}
                            <span class="badge badge-hidden">Desactivado</span>
                        {/if}
                    </td>
                    <td class="admin-actions">
                        {if $zip_available|default:false}
                        <form method="POST" action="/admin/extensions/package/mod/{$m->slug}" style="display:inline">
                            <input type="hidden" name="_token" value="{$csrf}">
                            <button type="submit" class="btn btn-sm btn-ghost" title="Crear / actualizar ZIP">
                                <i class="icon-download"></i>
                            </button>
                        </form>
                        {/if}
                        {if $m->status !== 'active'}
                        <form method="POST" action="/admin/mods/activate/{$m->slug}" style="display:inline">
                            <input type="hidden" name="_token" value="{$csrf}">
                            <button type="submit" class="btn btn-sm btn-ghost" title="Activar">
                                <i class="icon-power"></i>
                            </button>
                        </form>
                        {/if}
                        {if $m->status === 'active'}
                        <form method="POST" action="/admin/mods/deactivate/{$m->slug}" style="display:inline">
                            <input type="hidden" name="_token" value="{$csrf}">
                            <button type="submit" class="btn btn-sm btn-ghost" title="Desactivar">
                                <i class="icon-pause"></i>
                            </button>
                        </form>
                        {/if}
                        <form method="POST" action="/admin/mods/uninstall/{$m->slug}" style="display:inline" data-confirm="¿Desinstalar este mod? Las tablas y sus datos se conservarán.">
                            <input type="hidden" name="_token" value="{$csrf}">
                            <button type="submit" class="btn btn-sm btn-danger" title="Desinstalar (conservar datos)">
                                <i class="icon-trash-2"></i>
                            </button>
                        </form>
                        <form method="POST" action="/admin/mods/uninstall/{$m->slug}" style="display:inline" data-confirm="ATENCIÓN: se borrarán las tablas de este mod y TODOS sus datos. Esta acción no se puede deshacer. ¿Continuar?" data-confirm-danger="1">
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
                <tr><td colspan="6" class="admin-table-empty">No hay mods instalados.</td></tr>
            {/if}
        </tbody>
    </table>
</div>
{/block}
