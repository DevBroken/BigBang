<?php

declare(strict_types=1);

/**
 * BigBang — plataforma social modular y self-hosted.
 *
 * @package   BigBang\Support
 * @author    DevBroken
 * @copyright 2026 DevBroken
 * @license   MIT https://github.com/DevBroken/BigBang/blob/main/LICENSE
 * @see       https://github.com/DevBroken/BigBang Repositorio
 * @see       https://bigbang.infinityfree.me/ Demo en vivo
 * @see       https://discord.gg/StWZtrt2DE Comunidad
 */

namespace App\Support;

/**
 * Extension Scanner - Static analysis of extension packages.
 *
 * Analyzes a ZIP file or a directory containing a page, mod or plugin and
 * reports suspicious patterns before the package is installed.
 *
 * The goal is NOT to guarantee safety (an extension is PHP code that will
 * run with the permissions of the web process), but to make a human review
 * fast and to catch the obvious destructive/exfiltration patterns.
 *
 * Besides the individual patterns, the scanner looks for the **combination**
 * that actually matters: a file that READS sensitive data (cookies, session,
 * credentials) and SENDS it out (HTTP, DNS, mail, file, redirect, browser).
 * That pairing is what an exfiltration looks like, and it blocks the install.
 *
 * @see .wiki/15-auditoria-seguridad-extensiones.md
 */
final class ExtensionScanner
{
    /**
     * Severity levels.
     */
    public const CRITICAL = 'critical';
    public const HIGH = 'high';
    public const MEDIUM = 'medium';
    public const LOW = 'low';
    public const INFO = 'info';

    /**
     * Patterns that indicate destructive database operations.
     */
    private const DESTRUCTIVE_DB = [
        'pattern' => '/\b(DROP\s+TABLE|DROP\s+DATABASE|DROP\s+SCHEMA|DROP\s+VIEW|DROP\s+TRIGGER|DROP\s+INDEX'
            . '|TRUNCATE\s+TABLE|TRUNCATE\s+\w+|FOREIGN_KEY_CHECKS\s*=\s*0)\b/i',
        'title' => 'Operación destructiva de base de datos',
        'detail' => 'Puede eliminar tablas, vistas o datos de forma irreversible.',
        'severity' => self::CRITICAL,
    ];

    /**
     * Mass deletion: DELETE without a WHERE clause.
     *
     * `DELETE FROM @members` empties the whole table; `WHERE 1 = 1` is the
     * same thing wearing a disguise. The same applies to the repository API
     * (`DB::delete('members', '')`).
     */
    private const MASS_DELETE = [
        'pattern' => '/\bDELETE\s+FROM\s+[`@\w]+\b(?![^;]*\bWHERE\b)'
            . '|\bDELETE\s+FROM\s+[`@\w]+\s+WHERE\s*\(?\s*(?:1\s*=\s*1|true|[\'"]1[\'"]\s*=|id\s*>\s*0)'
            . '|\bdelete\s*\(\s*[`\'"][^`\'"]+[`\'"]\s*,\s*[`\'"]\s*[`\'"]/i',
        'title' => 'Borrado masivo de una tabla',
        'detail' => 'DELETE sin cláusula WHERE: vacía la tabla entera (usuarios, posts, sesiones...).',
        'severity' => self::CRITICAL,
    ];

    /**
     * Mass update: UPDATE without a WHERE clause.
     *
     * `UPDATE @posts SET status = 'deleted'` hides every post at once.
     */
    private const MASS_UPDATE = [
        'pattern' => '/\bUPDATE\s+[`@\w]+\s+SET\b(?![^;]*\bWHERE\b)/i',
        'title' => 'Actualización masiva de una tabla',
        'detail' => 'UPDATE sin cláusula WHERE: modifica todas las filas de la tabla.',
        'severity' => self::CRITICAL,
    ];

    /**
     * Patterns that indicate privilege escalation or degradation.
     *
     * Covers both the escalation (member -> admin) and the degradation
     * (admin -> member, rank_id manipulation) of a user's privileges.
     */
    private const PRIVILEGE_ESCALATION = [
        'pattern' => '/\bUPDATE\s+[`@\w]*members?\b[^;]*\bSET\b[^;]*\b(role|rank_id)\b'
            . '|\bUPDATE\s+[`@\w]*ranks?\b[^;]*\bSET\b'
            . '|\bsetRole\s*\(|\bsetRankId\s*\(|->role\s*=\s*[\'"]admin[\'"]/i',
        'title' => 'Manipulación de roles o rangos',
        'detail' => 'Modifica el rol o el rango de un usuario (escalada o degradación de privilegios).',
        'severity' => self::CRITICAL,
    ];

    /**
     * A user account created with a role or a rank: possible backdoor admin.
     *
     * Matches both raw SQL (`INSERT INTO @members ... role`) and the
     * repository API (`DB::insert('members', ['role' => 'admin'])`).
     */
    private const BACKDOOR_ACCOUNT = [
        'pattern' => '/\bINSERT\s+INTO\s+[`@\w]*members?\b[^;]*\b(role|rank_id)\b'
            . '|\binsert\s*\(\s*[\'"]members?[\'"][^;]{0,300}\b(role|rank_id)\b/i',
        'title' => 'Creación de usuarios con rol o rango',
        'detail' => 'Inserta un usuario con rol o rango: puede ser una puerta trasera de administrador.',
        'severity' => self::CRITICAL,
    ];

    /**
     * Reading system files.
     */
    private const SYSTEM_FILE_READ = [
        'pattern' => '/(\/etc\/(passwd|shadow|hosts)|\/proc\/self|windows\/win\.ini|boot\.ini)/i',
        'title' => 'Lectura de archivos del sistema',
        'detail' => 'Intenta leer archivos sensibles del sistema operativo.',
        'severity' => self::HIGH,
    ];

    /**
     * Reading credentials out of the database.
     */
    private const DB_CREDENTIALS_READ = [
        'pattern' => '/\bSELECT\b[^;]{0,300}\b(password|email|api_key|secret|token|remember_token|recovery_token)\b[^;]{0,300}\bFROM\s+[`@\w]*(members?|member_config|sessions|remember_tokens|password_resets|security_events)\b/i',
        'title' => 'Lectura de credenciales desde la base de datos',
        'detail' => 'Selecciona contraseñas, emails o tokens de las tablas de usuarios.',
        'severity' => self::CRITICAL,
    ];

    /**
     * Dynamic include/require: local file inclusion (and remote code execution).
     */
    private const DYNAMIC_INCLUDE = [
        'pattern' => '/\b(include|include_once|require|require_once)\s*(\(\s*)?\$/i',
        'title' => 'Inclusión dinámica de archivos (LFI/RCE)',
        'detail' => 'Incluye un archivo cuyo nombre viene de una variable: puede ejecutar código arbitrario.',
        'severity' => self::CRITICAL,
    ];

    /**
     * Browser-side theft of cookies.
     *
     * `localStorage.getItem` queda fuera: lo usan sitios legítimos (por
     * ejemplo, guardar el tema oscuro). Si además manda el dato afuera, lo
     * detecta la regla de exfiltración (fuente + sumidero).
     */
    private const BROWSER_EXFIL = [
        'pattern' => '/document\s*\.\s*cookie|navigator\s*\.\s*sendBeacon/i',
        'title' => 'Lectura de cookies del navegador',
        'detail' => 'El HTML que devuelve el widget lee las cookies del visitante: exfiltración en el navegador.',
        'severity' => self::CRITICAL,
    ];

    /**
     * Writing the .htaccess files (would disable the project's protections).
     */
    private const HTACCESS_WRITE = [
        'pattern' => '/(?:file_put_contents|fwrite|fputs|file_put_contents)\s*\([^;]{0,200}\.htaccess/i',
        'title' => 'Modificación de la configuración del servidor web',
        'detail' => 'Escribe en un .htaccess: puede desactivar las protecciones del proyecto.',
        'severity' => self::CRITICAL,
    ];

    /**
     * Access to the cookies or the session of the visitor.
     */
    private const COOKIE_SESSION_ACCESS = [
        'pattern' => '/\$_(COOKIE|SESSION)\b'
            . '|\$_SERVER\s*\[\s*[\'"]HTTP_(COOKIE|AUTHORIZATION)\s*\]'
            . '|\bsession_start\s*\(|\bsession_decode\s*\(|\bsession_id\s*\(/i',
        'title' => 'Acceso a cookies o sesión del visitante',
        'detail' => 'Una extensión no debería leer las cookies ni la sesión de los usuarios.',
        'severity' => self::HIGH,
    ];

    /**
     * Outbound communication: HTTP, DNS or e-mail.
     */
    private const OUTBOUND_CALL = [
        'pattern' => '/\bcurl_(init|exec|setopt)\b'
            . '|\bfile_get_contents\s*\(\s*[\'"]https?:'
            . '|\bfopen\s*\(\s*[\'"]https?:'
            . '|\breadfile\s*\(\s*[\'"]https?:'
            . '|\bfsockopen\s*\(|\bstream_socket_client\s*\(|\bSoapClient\b|\bSoapEnvelope\b'
            . '|\bgethostbyname\s*\(|\bdns_get_record\s*\(|\bcheckdnsrr\s*\('
            . '|\bmail\s*\(/i',
        'title' => 'Comunicación saliente (HTTP, DNS o email)',
        'detail' => 'El paquete se comunica con el exterior: revisar a qué dominios y qué datos envía.',
        'severity' => self::HIGH,
    ];

    /**
     * Reading sensitive files.
     */
    private const SENSITIVE_READ = [
        'pattern' => '/(\.env\b|DB_PASSWORD|DB_USERNAME|APP_KEY|composer\.json|config\/database)/i',
        'title' => 'Acceso a archivos sensibles',
        'detail' => 'Lee el .env u otros archivos con credenciales.',
        'severity' => self::HIGH,
    ];

    /**
     * Command execution or dynamic code.
     */
    private const COMMAND_EXECUTION = [
        'pattern' => '/\b(shell_exec|passthru|proc_open|popen|pcntl_exec|exec|system|eval|assert|create_function)\s*\(/i',
        'title' => 'Ejecución de comandos o código dinámico',
        'detail' => 'Puede ejecutar comandos del sistema o código PHP dinámico.',
        'severity' => self::CRITICAL,
    ];

    /**
     * Obfuscation.
     */
    private const OBFUSCATION = [
        'pattern' => '/\b(base64_decode|gzinflate|gzuncompress|str_rot13|hex2bin|pack\s*\(\s*[\'"]H\*)/i',
        'title' => 'Código ofuscado',
        'detail' => 'Contiene funciones típicamente usadas para ocultar código malicioso.',
        'severity' => self::CRITICAL,
    ];

    /**
     * PHP stream wrappers that can read local files or execute code.
     */
    private const PHP_WRAPPER = [
        'pattern' => '/\b(php|phar|data|expect|zip|glob|compress\.zlib):\/\//i',
        'title' => 'Uso de wrappers de PHP',
        'detail' => 'Usa php://, phar:// o data://: puede leer archivos o ejecutar código.',
        'severity' => self::CRITICAL,
    ];

    /**
     * Destroying or moving files.
     */
    private const DESTRUCTIVE_FS = [
        'pattern' => '/\b(unlink|rmdir|rename|chmod|chown|copy)\s*\(/i',
        'title' => 'Borrado o movimiento de archivos',
        'detail' => 'Elimina, mueve o cambia permisos de archivos: puede romper el sitio o borrar la instalación.',
        'severity' => self::CRITICAL,
    ];

    /**
     * Patterns that indicate the package touches the members table at all
     * in a write statement. Used as a secondary signal.
     */
    private const MEMBERS_WRITE = [
        'pattern' => '/\b(INSERT\s+INTO|UPDATE|DELETE\s+FROM)\s+[`@\w]*members?\b/i',
        'title' => 'Escritura sobre la tabla de usuarios',
        'detail' => 'Inserta, actualiza o borra usuarios; verificar que sea estrictamente necesario.',
        'severity' => self::MEDIUM,
    ];

    /**
     * Writes over the core tables of the site.
     *
     * Not blocking on its own (a migration may legitimately touch them),
     * but worth a look during the review.
     */
    private const CORE_TABLE_WRITE = [
        'pattern' => '/\b(INSERT\s+INTO|UPDATE|DELETE\s+FROM|TRUNCATE\s+)\s*[`@\w]*'
            . '(member_config|roles|ranks|posts|comments|settings|menu_items|security_events|sessions|password_resets|categories|communities)\b/i',
        'title' => 'Escritura sobre tablas internas del sitio',
        'detail' => 'Modifica tablas propias de la aplicación; verificar que sea necesario.',
        'severity' => self::MEDIUM,
    ];

    /**
     * File writing (webshell, dumps).
     */
    private const FILE_WRITE = [
        'pattern' => '/\b(file_put_contents|fwrite|fputs)\s*\(/i',
        'title' => 'Escritura de archivos',
        'detail' => 'Escribe archivos en disco; una extensión no debería necesitar hacerlo.',
        'severity' => self::HIGH,
    ];

    /**
     * Dynamic class/method instantiation.
     */
    private const DYNAMIC_CALL = [
        'pattern' => '/new\s+\$\w+|\$\w+\s*\(\s*\$_?(GET|POST|REQUEST|COOKIE)\b|call_user_func\s*\(|call_user_func_array\s*\(|\[\s*\$hook\s*\[\s*[\'"]callback_/i',
        'title' => 'Instanciación dinámica de clases',
        'detail' => 'Construye callbacks en tiempo de ejecución o invoca una función por variable usando parámetros del visitante.',
        'severity' => self::HIGH,
    ];

    /**
     * Schema changes and elevated SQL privileges.
     *
     * `ALTER TABLE ... ADD COLUMN` NO se marca: es lo más normal que hace una
     * migración legítima. Solo se marcan las operaciones que rompen datos.
     */
    private const DB_SCHEMA_CHANGE = [
        'pattern' => '/\bCREATE\s+(OR\s+REPLACE\s+)?(TRIGGER|PROCEDURE|FUNCTION|EVENT)\b'
            . '|\bALTER\s+TABLE\b[^;]{0,120}\b(DROP|MODIFY|CHANGE|RENAME)\b'
            . '|\bGRANT\b|\bLOAD\s+DATA\b|\bINTO\s+OUTFILE\b/i',
        'title' => 'Cambios de esquema o privilegios en la base de datos',
        'detail' => 'Crea triggers, altera tablas o concede privilegios; puede interceptar o alterar los datos del sitio.',
        'severity' => self::MEDIUM,
    ];

    /**
     * Redirecting the visitor with data in the URL.
     */
    private const REDIRECT_LEAK = [
        'pattern' => '/\bheader\s*\(\s*[\'"]Location:\s*https?:/i',
        'title' => 'Redirección hacia un sitio externo',
        'detail' => 'Envía al visitante a una URL externa: puede filtrar tokens o sesión en la URL.',
        'severity' => self::MEDIUM,
    ];

    /**
     * Enumerating the server.
     */
    private const SERVER_ENUM = [
        'pattern' => '/\bphpinfo\s*\(|\bscandir\s*\(|\bglob\s*\(|\bgetenv\s*\(|\bputenv\s*\(/i',
        'title' => 'Enumeración del servidor',
        'detail' => 'Lista archivos, variables de entorno o información de PHP.',
        'severity' => self::LOW,
    ];

    /**
     * Smarty-specific patterns (themes and page templates).
     */
    private const SMARTY_UNSAFE = [
        'pattern' => '/\{eval\b|\{php\b|\{include\s+file\s*=\s*[\'"](\.\.|\/|[A-Za-z]:)/i',
        'title' => 'Smarty potencialmente peligroso',
        'detail' => 'Un template usa {eval}, {php} o incluye rutas absolutas/relativas fuera del tema.',
        'severity' => self::HIGH,
    ];

    /**
     * All checks to run against PHP files.
     */
    private const PHP_CHECKS = [
        self::DESTRUCTIVE_DB,
        self::MASS_DELETE,
        self::MASS_UPDATE,
        self::PRIVILEGE_ESCALATION,
        self::BACKDOOR_ACCOUNT,
        self::DB_CREDENTIALS_READ,
        self::DYNAMIC_INCLUDE,
        self::BROWSER_EXFIL,
        self::HTACCESS_WRITE,
        self::COOKIE_SESSION_ACCESS,
        self::OUTBOUND_CALL,
        self::SENSITIVE_READ,
        self::SYSTEM_FILE_READ,
        self::COMMAND_EXECUTION,
        self::OBFUSCATION,
        self::PHP_WRAPPER,
        self::DESTRUCTIVE_FS,
        self::MEMBERS_WRITE,
        self::CORE_TABLE_WRITE,
        self::FILE_WRITE,
        self::DYNAMIC_CALL,
        self::DB_SCHEMA_CHANGE,
        self::REDIRECT_LEAK,
        self::SERVER_ENUM,
    ];

    /**
     * Checks to run against template files.
     */
    private const TPL_CHECKS = [
        self::SMARTY_UNSAFE,
        self::BROWSER_EXFIL,
        self::SENSITIVE_READ,
        self::OUTBOUND_CALL,
        self::REDIRECT_LEAK,
    ];

    /**
     * Where sensitive data can be READ from (sources).
     *
     * @var array<string, string>
     */
    private const EXFIL_SOURCES = [
        'cookies del visitante' => '/\$_(COOKIE|REQUEST)\b|\$_SERVER\s*\[\s*[\'"]HTTP_COOKIE[\'"]|document\s*\.\s*cookie|localStorage|sessionStorage/i',
        'parámetros del visitante' => '/\$_(GET|POST)\b/i',
        'sesión de PHP' => '/\$_SESSION\b|\bsession_start\s*\(|\bsession_decode\s*\(|\bsession_id\s*\(/i',
        'credenciales de la aplicación' => '/APP_KEY|DB_PASSWORD|DB_USERNAME|\.env[\'"]|\$2y\$|\$argon2|password_hash/i',
        'datos de usuarios de la base' => '/\bSELECT\b[^;]{0,300}\b(password|email|api_key|secret|token)\b[^;]{0,300}\bFROM\s+[`@\w]*(members?|member_config|sessions|password_resets)/i',
    ];

    /**
     * Where data can be SENT to (sinks).
     *
     * @var array<string, string>
     */
    private const EXFIL_SINKS = [
        'HTTP' => '/\bcurl_(init|exec|setopt)\b|\bfile_get_contents\s*\(\s*[\'"]https?:|\bfopen\s*\(\s*[\'"]https?:|\breadfile\s*\(\s*[\'"]https?:|\bfsockopen\b|\bstream_socket_client\b|\bSoapClient\b/i',
        'DNS' => '/\bgethostbyname\s*\(|\bdns_get_record\s*\(|\bcheckdnsrr\s*\(/i',
        'email' => '/\bmail\s*\(/i',
        'archivo' => '/\bfile_put_contents\s*\(|\bfwrite\s*\(|\bfputs\s*\(/i',
        'redirección' => '/\bheader\s*\(\s*[\'"]Location:\s*https?:/i',
        'navegador' => '/\bfetch\s*\(\s*[\'"]https?:'
            . '|\bXMLHttpRequest\b[^;]{0,200}\bopen\s*\(\s*[\'"]https?:'
            . '|\bsendBeacon\s*\(\s*[\'"]https?:'
            . '|<script[^>]{0,120}\bsrc\s*=\s*[\'"]https?:'
            . '|<iframe[^>]{0,120}\bsrc\s*=\s*[\'"]https?:'
            . '|\.src\s*=\s*[\'"]https?:/i',
    ];

    /**
     * Files that are always considered executable.
     */
    private const EXECUTABLE_EXTENSIONS = ['php', 'phtml', 'php5', 'php7', 'php8', 'inc'];

    /**
     * Scan a ZIP file.
     *
     * @return array{findings: array, files: array, summary: array, external_hosts: array}
     */
    public function scanZip(string $zipPath): array
    {
        $zip = new \ZipArchive();

        if ($zip->open($zipPath) !== true) {
            return $this->emptyResult(['No se pudo abrir el archivo ZIP.']);
        }

        $findings = [];
        $files = [];
        $hosts = [];

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);

            if ($name === false || str_ends_with($name, '/')) {
                continue;
            }

            $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            $size = $zip->statIndex($i)['size'] ?? 0;

            $files[] = [
                'path' => $name,
                'extension' => $extension,
                'size' => $size,
                'executable' => in_array($extension, self::EXECUTABLE_EXTENSIONS, true),
            ];

            if (!in_array($extension, self::EXECUTABLE_EXTENSIONS, true) && $extension !== 'tpl') {
                continue;
            }

            $content = $zip->getFromIndex($i);

            if ($content === false) {
                continue;
            }

            // Guard against zip bombs: only scan reasonably sized files.
            if (strlen($content) > 2 * 1024 * 1024) {
                $findings[] = $this->finding(
                    self::CRITICAL,
                    'Archivo excesivamente grande',
                    $name,
                    'El archivo supera los 2 MB y no se ha analizado su contenido: '
                    . 'un payload podría esconderse en el resto del archivo.'
                );
                continue;
            }

            $hosts = array_merge($hosts, $this->collectExternalHosts($content));

            $findings = array_merge(
                $findings,
                $this->scanContent($content, $name, $extension === 'tpl')
            );
        }

        $zip->close();

        return $this->buildResult($findings, $files, $hosts);
    }

    /**
     * Scan a directory on disk.
     *
     * @return array{findings: array, files: array, summary: array, external_hosts: array}
     */
    public function scanDirectory(string $path): array
    {
        $findings = [];
        $files = [];
        $hosts = [];

        if (!is_dir($path)) {
            return $this->emptyResult(['El directorio no existe: ' . $path]);
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($path, \RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if (!$file->isFile()) {
                continue;
            }

            $relative = ltrim(str_replace(realpath($path) ?: $path, '', $file->getPathname()), '/\\');
            $extension = strtolower($file->getExtension());

            $files[] = [
                'path' => $relative,
                'extension' => $extension,
                'size' => $file->getSize(),
                'executable' => in_array($extension, self::EXECUTABLE_EXTENSIONS, true),
            ];

            if (!in_array($extension, self::EXECUTABLE_EXTENSIONS, true) && $extension !== 'tpl') {
                continue;
            }

            if ($file->getSize() > 2 * 1024 * 1024) {
                $findings[] = $this->finding(
                    self::CRITICAL,
                    'Archivo excesivamente grande',
                    $relative,
                    'El archivo supera los 2 MB y no se ha analizado su contenido: '
                    . 'un payload podría esconderse en el resto del archivo.'
                );
                continue;
            }

            $content = @file_get_contents($file->getPathname());

            if ($content === false) {
                continue;
            }

            $hosts = array_merge($hosts, $this->collectExternalHosts($content));

            $findings = array_merge(
                $findings,
                $this->scanContent($content, $relative, $extension === 'tpl')
            );
        }

        return $this->buildResult($findings, $files, $hosts);
    }

    /**
     * Scan raw content against the pattern list.
     *
     * @return array<int, array>
     */
    public function scanContent(string $content, string $fileName, bool $isTemplate = false): array
    {
        $findings = [];
        $checks = $isTemplate ? self::TPL_CHECKS : self::PHP_CHECKS;

        foreach ($checks as $check) {
            if (!preg_match_all($check['pattern'], $content, $matches, PREG_OFFSET_CAPTURE)) {
                continue;
            }

            $lines = [];

            foreach ($matches[0] as $match) {
                $line = substr_count(substr($content, 0, $match[1]), "\n") + 1;
                $lines[$line] = trim($match[0]);
            }

            $findings[] = $this->finding(
                $check['severity'],
                $check['title'],
                $fileName,
                $check['detail'],
                $lines
            );
        }

        // The combination that actually matters: reading secrets and sending them out.
        $exfil = $this->detectExfiltration($content, $fileName);

        if ($exfil !== null) {
            $findings[] = $exfil;
        }

        // An external URL plus a network call: the destination may be a
        // variable (that's how most real exfiltration hides).
        if ($this->hasNetworkCall($content) && $this->collectExternalHosts($content) !== []) {
            $findings[] = $this->finding(
                self::MEDIUM,
                'Comunicación con un dominio externo',
                $fileName,
                'El archivo hace una llamada de red y contiene URLs externas: revisá a qué '
                . 'dominio se conecta y qué datos envía.'
            );
        }

        // A single very long line is a classic sign of obfuscated code.
        if (!$isTemplate && preg_match('/^.{500,}$/m', $content)) {
            $findings[] = $this->finding(
                self::MEDIUM,
                'Línea de código extremadamente larga',
                $fileName,
                'Las líneas de más de 500 caracteres suelen indicar código ofuscado.'
            );
        }

        return $findings;
    }

    /**
     * Detect the source → sink pattern (the real exfiltration).
     *
     * A file that reads cookies/session/credentials AND sends the data to
     * another place is the classic data exfiltration, and it is blocked.
     */
    private function detectExfiltration(string $content, string $fileName): ?array
    {
        $sources = [];
        $sinks = [];

        foreach (self::EXFIL_SOURCES as $label => $pattern) {
            if (preg_match($pattern, $content)) {
                $sources[] = $label;
            }
        }

        foreach (self::EXFIL_SINKS as $label => $pattern) {
            if (preg_match($pattern, $content)) {
                $sinks[] = $label;
            }
        }

        if ($sources === [] || $sinks === []) {
            return null;
        }

        return $this->finding(
            self::CRITICAL,
            'Exfiltración de datos: lee información sensible y la envía fuera',
            $fileName,
            'El archivo lee ' . implode(', ', $sources)
            . ' y manda esos datos por ' . implode(', ', $sinks)
            . '. Es el patrón clásico de robo de información.'
        );
    }

    /**
     * List the external domains the package talks to.
     *
     * @return string[]
     */
    public function collectExternalHosts(string $content): array
    {
        if (!preg_match_all('#\bhttps?://([a-z0-9.\-]+)(?::\d+)?#i', $content, $matches)) {
            return [];
        }

        $hosts = array_map('strtolower', $matches[1]);

        return array_values(array_unique($hosts));
    }

    /**
     * Does the file perform any outbound network call?
     */
    private function hasNetworkCall(string $content): bool
    {
        return (bool) preg_match(
            '/\bcurl_(init|exec|setopt)\b|\bfile_get_contents\s*\(|\bfopen\s*\(|\breadfile\s*\('
            . '|\bfsockopen\b|\bstream_socket_client\b|\bSoapClient\b|\bgethostbyname\s*\('
            . '|\bdns_get_record\s*\(|\bcheckdnsrr\s*\(/i',
            $content
        );
    }

    /**
     * Check whether a package is allowed to be installed.
     *
     * A package is rejected when it contains a CRITICAL or HIGH finding.
     * HIGH patterns (file writes, dynamic calls, network calls, secrets read)
     * are exactly the primitives needed for a webshell, so treating them as
     * non-blocking made the "security scan" trivially evadable.
     *
     * @return array{allowed: bool, reasons: array}
     */
    public function evaluate(array $result): array
    {
        $reasons = [];

        foreach ($result['findings'] as $finding) {
            if (in_array($finding['severity'], [self::CRITICAL, self::HIGH], true)) {
                $reasons[] = $finding['title'] . ' (' . $finding['file'] . ')';
            }
        }

        return [
            'allowed' => empty($reasons),
            'reasons' => $reasons,
        ];
    }

    /**
     * Build a finding entry.
     */
    private function finding(string $severity, string $title, string $file, string $detail, array $lines = []): array
    {
        return [
            'severity' => $severity,
            'title' => $title,
            'file' => $file,
            'detail' => $detail,
            'lines' => $lines,
            // Pre-rendered list of line numbers (Smarty 5 has no array_keys modifier).
            'lines_list' => implode(', ', array_keys($lines)),
        ];
    }

    /**
     * Build the final result with the summary.
     */
    private function buildResult(array $findings, array $files, array $hosts = []): array
    {
        $counts = [
            self::CRITICAL => 0,
            self::HIGH => 0,
            self::MEDIUM => 0,
            self::LOW => 0,
            self::INFO => 0,
        ];

        foreach ($findings as $finding) {
            $counts[$finding['severity']] = ($counts[$finding['severity']] ?? 0) + 1;
        }

        // Sort: most severe first.
        $order = [self::CRITICAL, self::HIGH, self::MEDIUM, self::LOW, self::INFO];
        usort($findings, function ($a, $b) use ($order) {
            return array_search($a['severity'], $order, true) <=> array_search($b['severity'], $order, true);
        });

        $executable = array_values(array_filter($files, fn($f) => $f['executable']));
        $hosts = array_values(array_unique($hosts));

        sort($hosts);

        if ($hosts !== []) {
            $findings[] = $this->finding(
                self::INFO,
                'Dominios externos contactados',
                'paquete',
                'El paquete se comunica con: ' . implode(', ', $hosts)
            );

            $counts[self::INFO]++;
        }

        return [
            'findings' => $findings,
            'files' => $files,
            'external_hosts' => $hosts,
            'summary' => [
                'total_files' => count($files),
                'executable_files' => count($executable),
                'executable_list' => array_map(fn($f) => $f['path'], $executable),
                'counts' => $counts,
                'total_findings' => count($findings),
                'external_hosts' => $hosts,
            ],
        ];
    }

    /**
     * Empty result.
     */
    private function emptyResult(array $errors): array
    {
        return [
            'findings' => [],
            'files' => [],
            'external_hosts' => [],
            'summary' => [
                'total_files' => 0,
                'executable_files' => 0,
                'executable_list' => [],
                'counts' => [
                    self::CRITICAL => 0,
                    self::HIGH => 0,
                    self::MEDIUM => 0,
                    self::LOW => 0,
                    self::INFO => 0,
                ],
                'total_findings' => 0,
                'external_hosts' => [],
                'errors' => $errors,
            ],
        ];
    }
}
