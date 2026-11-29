<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

use App\Auth\AuthService;
use App\Auth\Session;
use App\Database\Drivers\MySQLDriver;
use App\Database\Drivers\PostgreSQLDriver;
use App\Support\Csrf;
use App\Support\UpgradeService;

define('BASE_PATH', __DIR__);

require BASE_PATH . '/vendor/autoload.php';
require BASE_PATH . '/app/Core/hooks.php';

if (!file_exists(BASE_PATH . '/.env') || !file_exists(BASE_PATH . '/storage/.installed')) {
    header('Location: /install');
    exit;
}

$dotenv = Dotenv\Dotenv::createImmutable(BASE_PATH);
$dotenv->load();
$dotenv->required(['APP_KEY', 'DB_HOST', 'DB_DATABASE', 'DB_USERNAME']);

$container = require BASE_PATH . '/bootstrap/app.php';
App\Database\DB::setContainer($container);

$session = $container->get(Session::class);
$session->start();

$auth = $container->get(AuthService::class);
if (!$auth->isLoggedIn() || $auth->user()->role !== 'admin') {
    header('Location: /login');
    exit;
}

$csrf = $container->get(Csrf::class);
$upgrade = new UpgradeService();
$lockPath = BASE_PATH . '/storage/.upgrade.lock';
$backupDir = BASE_PATH . '/storage/backups';

$dbConfig = [
    'driver' => $_ENV['DB_DRIVER'] ?? 'mysql',
    'host' => $_ENV['DB_HOST'] ?? 'localhost',
    'port' => (int) ($_ENV['DB_PORT'] ?? 3306),
    'database' => $_ENV['DB_DATABASE'] ?? '',
    'username' => $_ENV['DB_USERNAME'] ?? '',
    'prefix' => $_ENV['DB_TABLE_PREFIX'] ?? '',
    'charset' => $_ENV['DB_CHARSET'] ?? 'utf8mb4',
];

$error = '';
$notice = '';
$result = null;
$mode = 'migrate';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mode = ($_POST['mode'] ?? 'migrate') === 'reset' ? 'reset' : 'migrate';

    if (!isset($_SESSION['upgrade_attempts'])) {
        $_SESSION['upgrade_attempts'] = 0;
    }

    if (!$csrf->validate((string) ($_POST['_token'] ?? ''))) {
        $error = 'Token CSRF inválido. Recarga la página e inténtalo de nuevo.';
    } elseif ($_SESSION['upgrade_attempts'] >= 5) {
        $error = 'Demasiados intentos. Cierra sesión y vuelve a entrar.';
    } elseif ($mode === 'reset' && ($_POST['confirm'] ?? '') !== 'REINICIAR') {
        $error = 'Debes escribir REINICIAR para confirmar el borrado.';
    } elseif (is_file($lockPath) && time() - filemtime($lockPath) < 600) {
        $error = 'Ya hay una actualización en curso. Espera unos minutos.';
    } else {
        $_SESSION['upgrade_attempts'] = ($_SESSION['upgrade_attempts'] ?? 0) + 1;
        $password = (string) ($_POST['db_password'] ?? '');
        if ($password === '') {
            $error = 'Debes ingresar la contraseña de la base de datos.';
        } else {
            $driverClass = $dbConfig['driver'] === 'pgsql' ? PostgreSQLDriver::class : MySQLDriver::class;
            try {
                $db = new $driverClass($dbConfig + ['password' => $password]);
                $db->connect();
                file_put_contents($lockPath, date('c'));

                if ($mode === 'migrate') {
                    $applied = $upgrade->runPending($db);
                    $result = 'Migraciones aplicadas: ' . ($applied === [] ? 'ninguna (todo estaba al día)' : implode(', ', $applied));
                    $_SESSION['upgrade_attempts'] = 0;
                } else {
                    if (!is_dir($backupDir)) {
                        mkdir($backupDir, 0755, true);
                    }
                    $backup = $upgrade->createBackup($db, $backupDir . '/backup-' . date('Ymd-His') . '.sql');
                    $reset = $upgrade->resetKeepFirstUser($db);
                    $applied = $upgrade->runPending($db);
                    $result = 'Datos reiniciados. Usuario conservado: #' . $reset['kept_user_id']
                        . '. Migraciones nuevas aplicadas: ' . (count($applied))
                        . '. Backup: ' . basename($backup);
                    $_SESSION['upgrade_attempts'] = 0;
                }
                $notice = $result;
            } catch (\Throwable $e) {
                $error = 'Error: ' . $e->getMessage();
            } finally {
                if (is_file($lockPath)) {
                    unlink($lockPath);
                }
            }
        }
    }
}

$pending = [];
try {
    $readDb = $container->get(\App\Database\DatabaseInterface::class);
    $pending = $upgrade->pending($readDb);
} catch (\Throwable $e) {
    $error = $error ?: 'No se pudo consultar el estado de las migraciones: ' . $e->getMessage();
}

$token = $csrf->generate();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Actualizar BigBang</title>
<style>
  body { font-family: system-ui, sans-serif; background: #0d1117; color: #e6edf3; margin: 0; padding: 2rem; }
  main { max-width: 760px; margin: 0 auto; background: #161b22; border: 1px solid #30363d; border-radius: 10px; padding: 2rem; }
  h1 { margin-top: 0; font-size: 1.5rem; }
  label { display: block; margin: 1rem 0 .4rem; font-weight: 600; }
  input[type=password], input[type=text] { width: 100%; box-sizing: border-box; padding: .7rem; background: #0d1117; color: #e6edf3; border: 1px solid #30363d; border-radius: 6px; }
  .radio { display: flex; gap: .6rem; align-items: flex-start; margin: .6rem 0; }
  .radio input { margin-top: .2rem; }
  button { margin-top: 1.2rem; padding: .7rem 1.2rem; border: 0; border-radius: 6px; background: #238636; color: #fff; font-weight: 700; cursor: pointer; }
  button.danger { background: #da3633; }
  .alert { padding: .8rem 1rem; border-radius: 6px; margin: 1rem 0; }
  .alert-error { background: #4d1f22; color: #ffb3b8; }
  .alert-ok { background: #163b23; color: #8ee6a6; }
  code { background: #0d1117; padding: .1rem .35rem; border-radius: 4px; }
  ul { line-height: 1.7; }
  a { color: #58a6ff; }
</style>
</head>
<body>
<main>
  <h1>Actualizar BigBang</h1>
  <p>Herramienta para hostings sin SSH. Requiere sesión de administrador y la contraseña real de la base de datos.</p>

  <?php if ($error !== ''): ?><div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES) ?></div><?php endif; ?>
  <?php if ($notice !== ''): ?><div class="alert alert-ok"><?= htmlspecialchars($notice, ENT_QUOTES) ?></div><?php endif; ?>

  <h2>Migraciones pendientes</h2>
  <?php if ($pending === []): ?>
    <p>No hay migraciones pendientes.</p>
  <?php else: ?>
    <ul><?php foreach ($pending as $name): ?><li><code><?= htmlspecialchars($name, ENT_QUOTES) ?></code></li><?php endforeach; ?></ul>
  <?php endif; ?>

  <form method="post">
    <input type="hidden" name="_token" value="<?= htmlspecialchars($token, ENT_QUOTES) ?>">

    <label for="db_password">Contraseña de la base de datos</label>
    <input type="password" id="db_password" name="db_password" required autocomplete="off"
           placeholder="Contraseña de <?= htmlspecialchars($dbConfig['username'], ENT_QUOTES) ?>">

    <label><input type="radio" name="mode" value="migrate" <?= $mode === 'migrate' ? 'checked' : '' ?>>
      Aplicar migraciones pendientes (seguro)</label>

    <label><input type="radio" name="mode" value="reset" <?= $mode === 'reset' ? 'checked' : '' ?>>
      Reiniciar datos conservando solo el primer usuario (destructivo)</label>

    <label for="confirm">Confirmación para el modo destructivo</label>
    <input type="text" id="confirm" name="confirm" placeholder="Escribe REINICIAR">
    <small>Se creará un backup en <code>storage/backups/</code> antes de borrar cualquier dato.</small>

    <button type="submit">Ejecutar</button>
  </form>

  <p><a href="/admin">Volver al panel</a></p>
</main>
</body>
</html>
