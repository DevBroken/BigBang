{extends file="base-layout-dashboard.tpl"}

{block name=content}
<div class="admin-header">
    <h1>Tienda de extensiones</h1>
    <form method="POST" action="/admin/market/refresh">
        <input type="hidden" name="_token" value="{$csrf}">
        <button type="submit" class="btn btn-secondary btn-sm">
            <i class="icon-refresh-cw" aria-hidden="true"></i> Actualizar catálogo
        </button>
    </form>
</div>

<p class="text-secondary text-sm mb-3">
    Catálogo: <code>{$catalog_url}</code>
    {if $fetched_at|default:0 > 0}
        · Actualizado {$fetched_at|date_format:'%Y-%m-%d %H:%M'}
        {if $from_cache|default:false}(desde caché){/if}
    {/if}
</p>

{if $error|default:''}
    <div class="alert alert-error mb-3" role="alert">
        <i class="icon-alert-circle alert-icon" aria-hidden="true"></i>
        <div class="alert-content"><p class="alert-message">{$error}</p></div>
    </div>
{/if}
{if $catalog_error|default:''}
    <div class="alert alert-warning mb-3" role="status">
        <i class="icon-alert-triangle alert-icon" aria-hidden="true"></i>
        <div class="alert-content"><p class="alert-message">{$catalog_error}</p></div>
    </div>
{/if}
{if $installed|default:''}
    <div class="alert alert-success mb-3" role="status">
        <i class="icon-check-circle alert-icon" aria-hidden="true"></i>
        <div class="alert-content">
            <p class="alert-message">
                {if $activated|default:false}
                    El tema <strong>{$installed}</strong> está activo.
                {elseif $updated|default:false}
                    <strong>{$installed}</strong> se actualizó correctamente.
                {else}
                    <strong>{$installed}</strong> se instaló correctamente.
                {/if}
            </p>
        </div>
    </div>
{/if}
{if $refreshed|default:false}
    <div class="alert alert-success mb-3" role="status">
        <i class="icon-check-circle alert-icon" aria-hidden="true"></i>
        <div class="alert-content"><p class="alert-message">Catálogo actualizado.</p></div>
    </div>
{/if}

{if ($items|default:[])|count == 0}
    <div class="card">
        <div class="card-body">
            <p class="text-secondary">No hay extensiones disponibles en el catálogo.</p>
        </div>
    </div>
{else}
    <div class="admin-grid">
        {foreach $items as $item}
            <div class="card">
                <div class="card-body">
                    <div class="d-flex d-flex-between d-flex-align-center mb-2">
                        <h3 class="card-title mb-0">{$item.name}</h3>
                        <span class="badge badge-secondary">{$item.type}</span>
                    </div>
                    <p class="text-sm text-secondary mb-2">{$item.summary}</p>
                    <p class="text-xs text-secondary mb-2">
                        v{$item.version}
                        {if $item.requires.bigbang|default:''} · BigBang {$item.requires.bigbang}{/if}
                        {if $item.requires.php|default:''} · PHP {$item.requires.php}{/if}
                    </p>
                    {if $item.changelog|default:''}
                        <p class="text-xs text-secondary mb-2">{$item.changelog}</p>
                    {/if}
                    {if $item.installed|default:false}
                        <p class="text-sm mb-2">
                            <i class="icon-check-circle" aria-hidden="true"></i>
                            Instalada {if $item.installed_version|default:''}(v{$item.installed_version}){/if}
                            {if $item.update_available|default:false}
                                · <strong class="text-warning">Hay una versión nueva</strong>
                            {/if}
                        </p>
                    {/if}
                </div>
                <div class="card-footer">
                    {if $item.update_available|default:false}
                        <form method="POST" action="/admin/market/install">
                            <input type="hidden" name="_token" value="{$csrf}">
                            <input type="hidden" name="slug" value="{$item.slug}">
                            <button type="submit" class="btn btn-primary btn-sm" data-confirm="Actualizar {$item.name}?">
                                <i class="icon-download" aria-hidden="true"></i> Actualizar
                            </button>
                        </form>
                    {elseif !$item.installed|default:false}
                        <form method="POST" action="/admin/market/install">
                            <input type="hidden" name="_token" value="{$csrf}">
                            <input type="hidden" name="slug" value="{$item.slug}">
                            <button type="submit" class="btn btn-primary btn-sm" data-confirm="Instalar {$item.name}?">
                                <i class="icon-download" aria-hidden="true"></i> Instalar
                            </button>
                        </form>
                    {else}
                        {if $item.type|default:'' == 'theme'}
                            <a href="/admin/temas" class="btn btn-secondary btn-sm">Ver tema</a>
                        {elseif $item.type|default:'' == 'mod'}
                            <a href="/admin/mods" class="btn btn-secondary btn-sm">Ver instalada</a>
                        {elseif $item.type|default:'' == 'page'}
                            <a href="/admin/pages" class="btn btn-secondary btn-sm">Ver instalada</a>
                        {else}
                            <a href="/admin/plugins" class="btn btn-secondary btn-sm">Ver instalada</a>
                        {/if}
                    {/if}
                </div>
            </div>
        {/foreach}
    </div>
{/if}
{/block}
