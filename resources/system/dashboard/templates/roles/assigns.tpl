{extends file="base-layout-dashboard.tpl"}

{block name=content}
    <div class="admin-header">
        <h1>Asignar Roles</h1>
        <a href="/admin/roles" class="btn btn-ghost">
            <i class="icon-arrow-left"></i> Volver
        </a>
    </div>

    <div class="admin-toolbar">
        <form method="GET" action="/admin/roles/assigns" class="admin-search">
            <select name="role" class="form-select">
                <option value="">Seleccionar rol...</option>
                {foreach $roles as $r}
                <option value="{$r.slug}" {if $selected_role == $r.slug}selected{/if}>{$r.name}</option>
                {/foreach}
            </select>
            <button type="submit" class="btn btn-primary btn-sm">Filtrar</button>
        </form>
    </div>

    {if $selected_role}
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Usuario</th>
                    <th>Email</th>
                    <th>Estado</th>
                    <th>Registro</th>
                    <th class="admin-actions-head">Acciones</th>
                </tr>
            </thead>
            <tbody>
                {foreach $users as $u}
                <tr data-user-id="{$u.id}">
                    <td>{$u.id}</td>
                    <td>
                        <a href="/perfil/{$u.username}">{$u.username}</a>
                    </td>
                    <td>{$u.email}</td>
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
                        <select class="form-select form-select-sm role-select" data-user-id="{$u.id}" data-csrf="{$csrf}">
                            {foreach $roles as $r}
                            <option value="{$r.slug}" {if $selected_role == $r.slug}selected{/if}>{$r.name}</option>
                            {/foreach}
                        </select>
                    </td>
                </tr>
                {/foreach}
                {if empty($users)}
                <tr>
                    <td colspan="6" class="text-center text-secondary">No hay usuarios con este rol.</td>
                </tr>
                {/if}
            </tbody>
        </table>
    </div>
    {else}
    <div class="admin-card">
        <div class="admin-card-body text-center text-secondary">
            Selecciona un rol para ver sus usuarios.
        </div>
    </div>
    {/if}

    <script type="module">
        document.querySelectorAll('.role-select').forEach(select => {
            select.addEventListener('change', async () => {
                const userId = select.dataset.userId;
                const role = select.value;
                const csrf = select.dataset.csrf;

                const formData = new FormData();
                formData.append('_token', csrf);
                formData.append('user_id', userId);
                formData.append('role', role);

                const res = await fetch('/admin/roles/user/role', {
                    method: 'POST',
                    body: formData,
                });
                const data = await res.json();
                if (!data.ok) {
                    showAdminMessage('Error al cambiar rol');
                }
            });
        });
    </script>
{/block}
