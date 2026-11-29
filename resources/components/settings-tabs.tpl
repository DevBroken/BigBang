{*
  * Settings Tabs Component
  * Usa class variables en lugar de data attributes para mantener simplicity.
  * Usage:
  *   {include file="components/settings-tabs.tpl" tabs=["General","Registro","Seguridad","Puntos","Home","Mantenimiento"] active="General"}
  *}
<div class="settings-tabs" role="tablist" aria-label="Opciones de configuración">
    {foreach $tabs as $tab}
        <button type="button"
                class="settings-tab{if $tab == $active} active{/if}"
                role="tab"
                aria-selected="{if $tab == $active}true{else}false{/if}"
                aria-controls="settings-tab-content-{$tab|lower}"
                id="settings-tab-{$tab|lower}">
            {$tab}
        </button>
    {/foreach}
</div>

{foreach $tabs as $tab}
    <div class="settings-tab-panel" id="settings-tab-content-{$tab|lower}" role="tabpanel" aria-labelledby="settings-tab-{$tab|lower}" style="display: none;">
        {$smarty.capture.{$tab|lower}_content}
    </div>
{/foreach}
