{extends file="base-layout-dashboard.tpl"}

{block name=content}
<div class="admin-header">
    <h1>Instalar Página</h1>
    {include file="buttons.tpl" type="secondary" href="/admin/pages" text="Volver" icon="arrow-left"}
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
                    Archivos analizados: {$scan.summary.total_files} · Archivos ejecutables: {$scan.summary.executable_files} · Hallazgos: {$scan.summary.total_findings}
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
            <form id="install-form" method="post" action="/admin/pages/install" enctype="multipart/form-data">
                <input type="hidden" name="_token" value="{$csrf}" />
                {include file="forms.tpl" type="file" label="Archivo ZIP" name="zip_file" accept=".zip" required=true help="El ZIP debe contener un archivo page.json y la estructura de la página."}
                <p class="text-xs text-secondary">
                    El paquete se analiza automáticamente antes de instalarse. Si se detectan operaciones destructivas
                    (DROP, TRUNCATE) o escalada de privilegios, la instalación se bloquea.
                </p>
                <div style="margin-top: var(--spacing-md);">
                    {include file="buttons.tpl" type="primary" text="Subir e instalar" icon="upload" button_type="submit"}
                </div>
            </form>
        </div>
    </div>
</div>

<div class="admin-section">
    <div class="admin-card">
        <div class="admin-card-header">
            <h3 class="card-title">Desde repositorio local</h3>
        </div>
        <div class="admin-card-body">
            <form method="post" action="/admin/pages/install">
                <input type="hidden" name="_token" value="{$csrf}" />
                {include file="forms.tpl" type="text" label="Slug" name="slug" placeholder="ejemplo" required=true help="Nombre de la carpeta en extends/pages/."}
                <div style="margin-top: var(--spacing-md);">
                    {include file="buttons.tpl" type="secondary" text="Instalar por slug" icon="folder" button_type="submit"}
                </div>
            </form>
        </div>
    </div>
</div>
{/block}
