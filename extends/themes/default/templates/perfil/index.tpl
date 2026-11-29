{extends file="layout/base-layout.tpl"}

{block name=content}
<div class="profile-page">
    <div class="profile-hero">
        <div class="profile-cover">
            <picture>
                <source srcset="{$profile.coverFallback}" type="image/png">
                <img src="{$profile.coverUrl}" alt="Portada de {$profile.username}" class="cover-image">
            </picture>
        </div>

        <div class="profile-header">
            <div class="profile-avatar">
                <picture>
                    <source srcset="{$profile.avatarFallback}" type="image/png">
                    <img src="{$profile.avatarUrl}" alt="{$profile.username}" class="avatar-img">
                </picture>
                {if $profile.isOnline}
                    <span class="status-online" title="En línea"></span>
                {/if}
            </div>

            <div class="profile-info">
                <h1 class="profile-name">{$profile.username}</h1>
                {if $profile.signature}
                    <p class="profile-signature">{$profile.signature}</p>
                {/if}

                <div class="profile-meta">
                    {if $profile.location}
                        <span class="meta-item">
                            <i class="icon-map-pin" aria-hidden="true"></i> {$profile.location}
                        </span>
                    {/if}
                    <span class="meta-item">
                        <i class="icon-calendar" aria-hidden="true"></i> Miembro desde {$profile.registeredAt|date_format:"%Y"}
                    </span>
                    <span class="meta-item">
                        <i class="icon-file-text" aria-hidden="true"></i> {$profile.postsCount} posts
                    </span>
                    <span class="meta-item">
                        <i class="icon-message-circle" aria-hidden="true"></i> {$profile.commentsCount} comentarios
                    </span>
                </div>

                {if $profile.bio}
                    <div class="profile-bio">
                        <p>{$profile.bio}</p>
                    </div>
                {/if}

                {if !empty($profile.socialLinks)}
                    <div class="profile-social">
                        {foreach from=$profile.socialLinks key=name item=url}
                            <a href="{$url}" target="_blank" rel="noopener noreferrer" class="social-link social-{$name}" title="{$name|capitalize}" aria-label="{$name|capitalize}">
                                <i class="icon-link" aria-hidden="true"></i>
                            </a>
                        {/foreach}
                    </div>
                {/if}
            </div>

            {if $isLoggedIn && !$isOwnProfile && $canMessage}
                <div class="profile-actions">
                    <button type="button" class="btn btn-primary btn-sm profile-action" id="profile-message-btn">
                        <i class="icon-mail" aria-hidden="true"></i> Enviar mensaje
                    </button>
                    <button type="button" class="btn btn-secondary btn-sm profile-action profile-follow {if $isFollowing}is-active{/if}" id="profile-follow-btn" data-username="{$profile.username|escape:'html'}">
                        <i class="icon-user-{if $isFollowing}check{else}plus{/if}" aria-hidden="true"></i>
                        <span>{if $isFollowing}Siguiendo{else}Seguir{/if}</span>
                    </button>
                    <button type="button" class="btn btn-ghost btn-sm profile-action profile-block {if $isBlocked}is-active{/if}" id="profile-block-btn" data-username="{$profile.username|escape:'html'}">
                        <i class="icon-ban" aria-hidden="true"></i>
                        <span>{if $isBlocked}Desbloquear{else}Bloquear{/if}</span>
                    </button>
                    <button type="button" class="btn btn-ghost btn-sm profile-action" id="profile-report-btn">
                        <i class="icon-flag" aria-hidden="true"></i> Denunciar
                    </button>
                </div>
            {/if}
        </div>
    </div>

    {if $isLoggedIn && !$isOwnProfile}
        <div class="profile-modal" id="message-modal" hidden>
            <form class="profile-modal-card" id="message-form" data-username="{$profile.username|escape:'html'}">
                <h3>Enviar mensaje a {$profile.username|escape:'html'}</h3>
                <input type="hidden" name="_token" value="{$csrf|default:''}">
                <textarea name="body" class="form-textarea" rows="5" placeholder="Escribe tu mensaje..." required></textarea>
                <div class="profile-modal-error alert alert-error" hidden></div>
                <div class="profile-modal-actions">
                    <button type="submit" class="btn btn-primary btn-sm">Enviar</button>
                    <button type="button" class="btn btn-ghost btn-sm profile-modal-cancel">Cancelar</button>
                </div>
            </form>
        </div>

        <div class="profile-modal" id="report-modal" hidden>
            <form class="profile-modal-card" id="report-form" data-username="{$profile.username|escape:'html'}">
                <h3>Denunciar a {$profile.username|escape:'html'}</h3>
                <input type="hidden" name="_token" value="{$csrf|default:''}">
                <label class="form-label" for="report-reason">Motivo</label>
                <select name="reason" id="report-reason" class="form-select" required>
                    {foreach from=$reportReasons item=reason}
                        <option value="{$reason.slug|escape:'html'}">{$reason.name|escape:'html'}</option>
                    {/foreach}
                </select>
                <textarea name="description" class="form-textarea" rows="4" placeholder="Detalles (opcional)" maxlength="1000"></textarea>
                <div class="profile-modal-error alert alert-error" hidden></div>
                <div class="profile-modal-actions">
                    <button type="submit" class="btn btn-danger btn-sm">Enviar denuncia</button>
                    <button type="button" class="btn btn-ghost btn-sm profile-modal-cancel">Cancelar</button>
                </div>
            </form>
        </div>
    {/if}

    <div class="profile-layout">
        <div class="profile-main">
            <section class="profile-posts" aria-labelledby="profile-posts-title">
                <h2 class="section-title" id="profile-posts-title">Últimos posts</h2>
                {if !empty($posts)}
                    <div class="posts-list">
                        {foreach from=$posts item=post}
                            <article class="post-card">
                                <h3><a href="/posts/{$post->slug}">{$post->title}</a></h3>
                                {if $post->excerpt}
                                    <p class="post-excerpt">{$post->excerpt}</p>
                                {/if}
                                <div class="post-meta">
                                    <span>{$post->createdAt|date_format:"%d/%m/%Y"}</span>
                                    <span>{$post->points} puntos</span>
                                    <span>{$post->commentsCount} comentarios</span>
                                </div>
                            </article>
                        {/foreach}
                    </div>
                    <a href="/perfil/{$profile.username}/posts" class="btn btn-secondary">Ver todos los posts</a>
                {else}
                    <p class="empty-state">Este usuario aún no ha publicado nada.</p>
                {/if}
            </section>
        </div>

        <aside class="profile-sidebar">
            <section class="side-card" aria-labelledby="side-followers-title">
                <h2 class="side-title" id="side-followers-title">
                    <i class="icon-users" aria-hidden="true"></i> Seguidores
                </h2>
                {if !empty($followers)}
                    <ul class="side-avatars">
                        {foreach from=$followers item=f}
                            <li>
                                <a href="/perfil/{$f.username}" title="{$f.username}">
                                    <picture>
                                        <source srcset="{$f.avatarFallback}" type="image/png">
                                        <img src="{$f.avatarUrl}" alt="{$f.username}" loading="lazy">
                                    </picture>
                                </a>
                            </li>
                        {/foreach}
                    </ul>
                {else}
                    <p class="side-empty">Todavía no tiene seguidores.</p>
                {/if}
            </section>

            <section class="side-card" aria-labelledby="side-following-title">
                <h2 class="side-title" id="side-following-title">
                    <i class="icon-user-plus" aria-hidden="true"></i> Siguiendo
                </h2>
                {if !empty($following)}
                    <ul class="side-avatars">
                        {foreach from=$following item=f}
                            <li>
                                <a href="/perfil/{$f.username}" title="{$f.username}">
                                    <picture>
                                        <source srcset="{$f.avatarFallback}" type="image/png">
                                        <img src="{$f.avatarUrl}" alt="{$f.username}" loading="lazy">
                                    </picture>
                                </a>
                            </li>
                        {/foreach}
                    </ul>
                {else}
                    <p class="side-empty">Todavía no sigue a nadie.</p>
                {/if}
            </section>

            <section class="side-card" aria-labelledby="side-comments-title">
                <h2 class="side-title" id="side-comments-title">
                    <i class="icon-message-circle" aria-hidden="true"></i> Últimos comentarios
                </h2>
                {if !empty($comments)}
                    <ul class="side-comments">
                        {foreach from=$comments item=comment}
                            <li class="side-comment">
                                <p class="side-comment-body">{$comment->body|truncate:110}</p>
                                <div class="side-comment-meta">
                                    <a href="/posts/{$comment->postSlug}" class="side-comment-post">{$comment->postTitle|truncate:40}</a>
                                    <span class="side-comment-time">{$comment->time_ago}</span>
                                </div>
                            </li>
                        {/foreach}
                    </ul>
                {else}
                    <p class="side-empty">Todavía no ha comentado en ningún post.</p>
                {/if}
            </section>

            {* Widgets configurados para la zona Perfil en /admin/mods *}
            {include file="components/widget-zone.tpl"}
        </aside>
    </div>
</div>
{/block}
