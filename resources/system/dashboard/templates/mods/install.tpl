{extends file="base-layout-dashboard.tpl"}

{block name=content}
<div class="admin-header">
    <h1>Instalar Mod</h1>
    {include file="buttons.tpl" type="secondary" href="/admin/mods" text="Volver" icon="arrow-left"}
</div>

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
                            <p class="alert-message">La instalación fue bloqueada. Revisa el código del paquete antes de instalarlo.</p>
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
            <h3 class="card-title">Desde archivo ZIP</h3>
        </div>
        <div class="admin-card-body">
            <form method="POST" action="/admin/mods/install" enctype="multipart/form-data">
                <input type="hidden" name="_token" value="{$csrf}">
                {include file="forms.tpl" type="file" label="Archivo ZIP" name="zip_file" accept=".zip" required=true help="El ZIP debe contener un mod.json y el código del mod."}
                <p class="text-xs text-secondary">
                    El paquete se analiza automáticamente antes de instalarse. Si se detectan operaciones
                    destructivas (DROP, TRUNCATE) o escalada de privilegios, la instalación se bloquea.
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
                    <p class="text-xs text-secondary">
                        Si la carpeta no es escribible, en el panel del hosting hay que marcarla como
                        escribible (InfinityFree: <em>Directorios</em> → permisos <code>777</code>),
                        o subir la carpeta del mod por FTP a <code>extends/mods/</code>.
                    </p>
                </details>
            {/if}
        </div>
    </div>
</div>
{/block}
