{extends file="base-layout-dashboard.tpl"}

{block name=content}
<div class="admin-header">
    <h1>Temas</h1>
    {include file="buttons.tpl" type="primary" href="/admin/temas/new" icon="plus" text="Subir Nuevo Tema"}
</div>

<div class="admin-table-wrap">
    <table class="admin-table">
        <thead>
            <tr>
                <th>Nombre</th>
                <th>Autor</th>
                <th>Versión</th>
                <th>Estado</th>
                <th class="admin-actions-head">Acciones</th>
            </tr>
        </thead>
        <tbody>
            {if $themes}
                {foreach $themes as $t}
                <tr>
                    <td>
                        <div class="flex items-center gap-3">
                            <span class="text-2xl" style="color:{$t.colors.primary|default:'#6366f1'}">
                                <i class="{$t.icon|default:'icon-palette'}"></i>
                            </span>
                            <div>
                                <strong>{$t.name}</strong>
                                <br><code class="text-xs text-secondary">{$t.folder}</code>
                            </div>
                        </div>
                    </td>
                    <td>{$t.author|default:'-'}</td>
                    <td>{$t.version|default:'-'}</td>
                    <td>
                        {if $t.is_active}
                            <span class="badge badge-success">Activo</span>
                        {else}
                            <span class="badge badge-secondary">Inactivo</span>
                        {/if}
                    </td>
                    <td><div class="admin-actions">
                        <a href="/admin/temas/{$t.folder}/detalle" class="btn btn-sm btn-ghost" title="Ver detalles">
                            <i class="icon-eye"></i>
                        </a>
                        {if !$t.is_active}
                        <button onclick="activateTheme('{$t.folder}')" class="btn btn-sm btn-ghost" title="Usar">
                            <i class="icon-power"></i>
                        </button>
                        {/if}
                        {if !$t.is_active}
                        <button onclick="deleteTheme('{$t.folder}')" class="btn btn-sm btn-ghost btn-danger" title="Eliminar">
                            <i class="icon-trash-2"></i>
                        </button>
                        {/if}
                    </div></td>
                </tr>
                {/foreach}
            {else}
                <tr><td colspan="5" class="text-center text-secondary">No se encontraron temas.</td></tr>
            {/if}
        </tbody>
    </table>
</div>

<script>
async function activateTheme(theme) {
    if (!await window.BBModal.confirm('¿Activar este tema?', 'Activar tema')) {
        return;
    }

    const form = document.createElement('form');
    form.method = 'POST';
    form.action = '/admin/temas/activate';
    form.style.display = 'none';

    const tokenInput = document.createElement('input');
    tokenInput.type = 'hidden';
    tokenInput.name = '_token';
    tokenInput.value = '{$csrf}';
    form.appendChild(tokenInput);

    const themeInput = document.createElement('input');
    themeInput.type = 'hidden';
    themeInput.name = 'theme';
    themeInput.value = theme;
    form.appendChild(themeInput);

    document.body.appendChild(form);
    form.submit();
}

async function deleteTheme(theme) {
    if (!await window.BBModal.confirm('¿Eliminar este tema?', 'Eliminar tema')) {
        return;
    }

    if (!await window.BBModal.confirm('¡Advertencia! Esta acción borrará todos los archivos del tema. ¿Estás seguro?', 'Confirmar eliminación', { danger: true, confirmText: 'Borrar' })) {
        return;
    }

    if (theme === '{$active_theme}') {
        window.BBModal.alert('No puedes eliminar el tema activo', 'Acción no permitida');
        return;
    }

    const form = document.createElement('form');
    form.method = 'POST';
    form.action = '/admin/temas/delete';
    form.style.display = 'none';

    const tokenInput = document.createElement('input');
    tokenInput.type = 'hidden';
    tokenInput.name = '_token';
    tokenInput.value = '{$csrf}';
    form.appendChild(tokenInput);

    const themeInput = document.createElement('input');
    themeInput.type = 'hidden';
    themeInput.name = 'theme';
    themeInput.value = theme;
    form.appendChild(themeInput);

    document.body.appendChild(form);
    form.submit();
}
</script>
{/block}