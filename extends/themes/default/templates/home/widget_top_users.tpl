{* Top Users Widget *}
<div class="card widget">
    <div class="card-header widget-header">
        <h3 class="card-title"><i class="icon-crown" aria-hidden="true"></i> Top Usuarios</h3>
        <select class="form-select form-select-sm wmax-fit-content" data-widget="top-users" aria-label="Filtrar usuarios por tiempo">
            <option value="week">Semana</option>
            <option value="month">Mes</option>
            <option value="all">Siempre</option>
        </select>
    </div>
    <div class="card-body" id="top-users-list">
        {if !empty($top_users)}
            <ul class="widget-list">
                {foreach $top_users as $user}
                    <li class="widget-item">
                        <span class="widget-rank">{$user@iteration}</span>
                        <div class="widget-avatar">
                            <div class="avatar avatar-sm">
                                <img src="{$user['avatarUrl']|default:'/assets/images/brand/Logo-64.webp'}" alt="{$user['username']|escape:'html'}" loading="lazy" onerror="this.onerror=null;this.src='{$user['avatarFallback']|default:'/assets/images/brand/Logo-64.png'}'">
                            </div>
                        </div>
                        <div>
                            <a href="/perfil/{$user['username']}" class="widget-link">{$user['username']}</a>
                            <span class="widget-meta">{$user['points']} pts</span>
                        </div>
                    </li>
                {/foreach}
            </ul>
        {else}
            <div class="alert alert-sm alert-warning justify-center">No hay usuarios todavía</div>
        {/if}
    </div>
</div>
