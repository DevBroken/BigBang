/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * Detecta la zona horaria del navegador y la guarda en la cookie `bb-tz`;
 * PHP la usa para formatear todas las fechas en la zona de cada visitante
 * (ver bootstrap/app.php). Recarga una sola vez por sesión al detectarla
 * o al cambiar (viaje), para que el primer render ya venga correcto.
 */
(function () {
    try {
        var tz = Intl.DateTimeFormat().resolvedOptions().timeZone;
        var m = document.cookie.match(/(?:^|; )bb-tz=([^;]*)/);
        var cur = m ? decodeURIComponent(m[1]) : null;
        if (tz && cur !== tz) {
            document.cookie = 'bb-tz=' + encodeURIComponent(tz) + ';path=/;max-age=31536000;SameSite=Lax';
            if (!sessionStorage.getItem('bb-tz-reloaded')) {
                sessionStorage.setItem('bb-tz-reloaded', '1');
                location.reload();
            }
        }
    } catch (e) { /* Sin JS/zona detectable se usa la zona del servidor. */ }
})();
