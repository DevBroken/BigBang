<li>
    <a href="/perfil/{$f.username}" title="{$f.username}">
        <picture>
            <source srcset="{$f.avatarFallback}" type="image/png">
            <img src="{$f.avatarUrl}" alt="{$f.username}" loading="lazy">
        </picture>
    </a>
</li>