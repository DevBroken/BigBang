{extends file="base-layout-dashboard.tpl"}

{block name=content}
    <div class="admin-header">
        <h1>Editar: {$member->username}</h1>
        <a href="/admin/users" class="btn btn-ghost">
            <i class="icon-arrow-left"></i> Volver
        </a>
    </div>

    {if $generatedPassword}
        <div class="alert alert-success mb-3">
            <p class="alert-message">Nueva contraseña generada: <strong>{$generatedPassword}</strong></p>
            <p class="alert-message text-sm">Envíala al usuario y pídele que la cambie.</p>
        </div>
    {/if}

    <div class="admin-card" style="max-width:700px">
        <div class="admin-card-body">
            <form method="POST" action="/admin/users/{$member->id}">
                <input type="hidden" name="_token" value="{$csrf}">

                <div class="form-group">
                    <label class="form-label">Usuario</label>
                    <input type="text" name="username" value="{$member->username}" class="form-control" required minlength="3">
                </div>

                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" value="{$member->email}" class="form-control" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Rol</label>
                    <select name="role" class="form-select">
                        <option value="user"{if $member->role == 'user'} selected{/if}>User</option>
                        <option value="vip"{if $member->role == 'vip'} selected{/if}>VIP</option>
                        <option value="mod"{if $member->role == 'mod'} selected{/if}>Mod</option>
                        <option value="admin"{if $member->role == 'admin'} selected{/if}>Admin</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="is_active" value="1" {if $member->isActive}checked{/if}>
                        Activo
                    </label>
                </div>

                <div class="form-group">
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="is_banned" value="1" {if $member->isBanned}checked{/if}>
                        Baneado
                    </label>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="icon-check"></i> Actualizar
                    </button>
                    <a href="/admin/users" class="btn btn-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>

    <div class="admin-card mt-4" style="max-width:700px">
        <div class="admin-card-header">
            <h3>Restablecer contraseña</h3>
        </div>
        <div class="admin-card-body">
            <p class="text-secondary text-sm mb-3">Genera una contraseña aleatoria y muéstrala para enviarla al usuario.</p>
            <form method="POST" action="/admin/users/{$member->id}/reset-password">
                <input type="hidden" name="_token" value="{$csrf}">
                <button type="submit" class="btn btn-warning">
                    <i class="icon-key"></i> Generar nueva contraseña
                </button>
            </form>
        </div>
    </div>
{/block}