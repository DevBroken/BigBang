{extends file="layout.tpl"}

{block name=content}
<div class="info-box">
    <div class="info-box-title">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M9 11l3 3L22 4"></path>
            <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
        </svg>
        Verificación de Requisitos
    </div>
    <p style="font-size: 0.9rem; color: #0369a1;">Todos los requisitos obligatorios deben pasar para continuar.</p>
</div>

<div style="margin-bottom: 1.5rem;">
    {foreach from=$requirements item=req}
        <div class="requirement {if $req.passed}passed{else}failed{/if}">
            <span class="requirement-name">{$req.name}</span>
            <span class="requirement-status {if $req.passed}passed{else}failed{/if}">
                {if $req.passed}
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
                    OK
                {else}
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                    {$req.message}
                {/if}
            </span>
        </div>
    {/foreach}
</div>

<div style="text-align: center; margin-top: 1rem;">
    <p style="font-size: 0.9rem; color: #666;">
        {if $allPassed}
            <strong style="color: #16a34a;"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg> Todos los requisitos cumplidos</strong>
        {else}
            <strong style="color: #dc2626;"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg> Corrige los errores antes de continuar</strong>
        {/if}
    </p>
</div>
{/block}

{block name=form_fields}{/block}