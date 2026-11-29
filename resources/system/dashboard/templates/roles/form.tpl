{extends file="base-layout-dashboard.tpl"}

{block name=content}
    <div class="admin-header">
        <h1>{if $role}Editar: {$role.name}{else}Nuevo Rol{/if}</h1>
        <a href="/admin/roles" class="btn btn-ghost">
            <i class="icon-arrow-left"></i> Volver
        </a>
    </div>

    <div class="admin-card" style="max-width:600px">
        <div class="admin-card-body">
            <form method="POST" action="{if $role}/admin/roles/{$role.id}{else}/admin/roles{/if}">
                <input type="hidden" name="_token" value="{$csrf}">

                <div class="form-group">
                    <label class="form-label">Nombre</label>
                    <input type="text" name="name" value="{$role.name|default:''}" class="form-control" required placeholder="Ej: Moderador">
                </div>

                <div class="form-group">
                    <label class="form-label">Color</label>
                    <input type="color" name="color" value="{$role.color|default:'#6366f1'}" class="form-color">
                </div>

                <div class="form-group">
                    <label class="form-label">Icono (Lucide)</label>
                    <select name="icon" class="form-select">
                        {foreach ['icon-user','icon-shield','icon-crown','icon-crown-star','icon-star','icon-heart','icon-zap','icon-award','icon-gem','icon-flame'] as $ic}
                        <option value="{$ic}" {if ($role.icon|default:'icon-user') == $ic}selected{/if}>{$ic}</option>
                        {/foreach}
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Nivel de acceso (0-100)</label>
                    <input type="number" name="level" value="{$role.level|default:0}" class="form-control" min="0" max="100">
                    <small class="text-secondary">Mayor nivel = más permisos. Admin=3, Mod=2, VIP=1, User=0</small>
                </div>

                <div class="form-group">
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="is_default" value="1" {if $role.is_default|default:false}checked{/if}>
                        Rol por defecto (nuevos usuarios)
                    </label>
                </div>

                {if $role}
                <div class="form-group">
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="is_active" value="1" {if $role.is_active|default:true}checked{/if}>
                        Activo
                    </label>
                </div>
                {/if}

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="icon-check"></i> {$role ? 'Actualizar' : 'Crear'}
                    </button>
                    <a href="/admin/roles" class="btn btn-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
{/block}
