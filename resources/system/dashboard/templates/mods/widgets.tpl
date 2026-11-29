{extends file="base-layout-dashboard.tpl"}

{block name=content}
<div class="admin-header">
    <h1>Widgets</h1>
    {include file="buttons.tpl" type="secondary" href="/admin/mods" text="Volver a Mods" icon="arrow-left"}
</div>

{foreach $widget_zones as $zone}
<div class="admin-section">
    <div class="admin-card">
        <div class="admin-card-header">
            <h3 class="card-title">Widgets: {$zone.label}</h3>
        </div>
        <div class="admin-card-body">
            <p class="text-secondary text-sm">
                Activa los widgets que quieres mostrar en esta zona y ordénalos con las flechas.
                Los widgets globales (hook <code>home.sidebar</code>) están disponibles en todas las zonas.
                Zona: <code class="text-xs">{$zone.zone}</code>
            </p>

            {$totalWidgets = $zone.widgets|@count}

            {if $totalWidgets > 0}
                <div class="table-wrap mt-3">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Activo</th>
                                <th>#</th>
                                <th>Widget</th>
                                <th>Origen</th>
                                <th>Ámbito</th>
                                <th>Posición</th>
                                <th class="admin-actions-head">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            {foreach $zone.widgets as $widget}
                            <tr>
                                <td>
                                    {if $widget.enabled}
                                        <span class="badge badge-success">Sí</span>
                                    {else}
                                        <span class="badge badge-secondary">No</span>
                                    {/if}
                                </td>
                                <td>{$widget.position_number|default:'-'}</td>
                                <td>
                                    <strong>{$widget.label}</strong>
                                    <br><code class="text-xs text-secondary">{$widget.key}</code>
                                </td>
                                <td>
                                    {if $widget.type === 'theme'}
                                        <span class="badge badge-secondary">Tema</span>
                                    {else}
                                        <span class="badge badge-info">Mod</span>
                                    {/if}
                                </td>
                                <td>
                                    {if $widget.scope === 'global'}
                                        <span class="badge badge-info">Global</span>
                                    {else}
                                        <span class="badge badge-warning">Zona</span>
                                    {/if}
                                </td>
                                <td><code class="text-xs">{$widget.position}</code></td>
                                <td class="admin-actions">
                                    <form method="POST" action="/admin/mods/widgets/toggle" style="display:inline">
                                        <input type="hidden" name="_token" value="{$csrf}">
                                        <input type="hidden" name="zone" value="{$zone.zone}">
                                        <input type="hidden" name="key" value="{$widget.key}">
                                        <button type="submit" class="btn btn-sm btn-ghost" title="{if $widget.enabled}Desactivar{else}Agregar a esta zona{/if}">
                                            <i class="{if $widget.enabled}icon-x{else}icon-plus{/if}"></i>
                                            {if $widget.enabled}Quitar{else}Agregar{/if}
                                        </button>
                                    </form>

                                    {if $widget.enabled}
                                        {if $widget.position_number > 1}
                                        <form method="POST" action="/admin/mods/widgets/move" style="display:inline">
                                            <input type="hidden" name="_token" value="{$csrf}">
                                            <input type="hidden" name="zone" value="{$zone.zone}">
                                            <input type="hidden" name="key" value="{$widget.key}">
                                            <input type="hidden" name="direction" value="up">
                                            <button type="submit" class="btn btn-sm btn-ghost" title="Subir">
                                                <i class="icon-arrow-up"></i>
                                            </button>
                                        </form>
                                        {/if}
                                        {if $widget.position_number < $totalWidgets}
                                        <form method="POST" action="/admin/mods/widgets/move" style="display:inline">
                                            <input type="hidden" name="_token" value="{$csrf}">
                                            <input type="hidden" name="zone" value="{$zone.zone}">
                                            <input type="hidden" name="key" value="{$widget.key}">
                                            <input type="hidden" name="direction" value="down">
                                            <button type="submit" class="btn btn-sm btn-ghost" title="Bajar">
                                                <i class="icon-arrow-down"></i>
                                            </button>
                                        </form>
                                        {/if}
                                    {/if}
                                </td>
                            </tr>
                            {/foreach}
                        </tbody>
                    </table>
                </div>
            {else}
                <div class="alert alert-sm alert-warning justify-center mt-3">
                    No hay widgets disponibles en esta zona. Instala un mod que registre el hook <code>{$zone.zone}</code>.
                </div>
            {/if}
        </div>
    </div>
</div>
{/foreach}
{/block}
