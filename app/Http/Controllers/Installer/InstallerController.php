<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Http\Controllers\Installer
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Http\Controllers\Installer;

use App\Http\Request;
use App\Http\Response;
use App\Database\DatabaseInterface;
use App\Auth\Password;
use App\Auth\Session;
use App\Repository\MemberRepository;
use App\Domain\Services\MediaService;
use App\Support\IP;
use App\Support\Csrf;
use App\Support\InstallToken;

final class InstallerController
{
    private const STEPS = [
        'welcome' => 'Bienvenida',
        'requirements' => 'Requisitos',
        'database' => 'Base de Datos',
        'site' => 'Datos del Sitio',
        'admin' => 'Administrador',
        'finish' => 'Finalizar',
    ];

    private Csrf $csrf;
    private Session $session;
    private Response $response;
    private InstallToken $installToken;

    public function __construct(Csrf $csrf, Session $session)
    {
        $this->csrf = $csrf;
        $this->session = $session;
        $this->session->start();
        $this->installToken = InstallToken::default();
    }

    public function index(Request $request, Response $response): void
    {
        $this->response = $response;
        
        if ($this->isInstalled()) {
            $response->redirect('/');
            return;
        }

        $step = $request->input('step', 'welcome');
        if ($this->installToken->required() && !$this->isAuthorized()) {
            $step = 'welcome';
        }
        $this->renderStep($step);
    }

    public function process(Request $request, Response $response): void
    {
        $this->response = $response;

        if (!$this->csrf->validate((string) $request->input('_token', ''))) {
            $this->renderStep($request->input('step', 'welcome'), [
                'errors' => ['Token CSRF inválido. Recarga la página e inténtalo de nuevo.'],
            ]);
            return;
        }

        if ($this->isInstalled()) {
            $response->redirect('/');
            return;
        }

        $step = $request->input('step', 'welcome');

        if ($this->installToken->required() && $step !== 'welcome' && !$this->isAuthorized()) {
            $this->renderStep('welcome', [
                'errors' => ['Ingresá el token de instalación para continuar.'],
            ]);
            return;
        }

        switch ($step) {
            case 'welcome':
                $this->processWelcome($request);
                break;
            case 'requirements':
                $this->processRequirements();
                break;
            case 'database':
                $this->processDatabase($request);
                break;
            case 'site':
                $this->processSite($request);
                break;
            case 'admin':
                $this->processAdmin($request);
                break;
            default:
                $response->redirect('/install?step=welcome');
        }
    }

    private function renderStep(string $step, array $data = []): void
    {
        if (!isset(self::STEPS[$step])) {
            $step = 'welcome';
        }

        $stepOrder = array_keys(self::STEPS);
        $currentIndex = array_search($step, $stepOrder);
        $prevStep = $currentIndex > 0 ? $stepOrder[$currentIndex - 1] : null;
        
        $baseData = [
            'step' => $step,
            'stepTitle' => self::STEPS[$step],
            'steps' => self::STEPS,
            'currentIndex' => $currentIndex,
            'prevStep' => $prevStep,
            'totalSteps' => count(self::STEPS) - 1,
            'csrf' => $this->csrf->generate(),
            'install_token_required' => $this->installToken->required(),
        ];
        
        // Add step-specific data
        $stepData = [];
        if ($step === 'requirements') {
            $stepData = $this->getRequirements();
        } elseif ($step === 'welcome') {
            $licensePath = BASE_PATH . '/LICENSE';
            $stepData['licenseText'] = file_exists($licensePath) 
                ? file_get_contents($licensePath) 
                : 'Licencia MIT - Ver archivo LICENSE en el repositorio';
        } elseif ($step === 'site') {
            // Auto-detect URL from current request
            $stepData['detected_url'] = $this->detectSiteUrl();
        }
        
        // Inject $old from session if not provided (preserves form values on back navigation)
        if (!isset($data['old'])) {
            if ($step === 'database') {
                $data['old'] = $_SESSION['install_db'] ?? [];
            } elseif ($step === 'site') {
                $data['old'] = $_SESSION['install_site'] ?? [];
            } elseif ($step === 'admin') {
                $data['old'] = $_SESSION['install_admin'] ?? [];
            }
        }
        
        $data = array_merge($baseData, $stepData, $data);
        
        $this->response->html($step, $data);
    }

    /**
     * Auto-detect site URL from the current request
     */
    private function detectSiteUrl(): string
    {
        $scheme = 'http';
        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            $scheme = 'https';
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
            $scheme = 'https';
        }

        $host = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost';
        // Strip port if default
        $host = preg_replace('/:(80|443)$/', '', $host);

        return $scheme . '://' . $host;
    }

    private function getRequirements(): array
    {
        $requirements = [];
        
        // PHP version
        $phpVersion = PHP_VERSION;
        $phpOk = version_compare($phpVersion, '8.3.0', '>=');
        $requirements[] = [
            'name' => 'PHP >= 8.3',
            'passed' => $phpOk,
            'message' => $phpOk ? "PHP $phpVersion" : "PHP $phpVersion (requiere 8.3+)",
        ];

        // Extensions
        $extensions = ['pdo', 'pdo_mysql', 'mbstring', 'json', 'openssl', 'session'];
        foreach ($extensions as $ext) {
            $loaded = extension_loaded($ext);
            $requirements[] = [
                'name' => "Extensión $ext",
                'passed' => $loaded,
                'message' => $loaded ? 'Cargada' : 'No instalada',
            ];
        }

        // Writable directories
        $dirs = ['storage', 'storage/cache', 'storage/logs'];
        foreach ($dirs as $dir) {
            $path = BASE_PATH . '/' . $dir;
            $writable = is_dir($path) && is_writable($path);
            $requirements[] = [
                'name' => "Directorio $dir escribible",
                'passed' => $writable,
                'message' => $writable ? 'OK' : 'No escribible o no existe',
            ];
        }

        // .env writable
        $envWritable = is_writable(BASE_PATH . '/.env') || !file_exists(BASE_PATH . '/.env');
        $requirements[] = [
            'name' => 'Archivo .env escribible',
            'passed' => $envWritable,
            'message' => $envWritable ? 'OK' : 'No escribible',
        ];

        $allPassed = true;
        foreach ($requirements as $req) {
            if (!$req['passed']) {
                $allPassed = false;
                break;
            }
        }

        return [
            'requirements' => $requirements,
            'allPassed' => $allPassed,
        ];
    }

    private function isInstalled(): bool
    {
        return file_exists(BASE_PATH . '/.env') && 
               file_exists(BASE_PATH . '/storage/.installed');
    }

    private function isAuthorized(): bool
    {
        return $this->session->get('install_authorized', false) === true;
    }

    private function processWelcome(Request $request): void
    {
        if ($this->installToken->required()) {
            if (!$this->installToken->isValid((string) $request->input('install_token', ''))) {
                $this->renderStep('welcome', ['errors' => ['Token de instalación no válido.']]);
                return;
            }
            $this->session->set('install_authorized', true);
        }

        if ($request->input('agree_license') !== '1') {
            $this->renderStep('welcome', ['errors' => ['Debes aceptar la licencia para continuar']]);
            return;
        }
        $this->response->redirect('/install?step=requirements');
    }

    private function processRequirements(): void
    {
        $requirements = $this->getRequirements();
        $allPassed = $requirements['allPassed'] ?? false;
        
        if ($allPassed) {
            $this->response->redirect('/install?step=database');
            return;
        }
        
        $this->renderStep('requirements', $requirements);
    }

    private function processDatabase(Request $request): void
    {
        $errors = [];

        //var_dump($_POST, $request->input('db_user', ''));
        $driver = $request->input('db_driver', 'mysql');
        $host = trim($request->input('db_host', ''));
        $port = (int) $request->input('db_port', $driver === 'mysql' ? 3306 : 5432);
        $database = trim($request->input('db_name', ''));
        $username = trim($request->input('db_user', ''));
        $password = $request->input('db_pass', '');
        $prefix = trim($request->input('db_prefix', 'bb_'));
        $charset = $driver === 'mysql' ? 'utf8mb4' : 'utf8';

        if (empty($host)) $errors[] = 'Host de base de datos requerido';
        if (empty($database)) $errors[] = 'Nombre de base de datos requerido';
        if (empty($username)) $errors[] = 'Usuario de base de datos requerido';
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $prefix)) {
            $errors[] = 'Prefijo solo puede contener letras, números y guiones bajos';
        }

        if (!empty($errors)) {
            $this->renderStep('database', ['errors' => $errors, 'old' => $request->all()]);
            return;
        }

        // Test connection
        try {
            $dsn = $driver === 'mysql'
                ? "mysql:host={$host};port={$port};dbname={$database};charset={$charset}"
                : "pgsql:host={$host};port={$port};dbname={$database}";
            
            $pdo = new \PDO($dsn, $username, $password, [
                \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
                \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
            ]);
            
            // Store in session
            $_SESSION['install_db'] = compact('driver', 'host', 'port', 'database', 'username', 'password', 'prefix', 'charset');
            
            $this->response->redirect('/install?step=site');
        } catch (\PDOException $e) {
            $this->renderStep('database', [
                'errors' => ['Error de conexión: ' . $e->getMessage()],
                'old' => $request->all()
            ]);
        }
    }

    private function processSite(Request $request): void
    {
        $errors = [];

        $title = trim($request->input('site_title', ''));
        $slogan = trim($request->input('site_slogan', ''));
        $url = rtrim(trim($request->input('site_url', '')), '/');
        $email = trim($request->input('site_email', ''));
        $captchaProvider = $request->input('captcha_provider', 'none');
        $captchaSiteKey = trim($request->input('captcha_site_key', ''));
        $captchaSecretKey = trim($request->input('captcha_secret_key', ''));

        if (empty($title)) $errors[] = 'Título del sitio requerido';
        if (empty($url) || !filter_var($url, FILTER_VALIDATE_URL)) $errors[] = 'URL del sitio inválida';
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email del sitio inválido';
        
        if ($captchaProvider !== 'none') {
            if (empty($captchaSiteKey)) $errors[] = 'Site Key del captcha requerida';
            if (empty($captchaSecretKey)) $errors[] = 'Secret Key del captcha requerida';
        }

        if (!empty($errors)) {
            $this->renderStep('site', ['errors' => $errors, 'old' => $request->all()]);
            return;
        }

        $_SESSION['install_site'] = compact(
            'title', 'slogan', 'url', 'email', 
            'captchaProvider', 'captchaSiteKey', 'captchaSecretKey'
        );

        $this->response->redirect('/install?step=admin');
    }

    private function processAdmin(Request $request): void
    {
        $errors = [];

        $username = trim($request->input('admin_username', ''));
        $email = trim($request->input('admin_email', ''));
        $password = $request->input('admin_password', '');
        $passwordConfirm = $request->input('admin_password_confirm', '');

        if (strlen($username) < 3) $errors[] = 'Usuario mínimo 3 caracteres';
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) $errors[] = 'Usuario solo letras, números y _';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email inválido';
        if (strlen($password) < 8) $errors[] = 'Contraseña mínimo 8 caracteres';
        if ($password !== $passwordConfirm) $errors[] = 'Las contraseñas no coinciden';

        if (!empty($errors)) {
            $this->renderStep('admin', ['errors' => $errors, 'old' => $request->all()]);
            return;
        }

        $this->completeInstallation($request);
    }

    private function completeInstallation(Request $request): void
    {
        $dbConfig = $_SESSION['install_db'] ?? [
            'driver' => $request->input('db_driver', 'mysql'),
            'host' => $request->input('db_host', 'localhost'),
            'port' => (int) $request->input('db_port', 3306),
            'database' => $request->input('db_name', ''),
            'username' => $request->input('db_user', 'root'),
            'password' => $request->input('db_pass', ''),
            'prefix' => $request->input('db_prefix', 'bb_'),
            'charset' => $request->input('db_charset', 'utf8mb4'),
        ];

        $siteConfig = $_SESSION['install_site'] ?? [
            'title' => $request->input('site_title', 'BigBang'),
            'slogan' => $request->input('site_slogan', 'Tu comunidad de link-sharing'),
            'url' => rtrim($request->input('site_url', 'http://localhost'), '/'),
            'email' => $request->input('site_email', ''),
            'captchaProvider' => $request->input('captcha_provider', 'none'),
            'captchaSiteKey' => $request->input('captcha_site_key', ''),
            'captchaSecretKey' => $request->input('captcha_secret_key', ''),
        ];

        $adminConfig = [
            'username' => $request->input('admin_username', ''),
            'email' => $request->input('admin_email', ''),
            'password' => $request->input('admin_password', ''),
        ];

        try {
            // Write .env
            $this->writeEnvFile($dbConfig, $siteConfig);

            // Run migrations (pass site URL so migration 013 seeds correct value)
            $this->runMigrations($dbConfig, $siteConfig);

            // Create admin user (uses same dbConfig)
            $this->createAdminUser($dbConfig, $adminConfig);

            // Mark as installed
            file_put_contents(BASE_PATH . '/storage/.installed', date('Y-m-d H:i:s'));
            $this->installToken->consume();

            // Clear install session
            unset($_SESSION['install_db'], $_SESSION['install_site'], $_SESSION['install_admin']);

            $this->renderStep('finish', ['siteUrl' => $siteConfig['url']]);
        } catch (\Throwable $e) {
            $this->renderStep('admin', [
                'errors' => ['Error en instalación: ' . $e->getMessage()],
                'old' => $request->all()
            ]);
        }
    }

    /**
     * Generate avatar from DiceBear API and save locally
     */
    private function generateAndSaveAvatar(string $username, int $userId, array $dbConfig): ?string
    {
        try {
            // Generate initials from username (first 2 chars)
            $initials = mb_substr($username, 0, 2);
            $seed = urlencode($username);
            
            // DiceBear API - using "initials" style
            $avatarUrl = "https://api.dicebear.com/7.x/initials/svg?seed={$seed}&backgroundColor=b6e3f4,4ade80,fef08a,fecaca,fbcfe8,dbeafe&fontSize=50&radius=50";
            
            // Fetch avatar from DiceBear
            $context = stream_context_create([
                'http' => [
                    'timeout' => 10,
                    'user_agent' => 'BigBang Installer/1.0',
                ],
            ]);
            
            $svgContent = @file_get_contents($avatarUrl, false, $context);
            if ($svgContent === false) {
                return null;
            }
            
            // Convert SVG to PNG using GD
            $avatarPath = BASE_PATH . '/storage/uploads/avatars';
            if (!is_dir($avatarPath)) {
                @mkdir($avatarPath, 0755, true);
            }
            
            $filename = 'user_' . $userId . '_' . bin2hex(random_bytes(8));
            $svgFile = $avatarPath . "/{$filename}.svg";
            $pngFile = $avatarPath . "/{$filename}.png";
            $webpFile = $avatarPath . "/{$filename}.webp";
            
            file_put_contents($svgFile, $svgContent);
            
            // Convert SVG to PNG using imagick if available, otherwise use GD
            $success = false;
            if (extension_loaded('imagick')) {
                try {
                    $imagick = new \Imagick();
                    $imagick->readImageBlob($svgContent);
                    $imagick->setImageFormat('png');
                    $imagick->resizeImage(120, 120, \Imagick::FILTER_LANCZOS, 1);
                    $imagick->writeImage($pngFile);
                    $imagick->setImageFormat('webp');
                    $imagick->writeImage($webpFile);
                    $success = true;
                } catch (\Exception) {
                    // fall through to GD
                }
            }
            
            if (!$success && extension_loaded('gd')) {
                // Simple GD approach - create a colored background with initials
                $img = imagecreatetruecolor(120, 120);
                $colors = [
                    imagecolorallocate($img, 182, 227, 244),  // b6e3f4
                    imagecolorallocate($img, 74, 222, 128),   // 4ade80
                    imagecolorallocate($img, 254, 240, 138),  // fef08a
                    imagecolorallocate($img, 254, 202, 202),  // fecaca
                    imagecolorallocate($img, 251, 207, 232),  // fbcfe8
                    imagecolorallocate($img, 219, 234, 254),  // dbeafe
                ];
                $bgColor = $colors[array_rand($colors)];
                imagefill($img, 0, 0, $bgColor);
                
                // Draw initials
                $textColor = imagecolorallocate($img, 30, 41, 59);
                $fontSize = 5; // Built-in font
                $text = strtoupper($initials);
                $textWidth = imagefontwidth($fontSize) * strlen($text);
                $textHeight = imagefontheight($fontSize);
                $x = (120 - $textWidth) / 2;
                $y = (120 - $textHeight) / 2;
                imagestring($img, $fontSize, $x, $y, $text, $textColor);
                
                imagepng($img, $pngFile);
                imagewebp($img, $webpFile, 85);
                imagedestroy($img);
                $success = true;
            }
            
            if ($success) {
                // Save to member_config
                $driver = new \App\Database\Drivers\MySQLDriver($dbConfig);
                $driver->connect();
                $driver->insert('member_config', [
                    'user_id' => $userId,
                    'avatar' => $filename . '.png',
                ]);
                return $filename . '.png';
            }
            
            return null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function writeEnvFile(array $dbConfig, array $siteConfig): void
    {
        $envPath = BASE_PATH . '/.env';
        $envExample = BASE_PATH . '/.env.example';
        
        $content = file_exists($envExample) 
            ? file_get_contents($envExample) 
            : file_get_contents($envPath);

        // App placeholders
        $content = str_replace('@APP_URL', $siteConfig['url'], $content);
        $content = str_replace('@APP_KEY', bin2hex(random_bytes(32)), $content);
        // The template ships as "development" for local work; a fresh
        // installation must never inherit display_errors=1.
        $content = preg_replace('/^APP_ENV=.*$/m', 'APP_ENV=production', $content) ?? $content;

        // Database placeholders - ensure all values are strings
        $replacements = [
            '@DRIVER' => (string)$dbConfig['driver'],
            '@HOST' => (string)$dbConfig['host'],
            '@PORT' => (string)$dbConfig['port'],
            '@DATABASE' => (string)$dbConfig['database'],
            '@USERNAME' => (string)$dbConfig['username'],
            '@PASSWORD' => (string)$dbConfig['password'],
            '@CHARSET' => (string)$dbConfig['charset'],
            '@TABLE_PREFIX' => (string)$dbConfig['prefix'],
        ];

        foreach ($replacements as $key => $value) {
            $content = str_replace($key, $value, $content);
        }

        // Captcha (opcional)
        if (!empty($siteConfig['captchaProvider']) && $siteConfig['captchaProvider'] !== 'none') {
            $content = str_replace('CAPTCHA_PROVIDER=none', 'CAPTCHA_PROVIDER=' . $siteConfig['captchaProvider'], $content);
            $content = str_replace('CAPTCHA_SITE_KEY=', 'CAPTCHA_SITE_KEY=' . $siteConfig['captchaSiteKey'], $content);
            $content = str_replace('CAPTCHA_SECRET_KEY=', 'CAPTCHA_SECRET_KEY=' . $siteConfig['captchaSecretKey'], $content);
        }

        file_put_contents($envPath, $content);
    }

    private function runMigrations(array $dbConfig, array $siteConfig = []): void
    {
        // Ensure $_ENV has correct values for migrations that read from it
        if (!empty($siteConfig['url'])) {
            $_ENV['APP_URL'] = $siteConfig['url'];
        }
        if (!empty($siteConfig['title'])) {
            $_ENV['APP_NAME'] = $siteConfig['title'];
        }
        if (!empty($siteConfig['slogan'])) {
            $_ENV['APP_SLOGAN'] = $siteConfig['slogan'];
        }
        if (!empty($siteConfig['email'])) {
            $_ENV['APP_EMAIL'] = $siteConfig['email'];
        }
        if (!empty($siteConfig['captchaProvider'])) {
            $_ENV['CAPTCHA_PROVIDER'] = $siteConfig['captchaProvider'];
        }
        if (!empty($siteConfig['captchaSiteKey'])) {
            $_ENV['CAPTCHA_SITE_KEY'] = $siteConfig['captchaSiteKey'];
        }
        if (!empty($siteConfig['captchaSecretKey'])) {
            $_ENV['CAPTCHA_SECRET_KEY'] = $siteConfig['captchaSecretKey'];
        }

        // Create proper Database driver from config
        $driverClass = match ($dbConfig['driver']) {
            'mysql', 'mariadb' => \App\Database\Drivers\MySQLDriver::class,
            'pgsql' => \App\Database\Drivers\PostgreSQLDriver::class,
            default => \App\Database\Drivers\MySQLDriver::class,
        };

        $db = new $driverClass($dbConfig);
        $db->connect();

        // Ensure migrations tracking table exists
        $prefix = $db->prefix();
        $db->query("CREATE TABLE IF NOT EXISTS {$prefix}migrations (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            migration VARCHAR(255) NOT NULL UNIQUE,
            batch INT UNSIGNED NOT NULL DEFAULT 1,
            executed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        // Get already executed migrations
        $executed = array_column(
            $db->fetchAll("SELECT migration FROM {$prefix}migrations"),
            'migration'
        );

        // Run migration files
        $migrationPath = BASE_PATH . '/database/migrations';
        $files = glob($migrationPath . '/*.php');
        sort($files);

        foreach ($files as $file) {
            $name = basename($file, '.php');

            if (in_array($name, $executed, true)) {
                continue;
            }

            try {
                $migration = require $file;

                if ($migration instanceof \App\Database\Migration) {
                    $migration->setDatabase($db);

                    $db->begin();
                    $migration->up();
                    $db->commit();

                    try {
                        $db->insert('migrations', [
                            'migration' => $name,
                            'batch' => 1,
                        ]);
                    } catch (\Exception $e) {
                        // ignore if insert fails (e.g. duplicate on rerun)
                    }
                }
            } catch (\Exception $e) {
                if ($db->inTransaction()) {
                    $db->rollback();
                }
                throw new \RuntimeException("Migration failed ({$name}): " . $e->getMessage(), 0, $e);
            }
        }
    }

    private function createAdminUser(array $dbConfig, array $adminConfig): void
    {
        $driver = new \App\Database\Drivers\MySQLDriver($dbConfig);
        $driver->connect();

        $passwordService = new Password();
        $ipService = new IP();

        $member = new \App\Domain\Entities\Member();
        $member->username = $adminConfig['username'];
        $member->email = $adminConfig['email'];
        $member->password = $passwordService->create($adminConfig['password']);
        $member->role = 'admin';
        $member->rankId = 1;
        $member->registerIp = $ipService->toBinary($ipService->getIP());
        $member->registeredAt = time();
        $member->isActive = true;

        $memberRepo = new MemberRepository($driver);
        $memberRepo->create($member);
        
        // Get the created user ID
        $userId = $member->id;
        
        // Generate and save avatar via DiceBear
        $this->generateAndSaveAvatar($adminConfig['username'], $userId, $dbConfig);
    }
}