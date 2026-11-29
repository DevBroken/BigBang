{extends file="layout/base-layout.tpl"}

{block name=content}
<div class="container container-md container-sm my-3">
    <div class="card">
        <div class="card-header text-center">
            <h1 class="card-title">Términos de Uso</h1>
            <span class="card-subtitle">
                Última actualización: {$smarty.now|date_format:"%d/%m/%Y"}
            </span>
        </div>
        <div class="card-body p-6 pt-0">

            <div class="page-content">
                <h2>1. Aceptación de los Términos</h2>
                <p>Al acceder y utilizar BigBang, aceptas estar sujeto a estos términos de uso. Si no estás de acuerdo con alguna parte de estos términos, no deberías usar nuestra plataforma.</p>

                <h2>2. Descripción del Servicio</h2>
                <p>BigBang es una plataforma social de link-sharing que permite a los usuarios compartir contenido, interactuar con otros miembros y participar en comunidades temáticas.</p>

                <h2>3. Cuentas de Usuario</h2>
                <ul>
                    <li>Debes proporcionar información precisa al registrarte</li>
                    <li>Eres responsable de mantener la seguridad de tu cuenta</li>
                    <li>No compartas tu contraseña con terceros</li>
                    <li>Notifica inmediatamente cualquier uso no autorizado</li>
                    <li>Debes tener al menos 13 años para crear una cuenta</li>
                </ul>

                <h2>4. Contenido del Usuario</h2>
                <p>Eres responsable del contenido que publiques. No está permitido:</p>
                <ul>
                    <li>Contenido ilegal, difamatorio o amenazante</li>
                    <li>Spam o contenido publicitario no solicitado</li>
                    <li>Contenido que infrinja derechos de propiedad intelectual</li>
                    <li>Desnudos, violencia gráfica o contenido sexual explícito</li>
                    <li>Suplantación de identidad</li>
                    <li>Contenido que promueva el autolesionamiento o el suicidio</li>
                </ul>

                <h2>5. Propiedad Intelectual</h2>
                <p>El diseño, logotipos, código fuente y elementos visuales de BigBang son propiedad de sus creadores y están protegidos por leyes de propiedad intelectual. El contenido que publiques sigue siendo tuyo, pero nos concedes una licencia para mostrarlo en la plataforma.</p>

                <h2>6. Moderación</h2>
                <p>Nos reservamos el derecho de:</p>
                <ul>
                    <li>Eliminar contenido que viole estos términos</li>
                    <li>Suspender o eliminar cuentas que infrinjan las normas</li>
                    <li>Moderar comentarios y publicaciones</li>
                    <li>Tomar acciones contra comportamientos abusivos</li>
                </ul>

                <h2>7. Limitación de Responsabilidad</h2>
                <p>BigBang se proporciona "tal cual". No garantizamos que el servicio sea ininterrumpido o libre de errores. No somos responsables del contenido generado por los usuarios.</p>

                <h2>8. Terminación</h2>
                <p>Puedes eliminar tu cuenta en cualquier momento. Nos reservamos el derecho de terminar o suspender tu cuenta si violas estos términos.</p>

                <h2>9. Modificaciones</h2>
                <p>Podemos modificar estos términos ocasionalmente. Te notificaremos cambios importantes. El uso continuado después de cambios constituye aceptación.</p>

                <h2>10. Ley Aplicable</h2>
                <p>Estos términos se rigen por las leyes aplicables. Cualquier disputa será resuelta en los tribunales competentes.</p>

                <h2>11. Contacto</h2>
                <p>Para preguntas sobre estos términos, contáctanos a través de la plataforma.</p>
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
