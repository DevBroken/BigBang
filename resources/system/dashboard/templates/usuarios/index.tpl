{extends file="base-layout-dashboard.tpl"}

{block name=content}
<div class="admin-header">
    <h1>Gestión de Usuarios</h1>
</div>

<div class="admin-toolbar">
    <form method="GET" action="/admin/users" class="admin-search">
        <input type="text" name="search" value="{$search|default:''}" placeholder="Buscar usuario..." class="form-control">
        <select name="role" class="form-select">
            <option value="">Todos los roles</option>
            <option value="user"{if $role|default:'' == 'user'} selected{/if}>User</option>
            <option value="vip"{if $role|default:'' == 'vip'} selected{/if}>VIP</option>
            <option value="mod"{if $role|default:'' == 'mod'} selected{/if}>Mod</option>
            <option value="admin"{if $role|default:'' == 'admin'} selected{/if}>Admin</option>
        </select>
        <button type="submit" class="btn btn-primary">Buscar</button>
    </form>
</div>

<div class="admin-table-wrap">
    <table class="admin-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Usuario</th>
                <th>Email</th>
                <th>Rol</th>
                <th>Estado</th>
                <th>Registro</th>
                <th class="admin-actions-head">Acciones</th>
            </tr>
        </thead>
        <tbody>
            {if $users}
                {foreach $users as $u}
                <tr data-user-id="{$u.id}">
                    <td>{$u.id}</td>
                    <td>
                        <a href="/perfil/{$u.username}">{$u.username}</a>
                    </td>
                    <td>{$u.email}</td>
                    <td>
                        <select class="form-select form-select-sm role-select" data-user-id="{$u.id}" data-csrf="{$csrf}" data-current="{$u.role}">
                            <option value="user"{if $u.role == 'user'} selected{/if}>User</option>
                            <option value="vip"{if $u.role == 'vip'} selected{/if}>VIP</option>
                            <option value="mod"{if $u.role == 'mod'} selected{/if}>Mod</option>
                            <option value="admin"{if $u.role == 'admin'} selected{/if}>Admin</option>
                        </select>
                    </td>
                    <td>
                        {if $u.is_banned}
                            <span class="badge badge-danger">Baneado</span>
                        {elseif $u.is_active}
                            <span class="badge badge-success">Activo</span>
                        {else}
                            <span class="badge badge-warning">Inactivo</span>
                        {/if}
                    </td>
                    <td>{$u.registered_at|date_format:'%d/%m/%Y'}</td>
                    <td class="admin-actions">
                        <a href="/admin/users/edit/{$u.id}" class="btn btn-sm btn-ghost" title="Editar">
                            <i class="icon-edit"></i>
                        </a>
                        <a href="/admin/users/{$u.id}" class="btn btn-sm btn-ghost" title="Ver">
                            <i class="icon-eye"></i>
                        </a>
                        <button class="btn btn-sm btn-ghost btn-ban" data-user-id="{$u.id}" data-banned="{$u.is_banned}" title="{if $u.is_banned}Desbanear{else}Banear{/if}" data-csrf="{$csrf}">
                            <i class="icon-{if $u.is_banned}check-circle{else}ban{/if}"></i>
                        </button>
                        <button class="btn btn-sm btn-ghost btn-active" data-user-id="{$u.id}" data-active="{$u.is_active}" title="{if $u.is_active}Desactivar{else}Activar{/if}" data-csrf="{$csrf}">
                            <i class="icon-{if $u.is_active}x-circle{else}check{/if}"></i>
                        </button>
                    </td>
                </tr>
                {/foreach}
            {else}
                <tr><td colspan="7" class="text-center text-secondary">No se encontraron usuarios.</td></tr>
            {/if}
        </tbody>
    </table>
</div>

{if $next_cursor}
<div class="admin-pagination">
    <a href="?cursor={$next_cursor}&search={$search|default:''}&role={$role|default:''}" class="btn btn-ghost">Cargar más</a>
</div>
{/if}
{/block}

{block name=script}
<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.role-select').forEach(function(select) {
        select.addEventListener('change', function() {
            var userId = this.dataset.userId;
            var role = this.value;
            var csrf = this.dataset.csrf;
            var previous = this.dataset.current;
            fetch('/admin/users/role', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: 'id=' + userId + '&role=' + role + '&_token=' + csrf
            }).then(function(r) { return r.json(); }).then(function(d) {
                if (d.ok) {
                    select.dataset.current = role;
                    showAdminMessage('Rol actualizado correctamente.');
                } else {
                    select.value = previous;
                    showAdminMessage(d.message || 'Error al cambiar rol');
                }
            }).catch(function() {
                select.value = previous;
                showAdminMessage('No se pudo conectar con el servidor.');
            });
        });
    });

    document.querySelectorAll('.btn-ban').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var userId = this.dataset.userId;
            var csrf = this.dataset.csrf;
            fetch('/admin/users/ban', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: 'id=' + userId + '&_token=' + csrf
            }).then(function(r) { return r.json(); }).then(function(d) {
                if (d.ok) location.reload();
            });
        });
    });

    document.querySelectorAll('.btn-active').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var userId = this.dataset.userId;
            var csrf = this.dataset.csrf;
            fetch('/admin/users/active', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: 'id=' + userId + '&_token=' + csrf
            }).then(function(r) { return r.json(); }).then(function(d) {
                if (d.ok) location.reload();
            });
        });
    });
});
</script>
{/block}
