{extends file="layout/base-layout.tpl"}

{block name=content}
<div class="photos-page">
    <nav class="photos-back" aria-label="Navegación de fotos">
        <a href="/fotos" class="btn btn-ghost"><i class="icon-arrow-left"></i> Todas las fotos</a>
    </nav>

    {if $edited|default:false}
        <div class="alert alert-success" role="status">
            <i class="icon-check-circle alert-icon" aria-hidden="true"></i>
            <div class="alert-content"><p class="alert-message">Foto actualizada correctamente.</p></div>
        </div>
    {/if}

    {if $reported|default:false}
        <div class="alert alert-success" role="status">
            <i class="icon-check-circle alert-icon" aria-hidden="true"></i>
            <div class="alert-content"><p class="alert-message">Denuncia enviada. El equipo de moderación la revisará.</p></div>
        </div>
    {/if}

    {if $error|default:'' == 'comentario'}
        <div class="alert alert-error" role="alert">
            <i class="icon-alert-circle alert-icon" aria-hidden="true"></i>
            <div class="alert-content"><p class="alert-message">El comentario no se pudo publicar: escribí un texto de hasta 1000 caracteres.</p></div>
        </div>
    {elseif $error|default:'' == 'denuncia'}
        <div class="alert alert-error" role="alert">
            <i class="icon-alert-circle alert-icon" aria-hidden="true"></i>
            <div class="alert-content"><p class="alert-message">La denuncia no se pudo enviar. Elegí un motivo válido e intentá de nuevo.</p></div>
        </div>
    {elseif $error|default:'' == 'descarga'}
        <div class="alert alert-error" role="alert">
            <i class="icon-alert-circle alert-icon" aria-hidden="true"></i>
            <div class="alert-content"><p class="alert-message">Esta foto no está disponible para descargar.</p></div>
        </div>
    {/if}

    <div class="photo-detail">
        <div class="photo-detail-main">
            <figure class="photo-detail-frame" style="aspect-ratio:{$aspect}">
                <img src="{$url}" alt="{$photo.title|escape:'html'}" width="1200" height="900">
            </figure>

            <section class="photo-detail-info" aria-label="Descripción y acciones de la foto">
            {if $photo.description}
                {if $descriptionLong}
                    <input type="checkbox" id="photo-desc-toggle" class="photo-desc-toggle">
                    <div class="photo-detail-description photo-detail-description--clamped">{$photo.description|escape:'html'|nl2br nofilter}</div>
                    <label for="photo-desc-toggle" class="photo-desc-toggle-label photo-desc-toggle-label--more">Leer más</label>
                    <label for="photo-desc-toggle" class="photo-desc-toggle-label photo-desc-toggle-label--less">Leer menos</label>
                {else}
                    <div class="photo-detail-description">{$photo.description|escape:'html'|nl2br nofilter}</div>
                {/if}
            {/if}

            <dl class="photo-detail-stats">
                <div>
                    <dt>Votos</dt>
                    <dd>{$photo.votes_count}</dd>
                </div>
                <div>
                    <dt>Comentarios</dt>
                    <dd>{$photo.comments_count}</dd>
                </div>
                <div>
                    <dt>Favoritos</dt>
                    <dd>{$photo.favorites_count}</dd>
                </div>
                {if $photo.width && $photo.height}
                <div>
                    <dt>Resolución</dt>
                    <dd>{$photo.width} × {$photo.height}</dd>
                </div>
                {/if}
            </dl>

            <div class="photo-detail-actions">
                {if $isLoggedIn}
                <form method="POST" action="/fotos/{$photo.id}/votar">
                    <input type="hidden" name="_token" value="{$csrf}">
                    <button type="submit" class="btn {if $isVoted}btn-primary{else}btn-secondary{/if}" aria-pressed="{if $isVoted}true{else}false{/if}">
                        <i class="icon-star" aria-hidden="true"></i>
                        {if $isVoted}Voto registrado{else}Votar foto{/if} ({$photo.votes_count})
                    </button>
                </form>

                <form method="POST" action="/fotos/{$photo.id}/favorito">
                    <input type="hidden" name="_token" value="{$csrf}">
                    <button type="submit" class="btn {if $isFavorite}btn-danger{else}btn-secondary{/if}" aria-pressed="{if $isFavorite}true{else}false{/if}">
                        <i class="icon-heart" aria-hidden="true"></i>
                        {if $isFavorite}Quitar de favoritos{else}Guardar en favoritos{/if}
                    </button>
                </form>
                {/if}

                {if $photo.allow_downloads || $isOwner}
                <a href="/fotos/{$photo.id}/descargar" class="btn btn-secondary">
                    <i class="icon-download" aria-hidden="true"></i> Descargar foto
                </a>
                {/if}

                {if $isLoggedIn && !$isOwner}
                <button type="button" class="btn btn-ghost photo-report-open" data-photo-report-open>
                    <i class="icon-flag" aria-hidden="true"></i> Denunciar foto
                </button>

                {* El formulario vive en un <template>: fotos.js lo abre
                   con el modal genérico ($.modal de dev.plugins.css). *}
                <template id="photo-report-template">
                    <form method="POST" action="/fotos/{$photo.id}/denunciar" class="photo-report-form">
                        <input type="hidden" name="_token" value="{$csrf}">
                        <label class="form-label" for="photo-report-reason">Motivo</label>
                        <select name="reason" id="photo-report-reason" class="form-select" required>
                            <option value="" disabled selected>Motivo…</option>
                            {foreach from=$reportReasons item=reason}
                                <option value="{$reason.slug|escape:'html'}">{$reason.name|escape:'html'}</option>
                            {/foreach}
                        </select>
                        <label class="form-label" for="photo-report-description">Detalle (opcional)</label>
                        <input type="text" name="description" id="photo-report-description" class="form-control"
                               maxlength="500" placeholder="Detalle (opcional)">
                        <div class="photo-report-actions">
                            <button type="button" class="btn btn-ghost dev-modal-cancel">Cancelar</button>
                            <button type="submit" class="btn btn-danger">Enviar denuncia</button>
                        </div>
                    </form>
                </template>
                {/if}

                {if $isOwner}
                <a href="/fotos/{$photo.id}/editar" class="btn btn-secondary"><i class="icon-edit" aria-hidden="true"></i> Editar</a>

                <form method="POST" action="/fotos/{$photo.id}/eliminar" data-confirm="¿Borrar esta foto? No se puede deshacer." data-confirm-danger="1">
                    <input type="hidden" name="_token" value="{$csrf}">
                    <button type="submit" class="btn btn-ghost photo-delete"><i class="icon-trash-2" aria-hidden="true"></i> Borrar</button>
                </form>
                {/if}
            </div>
            </section>
        </div>

        <div class="photo-detail-side">
        <aside class="photo-detail-panel" aria-label="Detalles de la foto">
            <h1 class="photo-detail-title">{$photo.title|escape:'html'}</h1>

            {if $photo.author_name}
                <p class="photo-detail-author">
                    <span class="photo-avatar"><img src="{$photo.author_avatar_url|default:'/assets/images/brand/Logo-64.webp'}" alt="{$photo.author_name|escape:'html'}" loading="lazy" onerror="this.onerror=null;this.src='{$photo.author_avatar_fallback|default:'/assets/images/brand/Logo-64.png'}'"></span>
                    <span>Subida por <strong>{$photo.author_name|escape:'html'}</strong></span>
                </p>
            {/if}
        </aside>

        {if count($authorPhotos) > 0}
        <section class="photo-author-photos" aria-labelledby="photo-author-photos-heading">
            <h2 id="photo-author-photos-heading">Otras fotos de {$photo.author_name|escape:'html'}</h2>
            <ul class="photo-author-photos-grid">
                {foreach $authorPhotos as $item}
                <li>
                    <a href="/fotos/{$item.photo.id}" class="photo-author-photo" title="{$item.photo.title|escape:'html'}">
                        <img src="{$item.url}" alt="{$item.photo.title|escape:'html'}" loading="lazy">
                    </a>
                </li>
                {/foreach}
            </ul>
        </section>
        {/if}
        </div>
    </div>

    <section class="photo-comments" id="comentarios" aria-labelledby="photo-comments-heading">
        <h2 id="photo-comments-heading"><i class="icon-message-circle" aria-hidden="true"></i> Comentarios ({$photo.comments_count})</h2>

        {if $isLoggedIn}
        <form method="POST" action="/fotos/{$photo.id}/comentarios" class="photo-comment-form">
            <input type="hidden" name="_token" value="{$csrf}">
            <label class="form-label" for="photo-comment-body">Escribí un comentario</label>
            <textarea name="body" id="photo-comment-body" class="form-control" rows="3" maxlength="1000" required placeholder="¿Qué pensás de esta foto?"></textarea>
            <button type="submit" class="btn btn-primary"><i class="icon-message-circle" aria-hidden="true"></i> Comentar</button>
        </form>
        {/if}

        {if count($comments) > 0}
            <ul class="photo-comments-list">
                {foreach $comments as $comment}
                <li class="photo-comment">
                    <span class="photo-avatar"><img src="{$comment.avatarUrl}" alt="{$comment.username|escape:'html'}" loading="lazy" onerror="this.onerror=null;this.src='{$comment.avatarFallback}'"></span>
                    <div class="photo-comment-body">
                        <p class="photo-comment-meta">
                            <a href="{$comment.profileUrl}"><strong>{$comment.username|escape:'html'}</strong></a>
                            <span aria-hidden="true">·</span> <time datetime="{$comment.createdAt}">{$comment.timeAgo}</time>
                        </p>
                        <p class="photo-comment-text">{$comment.body|escape:'html'|nl2br nofilter}</p>
                    </div>
                </li>
                {/foreach}
            </ul>
        {else}
            <p class="photo-comments-empty">Todavía no hay comentarios. ¡Estrená la conversación!</p>
        {/if}
    </section>
</div>
{/block}
