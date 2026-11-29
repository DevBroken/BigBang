{extends file="base-layout-dashboard.tpl"}

{block name=content}
<div class="admin-header">
    <h1>{$title|default:'Extensión'}</h1>
</div>

<div class="card">
    <div class="card-body">
        {* Cada extensión registra su contenido en admin_page_{slug}. *}
        {do_action hook="admin_page_{$slug}"}
    </div>
</div>
{/block}
