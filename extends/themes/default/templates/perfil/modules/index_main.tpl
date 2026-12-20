<div class="profile-main">
    {assign var='activityFilter' value=$activity_filter|default:'todos'}
    {assign var='activityCounts' value=$activity_counts|default:[]}
    <section class="profile-activity" aria-labelledby="profile-activity-title"
             data-logged-in="{if !empty($user)}1{else}0{/if}"
             data-can-edit-own-shout="{if $canEditOwnShout|default:false}1{else}0{/if}"
             data-can-delete-own-shout="{if $canDeleteOwnShout|default:false}1{else}0{/if}"
             data-own-profile="{if $isOwnProfile|default:false}1{else}0{/if}">
        <h2 class="section-title" id="profile-activity-title">Actividad</h2>

        {if $isOwnProfile|default:false || $canPostOnWall|default:false}
            <form id="shout-form" class="profile-shout-composer" data-username="{$profile.username}" method="post" action="/perfil/{$profile.username}/shout">
                <div class="profile-shout-composer-row">
                    <picture class="profile-shout-avatar">
                        {if $isOwnProfile|default:false}
                            <source srcset="{$profile.avatarFallback}" type="image/png">
                            <img src="{$profile.avatarUrl}" alt="" aria-hidden="true">
                        {else}
                            <source srcset="{$user.avatarFallback|default:$profile.avatarFallback}" type="image/png">
                            <img src="{$user.avatarUrl|default:$profile.avatarUrl}" alt="" aria-hidden="true">
                        {/if}
                    </picture>
                    <label class="sr-only" for="shout-body">{if $isOwnProfile|default:false}¿Qué estás pensando?{else}Escribí en el muro de {$profile.username}{/if}</label>
                    <textarea id="shout-body" name="body" rows="2" maxlength="280"
                              placeholder="{if $isOwnProfile|default:false}¿Qué estás pensando? Usa #hashtags para sumarte a un tema{else}Escribí algo en el muro de {$profile.username}{/if}" required></textarea>
                </div>
                <div class="profile-shout-composer-actions">
                    <span class="profile-shout-tools" role="group" aria-label="Adjuntar al shout">
                        <button type="button" class="profile-shout-tool" id="shout-toggle-link"
                                aria-expanded="false" aria-controls="shout-link-panel"
                                title="Adjuntar un enlace" aria-label="Adjuntar un enlace">
                            <i class="icon-link" aria-hidden="true"></i>
                        </button>
                        <button type="button" class="profile-shout-tool" id="shout-toggle-image"
                                aria-expanded="false" aria-controls="shout-image-panel"
                                title="Adjuntar imágenes" aria-label="Adjuntar imágenes">
                            <i class="icon-image" aria-hidden="true"></i>
                        </button>
                        <button type="button" class="profile-shout-tool" id="shout-toggle-video"
                                aria-expanded="false" aria-controls="shout-video-panel"
                                title="Adjuntar un video" aria-label="Adjuntar un video">
                            <i class="icon-video" aria-hidden="true"></i>
                        </button>
                        <input type="file" id="shout-file-input" class="sr-only"
                               accept="image/jpeg,image/png,image/gif,image/webp" multiple>
                    </span>
                    <span class="profile-shout-hint">Comparte algo breve con la comunidad</span>
                    <span class="profile-shout-actions-right">
                        <span class="profile-shout-count" id="shout-count" aria-hidden="true">280</span>
                        <button type="submit" class="btn btn-primary" id="shout-submit">
                            <i class="icon-send" aria-hidden="true"></i> Compartir
                        </button>
                    </span>
                </div>

                <div class="profile-shout-previews" id="shout-previews" aria-live="polite"></div>

                <div class="profile-shout-panel" id="shout-link-panel" hidden>
                    <label class="sr-only" for="shout-link-url">URL del enlace</label>
                    <input type="url" id="shout-link-url" placeholder="https://ejemplo.com/articulo" inputmode="url">
                    <button type="button" class="btn btn-secondary btn-sm" id="shout-link-add">Adjuntar</button>
                </div>

                <div class="profile-shout-panel" id="shout-image-panel" hidden>
                    <button type="button" class="btn btn-secondary btn-sm" id="shout-image-pick">
                        <i class="icon-image" aria-hidden="true"></i> Desde tu PC
                    </button>
                    <label class="sr-only" for="shout-image-url">URL de la imagen</label>
                    <input type="url" id="shout-image-url" placeholder="o pegá el link de una imagen" inputmode="url">
                    <button type="button" class="btn btn-secondary btn-sm" id="shout-image-add">Agregar</button>
                    <span class="profile-shout-panel-hint">JPG, PNG, GIF o WebP · hasta 4 imágenes</span>
                </div>

                <div class="profile-shout-panel" id="shout-video-panel" hidden>
                    <label class="sr-only" for="shout-video-url">URL del video</label>
                    <input type="url" id="shout-video-url" placeholder="Link de YouTube, Vimeo, Dailymotion…" inputmode="url">
                    <button type="button" class="btn btn-secondary btn-sm" id="shout-video-add">Adjuntar</button>
                    <span class="profile-shout-panel-hint">Si la plataforma lo permite, se muestra el reproductor</span>
                </div>
            </form>
        {/if}

        <nav class="profile-feed-filters" aria-label="Filtrar actividad del perfil">
            <a href="/perfil/{$profile.username}"
               class="profile-feed-filter{if $activityFilter == 'todos'} is-active{/if}"
               {if $activityFilter == 'todos'}aria-current="page"{/if}>
                <i class="icon-activity" aria-hidden="true"></i> Todos
                {if $activityCounts.todos|default:0 > 0}<span class="profile-feed-filter-count">{$activityCounts.todos}</span>{/if}
            </a>
            <a href="/perfil/{$profile.username}?tipo=shouts"
               class="profile-feed-filter{if $activityFilter == 'shouts'} is-active{/if}"
               {if $activityFilter == 'shouts'}aria-current="page"{/if}>
                <i class="icon-megaphone" aria-hidden="true"></i> Shouts
                {if $activityCounts.shouts|default:0 > 0}<span class="profile-feed-filter-count">{$activityCounts.shouts}</span>{/if}
            </a>
            <a href="/perfil/{$profile.username}?tipo=posts"
               class="profile-feed-filter{if $activityFilter == 'posts'} is-active{/if}"
               {if $activityFilter == 'posts'}aria-current="page"{/if}>
                <i class="icon-file-text" aria-hidden="true"></i> Posts
                {if $activityCounts.posts|default:0 > 0}<span class="profile-feed-filter-count">{$activityCounts.posts}</span>{/if}
            </a>
            <a href="/perfil/{$profile.username}?tipo=comentarios"
               class="profile-feed-filter{if $activityFilter == 'comentarios'} is-active{/if}"
               {if $activityFilter == 'comentarios'}aria-current="page"{/if}>
                <i class="icon-message-circle" aria-hidden="true"></i> Comentarios
                {if $activityCounts.comentarios|default:0 > 0}<span class="profile-feed-filter-count">{$activityCounts.comentarios}</span>{/if}
            </a>
            <a href="/perfil/{$profile.username}?tipo=reacciones"
               class="profile-feed-filter{if $activityFilter == 'reacciones'} is-active{/if}"
               title="Votos (puntos) y favoritos"
               {if $activityFilter == 'reacciones'}aria-current="page"{/if}>
                <i class="icon-heart" aria-hidden="true"></i> Reacciones
                {if $activityCounts.reacciones|default:0 > 0}<span class="profile-feed-filter-count">{$activityCounts.reacciones}</span>{/if}
            </a>
        </nav>

        {if !empty($activity_groups)}
            <div class="profile-timeline">
                {foreach from=$activity_groups item=group}
                    <p class="profile-timeline-day">{$group.label}</p>
                    <ul class="profile-timeline-list">
                        {foreach from=$group.items item=item}
                            <li class="profile-timeline-item profile-timeline-item--{$item.type}{if $item.type == 'shout' && $item.isHidden} is-hidden{if $admin_can.staff|default:false} is-hidden-staff{/if}{/if}"{if $item.type == 'shout'} id="shout-{$item.sourceId}"{/if}>
                                <span class="profile-timeline-icon profile-timeline-icon--{$item.type}" aria-hidden="true">
                                    <i class="{$item.icon}"></i>
                                </span>
                                <div class="profile-timeline-body">
                                    <p class="profile-timeline-text">
                                        {if $item.type == 'shout' && !empty($item.shoutAuthorUsername)}
                                            <a href="/perfil/{$item.shoutAuthorUsername|escape:'html'}" class="profile-timeline-link">{$item.shoutAuthorUsername|escape:'html'}</a> escribió en este muro
                                        {else}
                                            {$item.action}
                                        {/if}
                                        {if $item.type != 'shout'}
                                            {if $item.pointsGiven !== null}
                                                <strong class="profile-timeline-points">{if $item.pointsGiven > 0}+{/if}{$item.pointsGiven}</strong>
                                            {/if}
                                            <a href="{$item.url}" class="profile-timeline-link">{$item.postTitle}</a>
                                            {if $item.type == 'post'}
                                                <span class="profile-timeline-meta">· {$item.postPoints} puntos · {$item.postCommentsCount} comentarios</span>
                                            {/if}
                                        {/if}
                                        <span class="profile-timeline-time">· {$item.timeAgo}</span>
                                    </p>
                                    {if $item.type == 'shout'}
                                        {if $item.textHtml}
                                            <p class="profile-timeline-excerpt">{$item.textHtml nofilter}</p>
                                        {/if}
                                        {include file="perfil/modules/shout_attachments.tpl" item=$item}
                                        {if $item.sharedId}
                                            {if $item.shared}
                                                <div class="profile-shout-shared">
                                                    <p class="profile-shout-shared-head">
                                                        <i class="icon-share-2" aria-hidden="true"></i>
                                                        Compartió el shout de <a href="{$item.shared.profileUrl}">{$item.shared.username}</a>
                                                    </p>
                                                    {if $item.shared.textHtml}
                                                        <p class="profile-timeline-excerpt">{$item.shared.textHtml nofilter}</p>
                                                    {/if}
                                                    {include file="perfil/modules/shout_attachments.tpl" item=$item.shared}
                                                    <a class="profile-shout-shared-link" href="{$item.shared.profileUrl}#shout-{$item.shared.id}">Ver original</a>
                                                </div>
                                            {else}
                                                <div class="profile-shout-shared profile-shout-shared--unavailable">
                                                    <i class="icon-share-2" aria-hidden="true"></i>
                                                    El shout compartido ya no está disponible.
                                                </div>
                                            {/if}
                                        {/if}
                                        {include file="perfil/modules/shout_actions.tpl" item=$item shoutUsername=$profile.username}
                                    {elseif $item.text}
                                        <p class="profile-timeline-excerpt">{$item.text|strip_tags|truncate:180:'…'}</p>
                                    {/if}
                                </div>
                            </li>
                        {/foreach}
                    </ul>
                {/foreach}
            </div>
        {elseif $activityFilter == 'shouts'}
            {if $isOwnProfile|default:false}
                <p class="empty-state">Todavía no publicaste ningún shout. Escribí el primero en el cuadro de arriba.</p>
            {else}
                <p class="empty-state">Este usuario aún no ha publicado shouts.</p>
            {/if}
        {elseif $activityFilter == 'posts'}
            <p class="empty-state">Este usuario aún no ha publicado nada.</p>
        {elseif $activityFilter == 'comentarios'}
            <p class="empty-state">Este usuario aún no ha comentado en ningún post.</p>
        {elseif $activityFilter == 'reacciones'}
            <p class="empty-state">Este usuario todavía no ha dado puntos ni añadido favoritos.</p>
        {else}
            <p class="empty-state">Este usuario aún no tiene actividad pública.</p>
        {/if}
    </section>
    {include file="perfil/modules/shout_modals.tpl"}
</div>
