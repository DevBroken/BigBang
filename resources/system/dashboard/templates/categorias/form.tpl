{extends file="base-layout-dashboard.tpl"}

{block name=content}
    <div class="admin-header">
        <h1>{if $category}Editar: {$category.name}{else}Nueva Categoría{/if}</h1>
        <a href="/admin/categories" class="btn btn-ghost">
            <i class="icon-arrow-left"></i> Volver
        </a>
    </div>

    <div class="admin-card" style="max-width:700px">
        <div class="admin-card-body">
            <form method="POST" action="{if $category}/admin/categories/{$category.id}{else}/admin/categories{/if}">
                <input type="hidden" name="_token" value="{$csrf}">

                <div class="form-group">
                    <label class="form-label">Nombre</label>
                    <input type="text" name="name" value="{$category.name|default:''}" class="form-control" required placeholder="Ej: Tecnología">
                </div>

                <div class="form-group">
                    <label class="form-label">Descripción</label>
                    <textarea name="description" class="form-textarea" rows="3" placeholder="Descripción (opcional)">{$category.description|default:''}</textarea>
                </div>

                <div class="grid grid-2 gap-4">
                    <div class="form-group">
                        <label class="form-label">Color</label>
                        <input type="color" name="color" value="{$category.color|default:'#6366f1'}" class="form-color">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Orden</label>
                        <input type="number" name="sort_order" value="{$category.sort_order|default:0}" class="form-control" min="0">
                    </div>
                </div>

                {if $category}
                <div class="form-group mt-3">
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="is_active" value="1" {if $category.is_active|default:1}checked{/if}>
                        Activa
                    </label>
                </div>
                {/if}

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="icon-check"></i> {$category ? 'Actualizar' : 'Crear'}
                    </button>
                    <a href="/admin/categories" class="btn btn-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
{/block}