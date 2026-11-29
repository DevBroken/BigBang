{extends file="base-layout-dashboard.tpl"}

{block name=content}
    <div class="admin-header">
        <a href="/admin/temas" class="btn btn-ghost">
            <i class="icon-arrow-left"></i> Volver a Temas
        </a>
        <h1>Detalles del Tema: {$theme.name|default:$folder}</h1>
    </div>

    <div class="admin-card">
        <div class="admin-card-body">
            <div class="grid grid-2 gap-4">
                <div>
                    <label class="form-label">Nombre</label>
                    <div><strong>{$theme.name|default:$folder}</strong></div>
                </div>
                <div>
                    <label class="form-label">Folder</label>
                    <div><code>{$folder}</code></div>
                </div>
                <div>
                    <label class="form-label">Autor</label>
                    <div>{$theme.author|default:'-'}</div>
                </div>
                <div>
                    <label class="form-label">Versión</label>
                    <div>{$theme.version|default:'-'}</div>
                </div>
                <div class="col-span-full">
                    <label class="form-label">Descripción</label>
                    <p>{$theme.description|default:'-'}</p>
                </div>
                {if $theme.child}
                <div class="col-span-full">
                    <label class="form-label">Tema hijo de</label>
                    <div>
                        <code>{$theme.child}</code>
                    </div>
                </div>
                {/if}
            </div>

            {if $theme.colors}
            <div class="admin-card mt-4">
                <div class="admin-card-header">
                    <h3>Colores</h3>
                </div>
                <div class="admin-card-body">
                    <div class="grid grid-2 gap-3">
                        {foreach $theme.colors as $key => $value}
                        <div class="flex items-center gap-3" style="padding:12px;border-radius:6px">
                            <span style="width:40px;height:40px;background:{$value};border-radius:8px;border:1px solid #ccc3"></span>
                            <div>
                                <code class="text-sm text-secondary">{$key}</code>
                                <div class="text-sm" style="font-family:monospace">{$value}</div>
                            </div>
                        </div>
                        {/foreach}
                    </div>
                </div>
            </div>
            {/if}

            <div class="admin-card mt-4">
                <div class="admin-card-header">
                    <h3>CSS cargado</h3>
                </div>
                <div class="admin-card-body">
                    <p class="text-sm text-secondary mb-2">
                        Archivo resuelto: <code>{$css_file|default:'-'}</code>
                    </p>
                    <p class="text-sm text-secondary mb-3">
                        URL pública: <code>{$css_url|default:'-'}</code>
                    </p>
                    <details>
                        <summary class="text-sm" style="cursor:pointer">Ver contenido de theme.css</summary>
                        <pre class="mt-2"><code>{$css_preview|default:''|escape:'html'}</code></pre>
                    </details>
                </div>
            </div>

            {if $theme.css_variables}
            <div class="admin-card mt-4">
                <div class="admin-card-header">
                    <h3>CSS Variables</h3>
                </div>
                <div class="admin-card-body">
                    <div class="grid gap-2">
                        {foreach $theme.css_variables as $key => $value}
                        <div class="flex justify-between items-center" style="padding:10px 12px;border-radius:6px">
                            <code class="text-sm">{$key}</code>
                            <code class="text-xs text-secondary" style="font-family:monospace">{$value}</code>
                        </div>
                        {/foreach}
                    </div>
                </div>
            </div>
            {/if}
        </div>
    </div>
{/block}
