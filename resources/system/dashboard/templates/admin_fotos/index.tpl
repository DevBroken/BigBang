{extends file="base-layout-dashboard.tpl"}

{block name=content}
<div class="admin-header">
    <h1>Gestión de Fotos</h1>
    <p class="text-secondary">{$total} foto{if $total != 1}s{/if} en la galería</p>
</div>

{if $deleted|default:false}
    <div class="alert alert-success" role="status">
        <i class="icon-check-circle alert-icon" aria-hidden="true"></i>
        <div class="alert-content"><p class="alert-message">Foto eliminada correctamente.</p></div>
    </div>
{/if}

<div class="admin-toolbar">
    <form method="GET" action="/admin/fotos" class="admin-search">
        <input type="text" name="search" value="{$search|default:''}" placeholder="Buscar por título o autor..." class="form-control">
        <button type="submit" class="btn btn-primary">Buscar</button>
    </form>
</div>

<div class="admin-table-wrap">
    <table class="admin-table">
        <thead>
            <tr>
                <th>Vista</th>
                <th>Título</th>
                <th>Autor</th>
                <th>Dimensiones</th>
                <th>Interacciones</th>
                <th>Fecha</th>
                <th class="admin-actions-head">Acciones</th>
            </tr>
        </thead>
        <tbody>
            {if $items}
                {foreach $items as $item}
                <tr>
                    <td>
                        <a href="/fotos/{$item.photo.id}" target="_blank" rel="noopener" title="Ver foto">
                            <img src="{$item.url}" alt="" loading="lazy" style="width:56px;height:56px;object-fit:cover;border-radius:var(--radius-sm);display:block;">
                        </a>
                    </td>
                    <td><a href="/fotos/{$item.photo.id}" target="_blank" rel="noopener">{$item.photo.title|truncate:60|escape:'html'}</a></td>
                    <td>{$item.photo.author_name|default:'Anónimo'|escape:'html'}</td>
                    <td>{if $item.photo.width && $item.photo.height}{$item.photo.width} × {$item.photo.height}{else}—{/if}</td>
                    <td>
                        <i class="icon-star" aria-hidden="true"></i> {$item.photo.votes_count}
                        · <i class="icon-message-circle" aria-hidden="true"></i> {$item.photo.comments_count}
                        · <i class="icon-heart" aria-hidden="true"></i> {$item.photo.favorites_count}
                    </td>
                    <td>{$item.photo.created_at|humandate}</td>
                    <td class="admin-actions">
                        <a href="/fotos/{$item.photo.id}" class="btn btn-sm btn-ghost" title="Ver" target="_blank" rel="noopener">
                            <i class="icon-eye" aria-hidden="true"></i>
                        </a>
                        <form method="POST" action="/admin/fotos/{$item.photo.id}/eliminar" class="admin-inline-form" data-confirm="¿Borrar esta foto? No se puede deshacer." data-confirm-danger="1" data-confirm-title="Eliminar foto">
                            <input type="hidden" name="_token" value="{$csrf}">
                            <button type="submit" class="btn btn-sm btn-ghost" title="Eliminar">
                                <i class="icon-trash-2" aria-hidden="true"></i>
                                <span class="sr-only">Eliminar</span>
                            </button>
                        </form>
                    </td>
                </tr>
                {/foreach}
            {else}
                <tr><td colspan="7" class="text-center text-secondary">No se encontraron fotos.</td></tr>
            {/if}
        </tbody>
    </table>
</div>
{/block}
