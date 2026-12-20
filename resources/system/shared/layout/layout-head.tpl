<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="description" content="{$meta_description|default:'BigBang - Tu red social de link-sharing favorita'}">
<title>{$title|default:'BigBang'}</title>
<meta name="csrf-token" content="{$csrf_token|default:''|escape:'html'}">
{* Punto de extensión: las extensiones activas pueden aportar etiquetas de head. *}
{do_action hook='head_meta'}
{preload fonts=["Inter.woff2","material-symbols-outlined.woff2"]}
{block name=head_extra}
{assets favicons=["favicon.ico","favicon.png"]}
{styles files=["fonts.css","system.css","dev.plugins.css","{$currentPage}.css"]}
{components files=["avatar.css","buttons.css","forms.css","card.css","alert.css","navbar.css"]}
{scripts files=["timezone-detect.js","dev.bundle.js","plugins/modal.js","{$currentPage}.js"] defer=true module=true}
{* /api/notifications/latest requiere sesión: no cargar el polling para invitados. *}
{if !empty($user)}
{scripts files=["plugins/notifications-live.js"] defer=true module=true}
{/if}
{/block}
