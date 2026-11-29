{extends file="base-layout-dashboard.tpl"}

{block name=content}
    <div class="admin-header">
        <h1>Rangos</h1>
        <a href="/admin/ranks/new" class="btn btn-primary">
            <i class="icon-plus"></i> Nuevo Rango
        </a>
    </div>

    <div class="admin-card">
        <div class="admin-card-body">
            <p class="text-secondary text-sm mb-3">Gestiona los rangos de usuarios. Los rangos se asignan automáticamente según la actividad del usuario.</p>
            <div class="flex gap-2 flex-wrap">
                <a href="/admin/ranks/assigns" class="btn btn-secondary btn-sm">
                    <i class="icon-users"></i> Ver Usuarios por Rango
                </a>
            </div>
        </div>
    </div>

    <div class="admin-table-wrap mt-4">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Rango</th>
                    <th>Requisitos</th>
                    <th>Badge</th>
                    <th>Orden</th>
                    <th>Usuarios</th>
                    <th>Estado</th>
                    <th class="admin-actions-head">Acciones</th>
                </tr>
            </thead>
            <tbody>
                {foreach $ranks as $r}
                <tr>
                    <td>
                        <strong>{$r.name}</strong>
                        <br><code class="text-xs text-secondary">{$r.slug}</code>
                    </td>
                    <td class="text-xs">
                        {if $r.min_points > 0}<div><i class="icon-star"></i> {$r.min_points} pts</div>{/if}
                        {if $r.min_days > 0}<div><i class="icon-calendar"></i> {$r.min_days} días</div>{/if}
                        {if $r.min_posts > 0}<div><i class="icon-file-text"></i> {$r.min_posts} posts</div>{/if}
                        {if $r.min_photos > 0}<div><i class="icon-image"></i> {$r.min_photos} fotos</div>{/if}
                        {if $r.min_comments > 0}<div><i class="icon-message-circle"></i> {$r.min_comments} comentarios</div>{/if}
                        {if $r.min_points == 0 && $r.min_days == 0 && $r.min_posts == 0 && $r.min_photos == 0 && $r.min_comments == 0}
                            <span class="text-secondary">Sin requisitos</span>
                        {/if}
                    </td>
                    <td>
                        {if $r.badge_icon}
                        <span class="badge" style="background:{$r.badge_color|default:'#6366f1'}20;color:{$r.badge_color|default:'#6366f1'}">
                            <i class="{$r.badge_icon}"></i>
                        </span>
                        {/if}
                    </td>
                    <td>{$r.sort_order}</td>
                    <td>{$r.users_count}</td>
                    <td>
                        {if $r.is_active}
                            <span class="badge badge-success">Activo</span>
                        {else}
                            <span class="badge badge-hidden">Inactivo</span>
                        {/if}
                    </td>
                    <td class="admin-actions">
                        <a href="/admin/ranks/edit/{$r.id}" class="btn btn-sm btn-ghost" title="Editar">
                            <i class="icon-edit"></i>
                        </a>
                        <a href="/admin/ranks/assigns?rank={$r.id}" class="btn btn-sm btn-ghost" title="Ver usuarios">
                            <i class="icon-users"></i>
                        </a>
                        <form method="POST" action="/admin/ranks/{$r.id}/delete" style="display:inline" data-confirm="¿Eliminar este rango?">
                            <input type="hidden" name="_token" value="{$csrf}">
                            <button type="submit" class="btn btn-sm btn-danger" title="Eliminar">
                                <i class="icon-trash-2"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
{/block}
