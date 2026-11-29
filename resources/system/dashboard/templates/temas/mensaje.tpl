{extends file="base-layout-dashboard.tpl"}

{block name=content}
<div class="admin-header">
    <h1>{$title|default:'Tema'}</h1>
    <p>{$mensaje|default:''}</p>
</div>

<div class="mt-6">
    {include file="buttons.tpl" type="primary" href="/admin/temas" icon="arrow-left" text="Volver a Temas"}
</div>
{/block}