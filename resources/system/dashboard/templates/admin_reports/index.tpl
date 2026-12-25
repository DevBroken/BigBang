{extends file="base-layout-dashboard.tpl"}

{block name=content}
<div class="admin-header">
    <h1>Denuncias</h1>
    <p class="text-secondary">{$pendingCount} pendiente{if $pendingCount != 1}s{/if}</p>
</div>

<div class="admin-toolbar admin-report-toolbar">
    <form method="GET" action="/admin/reports" class="admin-report-filters" aria-label="Filtrar denuncias por estado">
        {foreach from=[
            ['pending', 'Pendientes'],
            ['reviewed', 'Revisadas'],
            ['actioned', 'Resueltas'],
            ['dismissed', 'Descartadas'],
            ['all', 'Todas']
        ] item=option}
            <label class="admin-report-filter{if $status == $option[0]} active{/if}">
                <input type="radio" name="status" value="{$option[0]}"{if $status == $option[0]} checked{/if}>
                <span>{$option[1]}</span>
            </label>
        {/foreach}
        <noscript><button type="submit" class="btn btn-primary btn-sm">Filtrar</button></noscript>
    </form>
</div>

<script>
document.querySelectorAll('.admin-report-filters input[type="radio"]').forEach(function (radio) {
    radio.addEventListener('change', function () {
        this.form.submit();
    });
});
</script>

<div class="admin-table-wrap">
    <table class="admin-table">
        <thead>
            <tr>
                <th>Contenido</th>
                <th>Motivo</th>
                <th>Detalle</th>
                <th>Denunciante</th>
                <th>Fecha</th>
                <th>Estado</th>
            </tr>
        </thead>
        <tbody>
            {if $reports}
                {foreach $reports as $r}
                <tr>
                    <td>
                        <span class="text-secondary">{$r.typeName}:</span>
                        {if $r.targetUrl}
                            <a href="{$r.targetUrl}" target="_blank" rel="noopener">{$r.targetLabel|escape:'html'}</a>
                        {else}
                            {$r.targetLabel|escape:'html'}
                        {/if}
                    </td>
                    <td>{$r.reasonName|escape:'html'}</td>
                    <td>{$r.description|default:'—'|escape:'html'}</td>
                    <td>{$r.reporterName|escape:'html'}</td>
                    <td>{$r.createdAt|humandate}</td>
                    <td>
                        <form method="POST" action="/admin/reports/{$r.id}/estado" class="admin-inline-form">
                            <input type="hidden" name="_token" value="{$csrf}">
                            <select name="status" class="form-select form-select-sm" aria-label="Estado de la denuncia">
                                <option value="pending"{if $r.status == 'pending'} selected{/if}>Pendiente</option>
                                <option value="reviewed"{if $r.status == 'reviewed'} selected{/if}>Revisada</option>
                                <option value="actioned"{if $r.status == 'actioned'} selected{/if}>Resuelta</option>
                                <option value="dismissed"{if $r.status == 'dismissed'} selected{/if}>Descartada</option>
                            </select>
                            <button type="submit" class="btn btn-sm btn-ghost" title="Guardar estado">
                                <i class="icon-check" aria-hidden="true"></i>
                                <span class="sr-only">Guardar estado</span>
                            </button>
                        </form>
                    </td>
                </tr>
                {/foreach}
            {else}
                <tr><td colspan="6" class="text-center text-secondary">No hay denuncias en este estado.</td></tr>
            {/if}
        </tbody>
    </table>
</div>
{/block}
