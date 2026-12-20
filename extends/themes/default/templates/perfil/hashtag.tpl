{extends file="layout/base-layout.tpl"}

{block name=content}
<div class="profile-page hashtag-page" data-logged-in="{if !empty($user)}1{else}0{/if}">
    <div class="profile-header-mini">
        <h1><i class="icon-hash" aria-hidden="true"></i> {$hashtag}</h1>
        <a href="/" class="btn btn-sm">Volver al inicio</a>
    </div>

    {if !empty($shouts)}
        <ul class="profile-timeline-list hashtag-timeline">
            {foreach from=$shouts item=shout}
                <li class="profile-timeline-item profile-timeline-item--shout{if $shout.isHidden} is-hidden{if $admin_can.staff|default:false} is-hidden-staff{/if}{/if}" id="shout-{$shout.id}">
                    <span class="profile-timeline-icon profile-timeline-icon--shout" aria-hidden="true">
                        <i class="icon-megaphone"></i>
                    </span>
                    <div class="profile-timeline-body">
                        <p class="profile-timeline-text">
                            <a href="{$shout.profileUrl}" class="profile-timeline-link">{$shout.username}</a>
                            publicó un shout
                            <span class="profile-timeline-time">· {$shout.createdAt|date_format:"%d/%m/%Y"}</span>
                        </p>
                        {if $shout.textHtml}
                            <p class="profile-timeline-excerpt">{$shout.textHtml nofilter}</p>
                        {/if}
                        {include file="perfil/modules/shout_attachments.tpl" item=$shout}
                        {if $shout.sharedId}
                            {if $shout.shared}
                                <div class="profile-shout-shared">
                                    <p class="profile-shout-shared-head">
                                        <i class="icon-share-2" aria-hidden="true"></i>
                                        Compartió el shout de <a href="{$shout.shared.profileUrl}">{$shout.shared.username}</a>
                                    </p>
                                    {if $shout.shared.textHtml}
                                        <p class="profile-timeline-excerpt">{$shout.shared.textHtml nofilter}</p>
                                    {/if}
                                    {include file="perfil/modules/shout_attachments.tpl" item=$shout.shared}
                                    <a class="profile-shout-shared-link" href="{$shout.shared.profileUrl}#shout-{$shout.shared.id}">Ver original</a>
                                </div>
                            {else}
                                <div class="profile-shout-shared profile-shout-shared--unavailable">
                                    <i class="icon-share-2" aria-hidden="true"></i>
                                    El shout compartido ya no está disponible.
                                </div>
                            {/if}
                        {/if}
                        {include file="perfil/modules/shout_actions.tpl" item=$shout shoutUsername=$shout.username}
                    </div>
                </li>
            {/foreach}
        </ul>
    {else}
        <p class="empty-state">Todavía no hay shouts con #{$hashtag}. ¡Escribí el primero!</p>
    {/if}
    {include file="perfil/modules/shout_modals.tpl"}
</div>
{/block}
