{extends file="base-layout-dashboard.tpl"}

{block name=content}
<div class="admin-header">
    <h1>Usuario: {$profile.username}</h1>
    <a href="/admin/users" class="btn btn-ghost">Volver</a>
</div>

<div class="admin-grid">
    <div class="admin-card">
        <div class="admin-card-header">
            <h3>Perfil</h3>
        </div>
        <div class="admin-card-body">
            <div class="profile-info-row">
                <span class="text-secondary">Username:</span>
                <strong>{$profile.username}</strong>
            </div>
            <div class="profile-info-row">
                <span class="text-secondary">Email:</span>
                <span>{$profile.email}</span>
            </div>
            <div class="profile-info-row">
                <span class="text-secondary">Rol:</span>
                <select class="form-select form-select-sm role-select" data-user-id="{$profile.id}" data-csrf="{$csrf}">
                    <option value="user"{if $profile.role == 'user'} selected{/if}>User</option>
                    <option value="vip"{if $profile.role == 'vip'} selected{/if}>VIP</option>
                    <option value="mod"{if $profile.role == 'mod'} selected{/if}>Mod</option>
                    <option value="admin"{if $profile.role == 'admin'} selected{/if}>Admin</option>
                </select>
            </div>
            <div class="profile-info-row">
                <span class="text-secondary">Estado:</span>
                {if $profile.isBanned}
                    <span class="badge badge-danger">Baneado</span>
                {elseif $profile.isActive}
                    <span class="badge badge-success">Activo</span>
                {else}
                    <span class="badge badge-warning">Inactivo</span>
                {/if}
            </div>
            <div class="profile-info-row">
                <span class="text-secondary">Posts:</span>
                <span>{$profile.postsCount}</span>
            </div>
            <div class="profile-info-row">
                <span class="text-secondary">Comentarios:</span>
                <span>{$profile.commentsCount}</span>
            </div>
            <div class="profile-info-row">
                <span class="text-secondary">Puntos:</span>
                <span>{$profile.points}</span>
            </div>
            <div class="profile-info-row">
                <span class="text-secondary">Registro:</span>
                <span>{$profile.createdAt|humandate}</span>
            </div>
            <div class="profile-info-row">
                <span class="text-secondary">Última IP:</span>
                <span>{$profile.lastIp|default:'N/A'}</span>
            </div>
        </div>
    </div>

    <div class="admin-card">
        <div class="admin-card-header">
            <h3>Acciones</h3>
        </div>
        <div class="admin-card-body">
            <div class="admin-action-group">
                <button class="btn btn-ban-user" data-user-id="{$profile.id}" data-banned="{$profile.isBanned}" data-csrf="{$csrf}">
                    {if $profile.isBanned}
                        <i class="icon-check-circle"></i> Desbanear
                    {else}
                        <i class="icon-ban"></i> Banear
                    {/if}
                </button>
                <button class="btn btn-active-user" data-user-id="{$profile.id}" data-active="{$profile.isActive}" data-csrf="{$csrf}">
                    {if $profile.isActive}
                        <i class="icon-x-circle"></i> Desactivar
                    {else}
                        <i class="icon-check"></i> Activar
                    {/if}
                </button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelector('.role-select').addEventListener('change', function() {
        var userId = this.dataset.userId;
        var role = this.value;
        var csrf = this.dataset.csrf;
        fetch('/admin/users/role', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest'},
            body: 'id=' + userId + '&role=' + role + '&_token=' + csrf
        }).then(function(r) { return r.json(); }).then(function(d) {
            if (!d.ok) showAdminMessage('Error al cambiar rol');
        });
    });

    document.querySelector('.btn-ban-user').addEventListener('click', function() {
        var userId = this.dataset.userId;
        var csrf = this.dataset.csrf;
        fetch('/admin/users/ban', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest'},
            body: 'id=' + userId + '&_token=' + csrf
        }).then(function(r) { return r.json(); }).then(function(d) {
            if (d.ok) location.reload();
        });
    });

    document.querySelector('.btn-active-user').addEventListener('click', function() {
        var userId = this.dataset.userId;
        var csrf = this.dataset.csrf;
        fetch('/admin/users/active', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest'},
            body: 'id=' + userId + '&_token=' + csrf
        }).then(function(r) { return r.json(); }).then(function(d) {
            if (d.ok) location.reload();
        });
    });
});
</script>
{/block}
