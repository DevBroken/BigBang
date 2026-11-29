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
{scripts files=["dev.bundle.js","plugins/modal.js","plugins/notifications-live.js","{$currentPage}.js"] defer=true module=true}
{/block}
