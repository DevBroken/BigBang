{if !empty($item.attachments)}
    <div class="profile-shout-attachments">
        {foreach from=$item.attachments item=attachment}
            {if $attachment.type == 'image'}
                <a class="profile-shout-image" href="{$attachment.url}" target="_blank" rel="noopener">
                    <img src="{$attachment.url}" alt="Imagen del shout" loading="lazy">
                </a>
            {elseif $attachment.type == 'video' && $attachment.embedUrl}
                <div class="profile-shout-video">
                    <iframe src="{$attachment.embedUrl}" title="Video del shout" loading="lazy"
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; picture-in-picture"
                            allowfullscreen></iframe>
                </div>
            {elseif $attachment.type == 'video'}
                <a class="profile-shout-linkcard" href="{$attachment.url}" target="_blank" rel="noopener noreferrer nofollow">
                    <i class="icon-play-circle" aria-hidden="true"></i>
                    <span class="profile-shout-linkcard-text">
                        <strong>Ver video</strong>
                        <span>{$attachment.host}</span>
                    </span>
                    <i class="icon-external-link" aria-hidden="true"></i>
                </a>
            {elseif $attachment.type == 'link'}
                <a class="profile-shout-linkcard" href="{$attachment.url}" target="_blank" rel="noopener noreferrer nofollow">
                    <i class="icon-link" aria-hidden="true"></i>
                    <span class="profile-shout-linkcard-text">
                        <strong>{$attachment.host}</strong>
                        <span>{$attachment.url|truncate:64:'…'}</span>
                    </span>
                    <i class="icon-external-link" aria-hidden="true"></i>
                </a>
            {/if}
        {/foreach}
    </div>
{/if}
