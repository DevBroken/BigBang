{* Sticky Posts Section *}
{if !empty($sticky)}
<section class="section mb-3">
    <div class="section-header border-b border-secondary flex items-center mb-2">
        <h2 class="section-title flex items-center gap-2 text-xl font-semibold m-0 py-2">
            <i class="icon-flame text-lg"></i>
            Destacados
        </h2>
    </div>
    <div class="grid grid-3 gap-3">
        {foreach $sticky as $post}
            {include "components/card-sticky-post.tpl" post=$post}
        {/foreach}
    </div>
</section>
{/if}
