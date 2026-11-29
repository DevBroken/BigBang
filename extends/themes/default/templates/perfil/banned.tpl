{extends file="layout/base-layout.tpl"}

{block name=title}
    <title>{$title}</title>
{/block}

{block name=content}
<div class="profile-page">
    <div class="profile-header">
        <div class="profile-avatar">
            <img src="{$profile.avatarFallback}" alt="{$profile.username}" class="avatar-img avatar-banned">
        </div>
        <div class="profile-info">
            <h1 class="profile-name">{$profile.username}</h1>
            <p class="banned-notice">Esta cuenta ha sido suspendida.</p>
        </div>
    </div>
</div>
{/block}
