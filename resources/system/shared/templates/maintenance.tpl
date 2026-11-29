<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mantenimiento - {$site_name|default:'BigBang'}</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f8f9fa;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1rem;
            color: #1a1a1a;
        }
        .maintenance-container {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            width: 100%;
            max-width: 480px;
            padding: 3rem 2rem;
            text-align: center;
        }
        .maintenance-icon {
            width: 64px;
            height: 64px;
            border-radius: 50%;
            background: #fffbeb;
            border: 1px solid #fde68a;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1.5rem;
        }
        .maintenance-icon svg {
            width: 32px;
            height: 32px;
            color: #d97706;
        }
        h1 {
            font-size: 1.25rem;
            font-weight: 600;
            color: #111827;
            margin-bottom: 0.75rem;
        }
        .maintenance-message {
            color: #6b7280;
            line-height: 1.6;
            margin-bottom: 2rem;
            font-size: 0.9375rem;
        }
        .btn-login {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.625rem 1.25rem;
            border-radius: 6px;
            font-weight: 500;
            font-size: 0.9375rem;
            cursor: pointer;
            transition: all 0.15s ease;
            border: 1px solid transparent;
            text-decoration: none;
            font-family: inherit;
            background: #111827;
            color: #fff;
            border-color: #111827;
        }
        .btn-login:hover {
            background: #1f2937;
        }
    </style>
</head>
<body>
    <div class="maintenance-container">
        <div class="maintenance-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path>
            </svg>
        </div>
        <h1>En mantenimiento</h1>
        <p class="maintenance-message">{$maintenance_message|default:'El sitio está en mantenimiento. Vuelve más tarde.'}</p>
        <a href="/login" class="btn-login">Iniciar Sesión</a>
    </div>
</body>
</html>
