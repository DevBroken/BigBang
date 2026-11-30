{extends file="layout/base-layout.tpl"}
{block name=json_ld}{strip}
<script type="application/ld+json">
{
    "@context": "https://schema.org",
    "@type": "Article",
    "headline": "{$post->title}",
    "description": "{$post->excerpt|default:$post->getExcerpt()|truncate:200}",
    "author": {
        "@type": "Person",
        "name": "{$post->authorName}"
    },
    "datePublished": "{$post->getPublishedDate('Y-m-d')}",
    "image": "{$post->cover}"
}
</script>
{/strip}{/block}

{block name=content}
<div class="container container-lg">
    <div class="two-col">
        <div class="two-col-main">
            {include file="posts/modules/show_article.tpl"}
        </div>
        {include file="posts/modules/show_aside.tpl"}
    </div>

    <div class="mt-4">
        <a href="/posts" class="btn btn-ghost">
            <i class="icon-arrow-left"></i>
            Volver a posts
        </a>
    </div>

    {include file="posts/modules/show_comments.tpl"}
</div>
{/block}