<footer class="footer content-below-fold">
    <div class="container">
        <div class="footer-content">
            <div class="footer-brand">
                <a href="/" class="footer-logo">BigBang</a>
                <p class="footer-description">Tu red social de link-sharing favorita.</p>
            </div>

            <div class="footer-links">
                <div class="footer-section">
                    <h4 class="footer-title">Navegación</h4>
                    <ul class="footer-list">
                        <li><a href="/">Inicio</a></li>
                        <li><a href="/posts">Posts</a></li>
                        <li><a href="/categories">Categorías</a></li>
                    </ul>
                </div>

                <div class="footer-section">
                    <h4 class="footer-title">Cuenta</h4>
                    <ul class="footer-list">
                        <li><a href="/login">Iniciar Sesión</a></li>
                        <li><a href="/register">Registrarse</a></li>
                        <li><a href="/forgot-password">Recuperar Contraseña</a></li>
                    </ul>
                </div>

                <div class="footer-section">
                    <h4 class="footer-title">Legal</h4>
                    <ul class="footer-list">
                        <li><a href="/terms">Términos de Uso</a></li>
                        <li><a href="/privacy">Política de Privacidad</a></li>
                        <li><a href="/cookies">Política de Cookies</a></li>
                        {* Las páginas instalables aportan sus enlaces desde el hook footer_links *}
                        {do_action hook='footer_links'}
                    </ul>
                </div>
            </div>
        </div>

        <div class="footer-bottom">
            <p>&copy; {$smarty.now|date_format:"%Y"} BigBang. Todos los derechos reservados.</p>
        </div>
    </div>
</footer>