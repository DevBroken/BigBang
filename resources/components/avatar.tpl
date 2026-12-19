{*
 * Avatar Component
 * Usage: {include file="components/avatar.tpl" user=$user size=64}
 *}
{if $user}
<picture class="avatar avatar-{$size|default:'64'}">
        <source srcset="{$user->getAvatarFallback($size)}" type="image/png">
        <img src="{$user->getAvatarUrl($size)}" alt="{$user->username}" class="avatar-img" loading="lazy">
    {if $user->isOnline()}
        <span class="avatar-status online" title="En línea"></span>
    {/if}
</picture>
{else}
<div class="avatar avatar-{$size|default:'64'} avatar-guest">
    <img src="/assets/images/brand/Logo-64.webp" alt="Invitado" class="avatar-img">
</div>
{/if}
