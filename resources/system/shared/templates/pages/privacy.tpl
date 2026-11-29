{extends file="layout/base-layout.tpl"}

{block name=content}
<div class="container container-md container-sm my-3">
    <div class="card">
        <div class="card-header text-center">
            <h1 class="card-title">Política de Privacidad</h1>
            <span class="card-subtitle">
                Última actualización: {$smarty.now|date_format:"%d/%m/%Y"}
            </span>
        </div>
        <div class="card-body p-6 pt-0">
            <div class="page-content">
                <h2>1. Información que Recopilamos</h2>
                <p>Recopilación de información personal cuando te registras en nuestra plataforma, incluyendo:</p>
                <ul>
                    <li>Nombre de usuario y dirección de email</li>
                    <li>Contraseña (almacenada de forma cifrada)</li>
                    <li>Dirección IP de registro y acceso</li>
                    <li>Contenido que publiques (posts, comentarios)</li>
                </ul>

                <h2>2. Cómo Usamos tu Información</h2>
                <p>Utilizamos tu información para:</p>
                <ul>
                    <li>Proporcionar y mantener nuestro servicio</li>
                    <li>Personalizar tu experiencia</li>
                    <li>Comunicarte sobre cambios o actualizaciones</li>
                    <li>Prevenir actividades fraudulentas o abusivas</li>
                </ul>

                <h2>3. Cookies</h2>
                <p>Utilizamos cookies y tecnologías similares para:</p>
                <ul>
                    <li>Mantener tu sesión iniciada</li>
                    <li>Recordar tus preferencias</li>
                    <li>Analizar el uso de la plataforma</li>
                    <li>Mejorar la seguridad</li>
                </ul>

                <h2>4. Compartir con Terceros</h2>
                <p>No vendemos, comercializamos ni transferimos tu información personal a terceros sin tu consentimiento, excepto cuando sea requerido por ley.</p>

                <h2>5. Seguridad de Datos</h2>
                <p>Implementamos medidas de seguridad técnicas y organizativas para proteger tu información personal contra acceso no autorizado, alteración o destrucción.</p>

                <h2>6. Tus Derechos</h2>
                <p>Tienes derecho a:</p>
                <ul>
                    <li>Acceder a tu información personal</li>
                    <li>Rectificar datos inexactos</li>
                    <li>Solicitar la eliminación de tus datos</li>
                    <li>Portabilidad de datos</li>
                    <li>Oponerte al tratamiento de tus datos</li>
                </ul>

                <h2>7. Retención de Datos</h2>
                <p>Conservamos tu información personal solo durante el tiempo necesario para los fines establecidos en esta política.</p>

                <h2>8. Cambios en esta Política</h2>
                <p>Podemos actualizar esta política de privacidad periódicamente. Te notificaremos cambios significativos publicando la nueva política en esta página.</p>

                <h2>9. Contacto</h2>
                <p>Si tienes preguntas sobre esta política de privacidad, puedes contactarnos a través de la plataforma.</p>
            </div>
        </div>
    </div>
</div>

<style>
.page-content h2 {
    font-size: var(--font-size-lg);
    font-weight: 600;
    color: var(--color-text);
    margin-block: var(--spacing-sm);
}
.page-content p {
    color: var(--color-text-secondary);
    margin-bottom: var(--spacing-md);
    line-height: 1.7;
}
.page-content ul {
    margin-bottom: var(--spacing-md);
    padding-left: var(--spacing-2xl);
}
.page-content li {
    color: var(--color-text-secondary);
    margin-bottom: var(--spacing-xs);
    line-height: 1.6;
}
</style>
{/block}
