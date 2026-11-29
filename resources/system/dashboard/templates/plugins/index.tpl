{extends file="base-layout-dashboard.tpl"}

{block name=content}
<div class="admin-header">
    <h1>Plugins</h1>
    {include file="buttons.tpl" type="primary" href="/admin/extensions/create?type=plugin" text="Crear Plugin" icon="plus"}
</div>

{if $created|default:''}
    <div class="alert alert-success" role="status">
        <i class="icon-check-circle alert-icon" aria-hidden="true"></i>
        <div class="alert-content">
            <p class="alert-message">Plugin <strong>{$created}</strong> creado correctamente.</p>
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

{if isset($errors) && count($errors) > 0}
    <div class="alert alert-error" role="alert">
        <i class="icon-alert-circle alert-icon" aria-hidden="true"></i>
        <div class="alert-content">
            {foreach $errors as $error}
                <p class="alert-message">{$error}</p>
            {/foreach}
        </div>
    </div>
{/if}

{if isset($scan) && $scan.summary.total_findings > 0}
    <div class="admin-section">
        <div class="admin-card">
            <div class="admin-card-header">
                <h3 class="card-title">Análisis de seguridad del paquete</h3>
            </div>
            <div class="admin-card-body">
                <p class="text-secondary text-sm">
                    Archivos: {$scan.summary.total_files} · Ejecutables: {$scan.summary.executable_files} · Hallazgos: {$scan.summary.total_findings}
                </p>

                {if $scan.external_hosts}
                    <p class="text-xs text-secondary">
                        Dominios externos contactados: <code>{$scan.external_hosts|implode:', '}</code>
                    </p>
                {/if}

                <div class="table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Severidad</th>
                                <th>Hallazgo</th>
                                <th>Archivo</th>
                                <th>Líneas</th>
                            </tr>
                        </thead>
                        <tbody>
                            {foreach $scan.findings as $f}
                            <tr>
                                <td>
                                    {if $f.severity === 'critical'}
                                        <span class="badge badge-danger">{$f.severity|upper}</span>
                                    {elseif $f.severity === 'high'}
                                        <span class="badge badge-warning">{$f.severity|upper}</span>
                                    {elseif $f.severity === 'medium'}
                                        <span class="badge badge-warning">{$f.severity|upper}</span>
                                    {else}
                                        <span class="badge badge-secondary">{$f.severity|upper}</span>
                                    {/if}
                                </td>
                                <td>
                                    <strong>{$f.title}</strong>
                                    <br><span class="text-xs text-secondary">{$f.detail}</span>
                                </td>
                                <td><code class="text-xs">{$f.file}</code></td>
                                <td class="text-xs">{if $f.lines_list}{$f.lines_list}{else}-{/if}</td>
                            </tr>
                            {/foreach}
                        </tbody>
                    </table>
                </div>

                {if isset($blocked)}
                    <div class="alert alert-error mt-3" role="alert">
                        <i class="icon-alert-circle alert-icon" aria-hidden="true"></i>
                        <div class="alert-content">
                            <p class="alert-message">La instalación fue bloqueada.</p>
                        </div>
                    </div>
                {/if}
            </div>
        </div>
    </div>
{/if}

<div class="admin-section">
    <div class="admin-card">
        <div class="admin-card-header">
            <h3 class="card-title">Instalar plugin desde ZIP</h3>
        </div>
        <div class="admin-card-body">
            <form method="POST" action="/admin/plugins/install" enctype="multipart/form-data">
                <input type="hidden" name="_token" value="{$csrf}">
                {include file="forms.tpl" type="file" label="Archivo ZIP" name="zip_file" accept=".zip" required=true help="El ZIP debe contener un plugin.json y el código del plugin."}
                <p class="text-xs text-secondary">
                    El paquete se analiza automáticamente antes de instalarse. Si se detectan operaciones
                    destructivas (DROP, TRUNCATE, DELETE masivo), escalada de privilegios o robo de
                    información, la instalación se bloquea.
                </p>
                <div style="margin-top: var(--spacing-md);">
                    {include file="buttons.tpl" type="primary" text="Subir e instalar" icon="upload" button_type="submit"}
                </div>
            </form>

            {if $install_diagnostics}
                <details class="mt-3">
                    <summary class="text-xs text-secondary" style="cursor:pointer">Diagnóstico del servidor (si la instalación falla)</summary>
                    <ul class="text-xs text-secondary mt-2" style="list-style:none;padding:0">
                        <li>Extensión <code>zip</code> de PHP: {if $install_diagnostics.zip_extension}<span class="badge badge-success">Disponible</span>{else}<span class="badge badge-error">NO disponible</span>{/if}</li>
                        <li>Carpeta destino: <code>{$install_diagnostics.destination}</code></li>
                        <li>Carpeta existe: {if $install_diagnostics.destination_exists}<span class="badge badge-success">Sí</span>{else}<span class="badge badge-error">No</span>{/if}</li>
                        <li>Carpeta escribible por PHP: {if $install_diagnostics.destination_writable}<span class="badge badge-success">Sí</span>{else}<span class="badge badge-error">No</span>{/if}</li>
                        <li>Tamaño máximo de subida: <code>{$install_diagnostics.upload_max_filesize}</code> (post_max_size: <code>{$install_diagnostics.post_max_size}</code>)</li>
                        {if $install_diagnostics.open_basedir}<li>open_basedir: <code>{$install_diagnostics.open_basedir}</code></li>{/if}
                    </ul>
                </details>
            {/if}
        </div>
    </div>
</div>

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
            {if $plugins}
                {foreach $plugins as $p}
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
                        <form method="POST" action="/admin/extensions/package/plugin/{$p->slug}" style="display:inline">
                            <input type="hidden" name="_token" value="{$csrf}">
                            <button type="submit" class="btn btn-sm btn-ghost" title="Crear / actualizar ZIP">
                                <i class="icon-download"></i>
                            </button>
                        </form>
                        {/if}
                        {if $p->status !== 'active'}
                        <form method="POST" action="/admin/plugins/activate/{$p->slug}" style="display:inline">
                            <input type="hidden" name="_token" value="{$csrf}">
                            <button type="submit" class="btn btn-sm btn-ghost" title="Activar">
                                <i class="icon-power"></i>
                            </button>
                        </form>
                        {/if}
                        {if $p->status === 'active'}
                        <form method="POST" action="/admin/plugins/deactivate/{$p->slug}" style="display:inline">
                            <input type="hidden" name="_token" value="{$csrf}">
                            <button type="submit" class="btn btn-sm btn-ghost" title="Desactivar">
                                <i class="icon-pause"></i>
                            </button>
                        </form>
                        {/if}
                        <form method="POST" action="/admin/plugins/uninstall/{$p->slug}" style="display:inline" data-confirm="¿Desinstalar este plugin? Las tablas y sus datos se conservarán.">
                            <input type="hidden" name="_token" value="{$csrf}">
                            <button type="submit" class="btn btn-sm btn-danger" title="Desinstalar (conservar datos)">
                                <i class="icon-trash-2"></i>
                            </button>
                        </form>
                        <form method="POST" action="/admin/plugins/uninstall/{$p->slug}" style="display:inline" data-confirm="ATENCIÓN: se borrarán las tablas de este plugin y TODOS sus datos. Esta acción no se puede deshacer. ¿Continuar?" data-confirm-danger="1">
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
                <tr><td colspan="6" class="admin-table-empty">No hay plugins instalados.</td></tr>
            {/if}
        </tbody>
    </table>
</div>
{/block}
