{extends file="base-layout-dashboard.tpl"}

{block name=content}
<div class="admin-header d-flex d-flex-between d-flex-align-center flex-wrap gap-2">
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
    <div class="market">
        {foreach $items as $item}
            <div class="market-item">
                <div class="market-image{if !$item.screenshot|default:''} market-image--fallback{/if}">
                    {if $item.screenshot|default:''}
                        <img src="{$item.screenshot|escape:'url'}" alt="{$item.name|escape:'html'}" loading="lazy">
                    {else}
                        <picture>
                            <source srcset="/assets/images/brand/Logo-200.webp" type="image/webp">
                            <img src="/assets/images/brand/Logo-200.png" alt="{$item.name|escape:'html'}" loading="lazy">
                        </picture>
                    {/if}
                    <span class="badge badge-secondary">{$item.type}</span>
                </div>
                <div class="market-body">
                    <div class="market-meta">
                        <span class="market-version">v{$item.version}</span>
                        {if $item.requires.bigbang|default:''}
                            <span class="market-requires">BigBang {$item.requires.bigbang}+</span>
                        {/if}
                        {if $item.requires.php|default:''}
                            <span class="market-requires">PHP {$item.requires.php}+</span>
                        {/if}
                    </div>
                    <h3 class="market-title">{$item.name}</h3>
                    {if $item.summary|default:''}
                        <p class="market-summary">{$item.summary}</p>
                    {/if}
                    {if $item.installed|default:false}
                        <p class="market-installed">
                            <i class="icon-check-circle" aria-hidden="true"></i>
                            Instalada {if $item.installed_version|default:''}(v{$item.installed_version}){/if}
                            {if $item.update_available|default:false}
                                · <strong class="text-warning">Hay una versión nueva</strong>
                            {/if}
                        </p>
                    {/if}
                    <div class="market-actions">
                    <button type="button" class="btn btn-ghost btn-sm market-info-btn"
                            data-slug="{$item.slug}"
                            data-name="{$item.name|escape:'html'}"
                            data-version="{$item.version}"
                            data-requires-bigbang="{$item.requires.bigbang|default:''}"
                            data-summary="{$item.summary|escape:'html'}"
                            data-changelog="{$item.changelog|escape:'html'}"
                            data-requires-php="{$item.requires.php|default:''}"
                            data-type="{$item.type}"
                            aria-label="Ver detalles de {$item.name|escape:'html'}">
                        <i class="icon-info" aria-hidden="true"></i>
                    </button>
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
                            <a href="/admin/temas" class="btn btn-secondary btn-sm">Ver instalada</a>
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
            </div>
        {/foreach}
    </div>
{/if}
{/block}