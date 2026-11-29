{extends file="layout/base-layout.tpl"}

{block name=content}
<div class="container container-md container-sm my-3">
    <div class="card">
        <div class="card-header text-center">
            <h1 class="card-title">Política de Cookies</h1>
            <span class="card-subtitle">
                Última actualización: {$smarty.now|date_format:"%d/%m/%Y"}
            </span>
        </div>
        <div class="card-body p-6 pt-0">

            <div class="page-content">
                <h2>1. ¿Qué son las Cookies?</h2>
                <p>Las cookies son pequeños archivos de texto que se almacenan en tu dispositivo cuando visitas un sitio web. Nos permiten recordar tus preferencias y mejorar tu experiencia de navegación.</p>

                <h2>2. Cookies que Utilizamos</h2>

                <h3>2.1 Cookies Esenciales</h3>
                <p>Estas cookies son necesarias para el funcionamiento de la plataforma y no pueden ser desactivadas:</p>
                <table class="cookies-table">
                    <thead>
                        <tr>
                            <th>Cookie</th>
                            <th>Propósito</th>
                            <th>Duración</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>session</td>
                            <td>Mantiene tu sesión iniciada</td>
                            <td>Sesión</td>
                        </tr>
                        <tr>
                            <td>csrf_token</td>
                            <td>Protección contra CSRF</td>
                            <td>Sesión</td>
                        </tr>
                        <tr>
                            <td>cookies_accepted</td>
                            <td>Recuerda tu preferencia de cookies</td>
                            <td>1 año</td>
                        </tr>
                    </tbody>
                </table>

                <h3>2.2 Cookies de Preferencias</h3>
                <p>Estas cookies nos permiten recordar tus preferencias y configuraciones:</p>
                <table class="cookies-table">
                    <thead>
                        <tr>
                            <th>Cookie</th>
                            <th>Propósito</th>
                            <th>Duración</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>theme</td>
                            <td>Tema visual preferido</td>
                            <td>1 año</td>
                        </tr>
                        <tr style="text-decoration: line-through;text-decoration-style: wavy;">
                            <td>language</td>
                            <td>Idioma preferido</td>
                            <td>1 año</td>
                        </tr>
                    </tbody>
                </table>

                <h2>3. Cookies de Terceros</h2>
                <p>Actualmente no utilizamos cookies de terceros en nuestra plataforma.</p>

                <h2>4. Gestionar tus Cookies</h2>
                <p>Puedes controlar y eliminar cookies a través de la configuración de tu navegador. Ten en cuenta que desactivar ciertas cookies puede afectar la funcionalidad de la plataforma.</p>
                <ul>
                    <li><strong>Chrome:</strong> Configuración → Privacidad y seguridad → Cookies</li>
                    <li><strong>Firefox:</strong> Preferencias → Privacidad y seguridad → Cookies</li>
                    <li><strong>Safari:</strong> Preferencias → Privacidad → Cookies</li>
                    <li><strong>Edge:</strong> Configuración → Cookies y permisos</li>
                </ul>

                <h2>5. Cambios en esta Política</h2>
                <p>Podemos actualizar esta política de cookies ocasionalmente. Cualquier cambio será publicado en esta página.</p>

                <h2>6. Contacto</h2>
                <p>Si tienes preguntas sobre nuestra uso de cookies, puedes contactarnos a través de la plataforma.</p>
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
.page-content h3 {
    font-size: var(--font-size-md);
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
.cookies-table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: var(--spacing-md);
    font-size: var(--font-size-sm);
}
.cookies-table th,
.cookies-table td {
    padding: var(--spacing-sm) var(--spacing-md);
    text-align: left;
    border-bottom: 1px solid var(--color-border);
}
.cookies-table th {
    font-weight: 600;
    color: var(--color-text);
    background: var(--color-surface);
}
.cookies-table td {
    color: var(--color-text-secondary);
}
</style>
{/block}
