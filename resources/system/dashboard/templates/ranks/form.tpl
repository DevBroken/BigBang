{extends file="base-layout-dashboard.tpl"}

{block name=content}
    <div class="admin-header">
        <h1>{if $rank}Editar: {$rank.name}{else}Nuevo Rango{/if}</h1>
        <a href="/admin/ranks" class="btn btn-ghost">
            <i class="icon-arrow-left"></i> Volver
        </a>
    </div>

    <div class="admin-card" style="max-width:700px">
        <div class="admin-card-body">
            <form method="POST" action="{if $rank}/admin/ranks/{$rank.id}{else}/admin/ranks{/if}">
                <input type="hidden" name="_token" value="{$csrf}">

                <div class="form-group">
                    <label class="form-label">Nombre del Rango</label>
                    <input type="text" name="name" value="{$rank.name|default:''}" class="form-control" required placeholder="Ej: Veterano">
                </div>

                <div class="grid grid-2 gap-4">
                    <div class="form-group">
                        <label class="form-label">Puntos Mínimos</label>
                        <input type="number" name="min_points" value="{$rank.min_points|default:0}" class="form-control" min="0">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Días Mínimos</label>
                        <input type="number" name="min_days" value="{$rank.min_days|default:0}" class="form-control" min="0">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Posts Mínimos</label>
                        <input type="number" name="min_posts" value="{$rank.min_posts|default:0}" class="form-control" min="0">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Fotos Mínimas</label>
                        <input type="number" name="min_photos" value="{$rank.min_photos|default:0}" class="form-control" min="0">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Comentarios Mínimos</label>
                        <input type="number" name="min_comments" value="{$rank.min_comments|default:0}" class="form-control" min="0">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Orden</label>
                        <input type="number" name="sort_order" value="{$rank.sort_order|default:0}" class="form-control" min="0">
                    </div>
                </div>

                <div class="grid grid-2 gap-4 mt-3">
                    <div class="form-group">
                        <label class="form-label">Color del Badge</label>
                        <input type="color" name="badge_color" value="{$rank.badge_color|default:'#6366f1'}" class="form-color">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Icono del Badge (Lucide)</label>
                        <select name="badge_icon" class="form-select">
                            {foreach ['icon-award','icon-star','icon-heart','icon-zap','icon-gem','icon-flame','icon-crown','icon-shield','icon-trophy','icon-medal'] as $ic}
                            <option value="{$ic}" {if ($rank.badge_icon|default:'icon-award') == $ic}selected{/if}>{$ic}</option>
                            {/foreach}
                        </select>
                    </div>
                </div>

                {if $rank}
                <div class="form-group mt-3">
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="is_active" value="1" {if $rank.is_active|default:true}checked{/if}>
                        Activo
                    </label>
                </div>
                {/if}

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="icon-check"></i> {$rank ? 'Actualizar' : 'Crear'}
                    </button>
                    <a href="/admin/ranks" class="btn btn-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
{/block}
