{extends file="base-layout-dashboard.tpl"}

{block name=content}
    <div class="admin-header">
        <h1>Roles</h1>
        <a href="/admin/roles/new" class="btn btn-primary">
            <i class="icon-plus"></i> Nuevo Rol
        </a>
    </div>

    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Rol</th>
                    <th>Slug</th>
                    <th>Nivel</th>
                    <th>Permisos</th>
                    <th>Usuarios</th>
                    <th>Estado</th>
                    <th class="admin-actions-head">Acciones</th>
                </tr>
            </thead>
            <tbody>
                {foreach $roles as $r}
                <tr>
                    <td>
                        <span class="badge" style="background:{$r.color|default:'#6366f1'}20;color:{$r.color|default:'#6366f1'}">
                            <i class="{$r.icon|default:'icon-user'}"></i>
                            {$r.name}
                        </span>
                    </td>
                    <td><code>{$r.slug}</code></td>
                    <td>{$r.level}</td>
                    <td>{$r.permissions_count}</td>
                    <td>{$r.users_count}</td>
                    <td>
                        {if $r.is_default}
                            <span class="badge badge-info">Default</span>
                        {elseif $r.is_active}
                            <span class="badge badge-success">Activo</span>
                        {else}
                            <span class="badge badge-hidden">Inactivo</span>
                        {/if}
                    </td>
                    <td class="admin-actions">
                        <a href="/admin/roles/edit/{$r.id}" class="btn btn-sm btn-ghost" title="Editar">
                            <i class="icon-edit"></i>
                        </a>
                        <a href="/admin/roles/assigns?role={$r.slug}" class="btn btn-sm btn-ghost" title="Asignar">
                            <i class="icon-users"></i>
                        </a>
                        {if !$r.is_default}
                        <form method="POST" action="/admin/roles/{$r.id}/delete" style="display:inline" data-confirm="¿Eliminar este rol? Los usuarios serán movidos al rol default.">
                            <input type="hidden" name="_token" value="{$csrf}">
                            <button type="submit" class="btn btn-sm btn-danger" title="Eliminar">
                                <i class="icon-trash-2"></i>
                            </button>
                        </form>
                        {/if}
                    </td>
                </tr>
                {/foreach}
            </tbody>
        </table>
    </div>

    <div class="admin-card mt-4">
        <div class="admin-card-header">
            <h3>Permisos por Rol</h3>
        </div>
        <div class="admin-card-body">
            <p class="text-secondary text-sm mb-3">Haz clic en un rol para gestionar sus permisos individuales.</p>
            <div class="flex gap-2 flex-wrap">
                {foreach $roles as $r}
                <button class="btn btn-secondary btn-sm btn-permissions" data-role-id="{$r.id}" data-role-name="{$r.name}">
                    <span class="color-dot" style="background:{$r.color|default:'#6366f1'}"></span>
                    {$r.name}
                    <span class="badge badge-info">{$r.permissions_count}</span>
                </button>
                {/foreach}
            </div>
            <div id="permissions-panel" class="mt-3" style="display:none">
                <div class="flex justify-between items-center mb-2">
                    <strong id="permissions-title"></strong>
                    <button class="btn btn-sm btn-ghost" id="close-permissions">Cerrar</button>
                </div>
                <form id="permissions-form">
                    <input type="hidden" name="_token" value="{$csrf}">
                    <input type="hidden" name="role_id" id="perm-role-id">
                    <div id="permissions-list" class="grid grid-3 gap-2"></div>
                    <div class="form-actions mt-3">
                        <button type="submit" class="btn btn-primary btn-sm">Guardar Permisos</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script type="module">
        const allPermissions = [
            { id: 'admin.access', label: 'Acceder Admin', group: 'Admin' },
            { id: 'admin.users', label: 'Gestionar Usuarios', group: 'Admin' },
            { id: 'admin.posts', label: 'Gestionar Posts', group: 'Admin' },
            { id: 'admin.photos', label: 'Gestionar Fotos', group: 'Admin' },
            { id: 'admin.reports', label: 'Ver Denuncias', group: 'Admin' },
            { id: 'admin.categories', label: 'Gestionar Categorías', group: 'Admin' },
            { id: 'admin.roles', label: 'Gestionar Roles', group: 'Admin' },
            { id: 'admin.ranks', label: 'Gestionar Rangs', group: 'Admin' },
            { id: 'admin.settings', label: 'Gestionar Config', group: 'Admin' },
            { id: 'admin.themes', label: 'Gestionar Temas', group: 'Admin' },
            { id: 'post.create', label: 'Crear Posts', group: 'Posts' },
            { id: 'post.edit_own', label: 'Editar Propios', group: 'Posts' },
            { id: 'post.edit_any', label: 'Editar Cualquiera', group: 'Posts' },
            { id: 'post.delete_own', label: 'Eliminar Propios', group: 'Posts' },
            { id: 'post.delete_any', label: 'Eliminar Cualquiera', group: 'Posts' },
            { id: 'post.sticky', label: 'Fijar Posts', group: 'Posts' },
            { id: 'comment.create', label: 'Crear Comentarios', group: 'Comentarios' },
            { id: 'comment.edit_own', label: 'Editar Propios', group: 'Comentarios' },
            { id: 'comment.delete_own', label: 'Eliminar Propios', group: 'Comentarios' },
            { id: 'comment.delete_any', label: 'Eliminar Cualquiera', group: 'Comentarios' },
            { id: 'shout.edit_own', label: 'Editar Propios', group: 'Shouts' },
            { id: 'shout.delete_own', label: 'Eliminar Propios', group: 'Shouts' },
            { id: 'user.view', label: 'Ver Perfiles', group: 'Usuarios' },
            { id: 'user.edit_own', label: 'Editar Perfil', group: 'Usuarios' },
        ];

        document.querySelectorAll('.btn-permissions').forEach(btn => {
            btn.addEventListener('click', async () => {
                const roleId = btn.dataset.roleId;
                const roleName = btn.dataset.roleName;
                document.getElementById('perm-role-id').value = roleId;
                document.getElementById('permissions-title').textContent = 'Permisos: ' + roleName;
                document.getElementById('permissions-panel').style.display = 'block';

                const res = await fetch('/admin/roles/permissions?role_id=' + roleId);
                const data = await res.json();
                const current = data.permissions || [];

                let html = '';
                const groups = {};
                allPermissions.forEach(p => {
                    if (!groups[p.group]) groups[p.group] = [];
                    groups[p.group].push(p);
                });

                for (const [group, perms] of Object.entries(groups)) {
                    html += '<div class="col-span-full text-sm font-semibold text-secondary mt-2">' + group + '</div>';
                    perms.forEach(p => {
                        const checked = current.includes(p.id) ? 'checked' : '';
                        html += '<label class="flex items-center gap-2 text-sm" style="padding:4px 0">';
                        html += '<input type="checkbox" name="permissions[]" value="' + p.id + '" ' + checked + '>';
                        html += p.label;
                        html += '</label>';
                    });
                }
                document.getElementById('permissions-list').innerHTML = html;
            });
        });

        document.getElementById('close-permissions').addEventListener('click', () => {
            document.getElementById('permissions-panel').style.display = 'none';
        });

        document.getElementById('permissions-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const form = e.target;
            const formData = new FormData(form);

            const res = await fetch('/admin/roles/permissions', {
                method: 'POST',
                body: formData,
            });
            const data = await res.json();
            if (data.ok) {
                location.reload();
            }
        });
    </script>
{/block}
