{extends file="layout/base-layout.tpl"}

{block name=content}
<div class="two-col">
    <div class="two-col-main">
        {include file="home/sticky_posts.tpl"}
        {include file="home/latest_posts.tpl"}
    </div>
    <aside class="two-col-side content-below-fold">
        {* Los widgets se pintan en el orden definido en el panel de admin *}
        {include file="components/widget-zone.tpl"}
    </aside>
</div>
{/block}
