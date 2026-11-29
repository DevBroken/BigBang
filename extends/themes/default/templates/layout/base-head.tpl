<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<!-- SEO Base -->
<title>{$title|default:'BigBang'}</title>
<meta name="description" content="{$meta_description|default:'BigBang - Tu red social de link-sharing favorita'}">
<meta property="og:title" content="{$title|default:'BigBang'}">
<meta property="og:description" content="{$meta_description|default:'BigBang - Tu red social de link-sharing favorita'}">
<meta property="og:type" content="{$_type|default:'website'}">
<meta property="og:url" content="{$_url|default:$canonical_url|default:$site_url}">
<meta property="og:image" content="{$_image|default:'./assets/images/social.png'}">
<meta property="og:site_name" content="{$site_name|default:'BigBang'}">
<meta name="twitter:card" content="{$twitter_card|default:'summary_large_image'}">
<meta name="twitter:title" content="{$title|default:'BigBang'}">
<meta name="twitter:description" content="{$meta_description|default:'BigBang - Tu red social de link-sharing favorita'}">
<meta name="twitter:image" content="{$_image|default:'./assets/images/social.png'}">
<meta name="csrf-token" content="{$csrf_token|default:''|escape:'html'}">
{block name=meta_robots}<meta name="robots" content="{$meta_robots|default:'index,follow'}">{/block}
<link rel="canonical" href="{$_url|default:$canonical_url|default:$site_url}">
{assets favicons=["favicon.ico","favicon.png"]}
{preload fonts=["Inter.woff","Inter.woff2","lucide.woff","lucide.woff2"]}
{literal}<script>try{var t=localStorage.getItem('bigbang-theme');if(t)document.documentElement.setAttribute('data-theme',t)}catch(e){}</script>{/literal}
{styles files=["theme.css","fonts.css","lucide.css","dev.plugins.css","{$currentPage|default:'home'}.css"] cache=true}
{scripts files=["plugins/modal.js","plugins/notifications-live.js","theme.js","{$currentPage|default:'home'}.js"] defer=true module=true cache=true}
{block name=json_ld}<!-- JSON-LD Structured Data -->{/block}
{block name=head_extra}{/block}
{if $google_analytics_id|default:''}
<!-- Google Analytics -->
{literal}<script async src="https://www.googletagmanager.com/gtag/js?id={/literal}{$google_analytics_id}{literal}"></script>
<script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    gtag('js', new Date());
    gtag('config', '{/literal}{$google_analytics_id}{literal}');
</script>{/literal}
{/if}
{foreach from=$verification_tags item=verification_tag}
<meta name="{$verification_tag.name|escape:'html'}" content="{$verification_tag.content|escape:'html'}">
{/foreach}