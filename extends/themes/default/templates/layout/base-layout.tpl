<!DOCTYPE html>
<html lang="es">
<head>
{include file="layout/base-head.tpl"}
</head>
<body>
    <a class="skip-link" href="#main-content">Saltar al contenido principal</a>
    {block name=body}
        {include file="layout/header.tpl"}
        <main class="main-content" id="main-content" tabindex="-1">
            <div class="container">
                {block name=content}{/block}
            </div>
        </main>
        {include file="layout/footer.tpl"}
    {/block}
</body>
</html>