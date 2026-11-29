{extends file="layout.tpl"}

{block name=content}
<div class="finish-content">
    <div class="finish-icon">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
            <polyline points="22 4 12 14.01 9 11.01"></polyline>
        </svg>
    </div>
    <h1 class="finish-title">¡Instalación Completada!</h1>
    <p class="finish-text">
        BigBang se ha instalado correctamente. Las tablas de la base de datos han sido creadas, 
        el archivo de configuración <code>.env</code> escrito y la cuenta de administrador creada.
    </p>
    
    <div class="finish-links">
        <a href="{$siteUrl}/login" class="btn btn-primary">Iniciar Sesión →</a>
        <a href="{$siteUrl}" class="btn btn-secondary">Ver Sitio</a>
    </div>
    
    <div class="alert alert-warning" style="text-align: left;margin-top: 1rem;">
        <strong>Importante</strong>
        <ul>
            <li>Elimina o protege el directorio <code>install/</code></li>
            <li>Guarda las credenciales del administrador en un lugar seguro</li>
            <li>Configura HTTPS en producción</li>
            <li>Revisa los permisos del directorio <code>storage/</code></li>
        </ul>
    </div>
</div>
{/block}