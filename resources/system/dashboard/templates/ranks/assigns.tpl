{extends file="base-layout-dashboard.tpl"}

{block name=content}
    <div class="admin-header">
        <h1>Usuarios por Rango</h1>
        <a href="/admin/ranks" class="btn btn-ghost">
            <i class="icon-arrow-left"></i> Volver a Rangos
        </a>
    </div>

    <div class="admin-card">
        <div class="admin-card-body">
            <p class="text-secondary text-sm mb-3">Selecciona un rango para ver los usuarios que lo tienen.</p>
            <div class="flex gap-2 flex-wrap">
                {foreach $ranks as $r}
                <a href="/admin/ranks/assigns?rank={$r.id}" class="btn btn-sm {if $selected_rank == $r.id}btn-primary{else}btn-secondary{/if}">
                    {$r.name}
                </a>
                {/foreach}
            </div>
        </div>
    </div>

    {if $selected_rank_data}
    <div class="admin-card mt-4">
        <div class="admin-card-header">
            <h3>
                <i class="{$selected_rank_data.badge_icon|default:'icon-award'}" style="color:{$selected_rank_data.badge_color|default:'#6366f1'}"></i>
                {$selected_rank_data.name}
            </h3>
            <span class="badge badge-info">{count($users)} usuarios</span>
        </div>
        <div class="admin-card-body">
            {if count($users) > 0}
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Usuario</th>
                            <th>Email</th>
                            <th>Estado</th>
                            <th>Registro</th>
                            <th class="admin-actions-head">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        {foreach $users as $u}
                        <tr>
                            <td>
                                <strong>{$u.username}</strong>
                                <br><code class="text-xs text-secondary">#{$u.id}</code>
                            </td>
                            <td>{$u.email}</td>
                            <td>
                                {if $u.is_banned}
                                    <span class="badge badge-danger">Baneado</span>
                                {elseif $u.is_active}
                                    <span class="badge badge-success">Activo</span>
                                {else}
                                    <span class="badge badge-hidden">Inactivo</span>
                                {/if}
                            </td>
                            <td>{$u.registered_at|default:$u.created_at|date_format:'d M, Y'}</td>
                            <td class="admin-actions">
                                <a href="/admin/users/{$u.id}" class="btn btn-sm btn-ghost" title="Ver perfil">
                                    <i class="icon-eye"></i>
                                </a>
                            </td>
                        </tr>
                        {/foreach}
                    </tbody>
                </table>
            </div>
            {else}
            <p class="text-secondary text-sm">No hay usuarios con este rango todavía.</p>
            {/if}
        </div>
    </div>
    {/if}
{/block}
