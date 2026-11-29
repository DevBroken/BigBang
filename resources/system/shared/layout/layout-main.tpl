<!DOCTYPE html>
<html lang="es">
<head>
{include file="layout/layout-head.tpl"}{block name=head}{/block}
</head>
<body class="layout-body">
    <div class="auth-logo mt-4">
        <a href="/" title="{$title|default:'BigBang'}" rel="internal">
            <div class="avatar avatar-64 avatar-guest">
                <img src="/assets/images/brand/Logo-64.webp" alt="{$title|default:'BigBang'}" class="avatar-img">
            </div>
        </a>
    </div>
    {block name=body}
        <main class="layout-main">
            {block name=content}{/block}
        </main>
    {/block}
</body>
</html>
