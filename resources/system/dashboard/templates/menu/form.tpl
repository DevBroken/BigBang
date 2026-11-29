{extends file="base-layout-dashboard.tpl"}

{block name=content}
    <div class="admin-header">
        <h1>{if $item}Editar{else}Nuevo{/if} Elemento de Menú</h1>
        <a href="/admin/menu" class="btn btn-ghost">
            <i class="icon-arrow-left"></i> Volver
        </a>
    </div>

    <div class="admin-card" style="max-width: 640px;">
        <div class="admin-card-body">
            <form method="POST" action="{if $item}/admin/menu/edit/{$item.id}{else}/admin/menu{/if}">
                <input type="hidden" name="_token" value="{$csrf}">

                <div class="form-group">
                    <label class="form-label" for="label">Etiqueta *</label>
                    <input type="text" class="form-control" id="label" name="label" value="{$item.label|default:''}" required placeholder="Ej: Inicio">
                </div>

                <div class="form-group">
                    <label class="form-label" for="url">URL *</label>
                    <input type="text" class="form-control" id="url" name="url" value="{$item.url|default:''}" required placeholder="Ej: /posts">
                </div>

                <div class="grid grid-2 gap-4">
                    <div class="form-group">
                        <label class="form-label" for="icon">Icono</label>
                        <input type="text" class="form-control" id="icon" name="icon" value="{$item.icon|default:'link'}" placeholder="Ej: home, file-text, image">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="position">Posición</label>
                        <input type="number" class="form-control" id="position" name="position" value="{$item.position|default:0}" min="0">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="parent_id">Padre</label>
                    <select class="form-control" id="parent_id" name="parent_id">
                        {foreach $parent_options as $opt}
                            <option value="{$opt.value}" {if ($item.parent_id|default:'') == $opt.value}selected{/if}>{$opt.label}</option>
                        {/foreach}
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="visibility">Visibilidad</label>
                    <select class="form-control" id="visibility" name="visibility">
                        <option value="public" {if ($item.visibility|default:'public') == 'public'}selected{/if}>Público (todos)</option>
                        <option value="registered" {if ($item.visibility|default:'') == 'registered'}selected{/if}>Usuarios registrados</option>
                        <option value="rank" {if ($item.visibility|default:'') == 'rank'}selected{/if}>Por rango mínimo</option>
                        <option value="admin" {if ($item.visibility|default:'') == 'admin'}selected{/if}>Solo administradores</option>
                    </select>
                </div>

                <div class="form-group" id="rank_field" style="display: {if ($item.visibility|default:'') == 'rank'}block{else}none{/if}">
                    <label class="form-label" for="min_rank_id">Rango mínimo</label>
                    <select class="form-control" id="min_rank_id" name="min_rank_id">
                        {foreach $rank_options as $opt}
                            <option value="{$opt.value}" {if ($item.min_rank_id|default:'') == $opt.value}selected{/if}>{$opt.label}</option>
                        {/foreach}
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-check">
                        <input type="checkbox" class="form-check-input" id="is_active" name="is_active" value="1" {if ($item.is_active|default:1)}checked{/if}>
                        <span class="form-check-label">Activo (mostrar en el menú)</span>
                    </label>
                </div>

                <div class="form-actions">
                    <a href="/admin/menu" class="btn btn-ghost">Cancelar</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="icon-{if $item}save{else}plus{/if}"></i>
                        {if $item}Guardar Cambios{else}Crear Elemento{/if}
                    </button>
                </div>
            </form>
        </div>
    </div>
{/block}

{block name=script}
<script>
document.addEventListener('DOMContentLoaded', function() {
    const visibilitySelect = document.getElementById('visibility');
    const rankField = document.getElementById('rank_field');

    visibilitySelect.addEventListener('change', function() {
        rankField.style.display = this.value === 'rank' ? 'block' : 'none';
    });
});
</script>
{/block}
