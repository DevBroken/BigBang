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
                    {if $profile.website}
                        <span class="meta-item">
                            <i class="icon-globe" aria-hidden="true"></i>
                            <a href="{$profile.website|escape:'html'}" target="_blank" rel="noopener noreferrer"
                               title="Sitio web de {$profile.username|escape:'html'}">{$profile.website|truncate:42:'…'}</a>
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
            {include file="perfil/modules/index_actions.tpl"}
        </div>
    </div>
    {include file="perfil/modules/index_modal.tpl"}

    <div class="profile-layout">
        {include file="perfil/modules/index_main.tpl"}
        {include file="perfil/modules/index_article.tpl"}
    </div>
</div>
{/block}
