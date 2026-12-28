<?php
/* =============================================================================
 * 3. UTILIDADES GENERALES
 * ========================================================================== */

/**
 * Escapa texto para insertarlo en HTML (contenido y atributos).
 */
function e(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
}

/**
 * Devuelve un valor de cadena de $_GET/$_POST, o el valor por defecto si no
 * existe o si el cliente envió un array (evita errores de tipo y "array
 * injection").
 */
function inputString(array $source, string $key, string $default = ''): string {
    $value = $source[$key] ?? null;
    return is_string($value) ? $value : $default;
}

/**
 * Devuelve un entero no negativo validado a partir de $_GET/$_POST.
 */
function inputInt(array $source, string $key, int $default = 0, int $min = 0, int $max = PHP_INT_MAX): int {
    $value = $source[$key] ?? null;
    if (!is_string($value) || !ctype_digit($value)) {
        return $default;
    }
    $int = (int)$value;
    return ($int < $min || $int > $max) ? $default : $int;
}

function isPostRequest(): bool {
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/**
 * Crea un directorio (y sus padres) si no existe, verificando el resultado.
 */
function ensureDir(string $dir, int $mode = 0755): void {
    if ($dir === '' || $dir === '.') {
        return;
    }
    if (is_dir($dir)) {
        return;
    }
    if (!@mkdir($dir, $mode, true) && !is_dir($dir)) {
        throw new RuntimeException('No se pudo crear el directorio: ' . $dir);
    }
    @chmod($dir, $mode);
}

/**
 * Escribe un archivo de forma atómica (temporal + rename) para que los
 * visitantes nunca lean una página a medio generar. Si rename() no está
 * disponible o falla (por ejemplo en Windows con el archivo abierto), se
 * recurre a una escritura bloqueante normal.
 */
function writeFileAtomic(string $path, string $contents): void {
    $directory = dirname($path);
    ensureDir($directory);

    $length = strlen($contents);

    // Nombre temporal aleatorio dentro del mismo directorio para que rename()
    // sea atómico y no cruce volúmenes. Se evita tempnam() porque en Windows
    // puede acabar creando el archivo en el directorio temporal del sistema.
    $temporary = $directory . '/.tenma-' . bin2hex(random_bytes(8)) . '.tmp';
    $written = @file_put_contents($temporary, $contents, LOCK_EX) === $length;

    if ($written) {
        @chmod($temporary, 0644);
    }
    if ($written && @rename($temporary, $path)) {
        return;
    }

    if (!$written) {
        if (@file_put_contents($path, $contents, LOCK_EX) === $length) {
            @chmod($path, 0644);
            return;
        }
        throw new RuntimeException('No se pudo guardar el archivo: ' . $path);
    }

    // Respaldo: escritura directa con bloqueo.
    if (@file_put_contents($path, $contents, LOCK_EX) === $length) {
        @unlink($temporary);
        return;
    }

    @unlink($temporary);
    throw new RuntimeException('No se pudo guardar el archivo: ' . $path);
}

/**
 * Cabeceras de seguridad para las respuestas HTML servidas por PHP.
 */
function sendSecurityHeaders(array $config): void {
    if (headers_sent()) {
        return;
    }

    header_remove('X-Powered-By');
    header('Content-Type: text/html; charset=UTF-8');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: same-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    // script-src 'self' funciona porque no hay manejadores ni bloques
    // <script> en línea y el cliente se sirve desde un endpoint propio.
    header(
        "Content-Security-Policy: default-src 'self'; base-uri 'self'; object-src 'none'; "
        . "frame-ancestors 'self'; form-action 'self'; img-src 'self'; style-src 'self' 'unsafe-inline'; "
        . "script-src 'self'; font-src 'self'; connect-src 'self'"
    );

    if (isHttps($config)) {
        header('Strict-Transport-Security: max-age=31536000');
    }
}

/**
 * Genera los .htaccess que protegen las carpetas de datos y de subidas.
 * Devuelve un mapa ruta => contenido.
 */
function htaccessFiles(array $config): array {
    $denyAuthz = <<<'HTACCESS'
<IfModule mod_authz_core.c>
    Require all denied
</IfModule>
<IfModule !mod_authz_core.c>
    Order allow,deny
    Deny from all
</IfModule>
HTACCESS;

    return [
        $config['uploadfolder'] . '.htaccess' => <<<HTACCESS
# Tenma-htaccess-version: 14
Options -ExecCGI -Indexes -Includes
RemoveHandler .php .php3 .php4 .php5 .php7 .phtml .pl .py .cgi .sh .asp .aspx .shtml
AddType text/plain .php .php3 .php4 .php5 .php7 .phtml .pl .py .cgi .sh .asp .aspx .shtml

<IfModule mod_php.c>
    php_flag engine off
</IfModule>

<FilesMatch "\.(php\d?|phtml|pl|py|cgi|sh|asp|aspx|shtml|exe|htm|html)$">
{$denyAuthz}
</FilesMatch>

<IfModule mod_headers.c>
    Header always set X-Content-Type-Options "nosniff"
    Header always set Content-Security-Policy "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox"
</IfModule>
HTACCESS,

        $config['databasefolder'] . '.htaccess' => <<<HTACCESS
# Tenma-htaccess-version: 14
Options -Indexes
{$denyAuthz}
HTACCESS,

        '.htaccess' => <<<HTACCESS
# Tenma-htaccess-version: 14
Options -Indexes

<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteRule ^$ index.php?view=home [L,QSA]
    RewriteRule ^reglas/?$ index.php?view=rules [L,QSA]
    RewriteRule ^ayuda/?$ index.php?view=help [L,QSA]
    RewriteRule ^privacidad/?$ index.php?view=privacy [L,QSA]
    RewriteRule ^donaciones/?$ index.php?view=donate [L,QSA]
    RewriteRule ^noticias/?$ index.php?view=news [L,QSA]
    RewriteRule ^contacto/?$ index.php?view=contact [L,QSA]
    RewriteRule ^rules/?$ index.php?view=rules [L,QSA]
    RewriteRule ^help/?$ index.php?view=help [L,QSA]
    RewriteRule ^privacy/?$ index.php?view=privacy [L,QSA]
    RewriteRule ^overboard/pagina/([0-9]+)/?$ index.php?view=overboard&p=$1 [L,QSA]
    RewriteRule ^overboard(?:/page/([0-9]+))?/?$ index.php?view=overboard&p=$1 [L,QSA]
    RewriteRule ^([a-z0-9]+)/archivados/?$ index.php?view=archive&board=$1 [L,QSA]
    RewriteRule ^([a-z0-9]+)/pagina/([0-9]+)/?$ index.php?view=board&board=$1&p=$2 [L,QSA]
    RewriteRule ^([a-z0-9]+)/page/([0-9]+)/?$ index.php?view=board&board=$1&p=$2 [L,QSA]
    RewriteRule ^hilo/([0-9]+)/?$ index.php?view=thread&num=$1 [L,QSA]
    RewriteRule ^thread/([0-9]+)/?$ index.php?view=thread&num=$1 [L,QSA]
    RewriteRule ^([a-z0-9]+)/?$ index.php?view=board&board=$1 [L,QSA]

    # Compatibilidad con enlaces existentes.
    RewriteRule ^index\.html$ index.php?view=home [L,QSA]
    RewriteRule ^rules\.html$ index.php?view=rules [L,QSA]
    RewriteRule ^help\.html$ index.php?view=help [L,QSA]
    RewriteRule ^overboard(?:-([0-9]+))?\.html$ index.php?view=overboard&p=$1 [L,QSA]
    RewriteRule ^board-([a-z0-9]+)(?:-([0-9]+))?\.html$ index.php?view=board&board=$1&p=$2 [L,QSA]
    RewriteRule ^thread-([0-9]+)\.html$ index.php?view=thread&num=$1 [L,QSA]
    RewriteRule ^threads/([0-9]+)/?$ index.php?view=thread&num=$1 [L,QSA]
    RewriteRule ^threads/([0-9]+)/(.*)$ index.php?view=thread&num=$1 [L,QSA]
</IfModule>

<FilesMatch "\.(sqlite|sqlite3|db|db3|sql|bak|backup|log|ini|conf|env|lock|secret|sh)$">
{$denyAuthz}
</FilesMatch>

<FilesMatch "^PASS\.txt$">
{$denyAuthz}
</FilesMatch>

<FilesMatch "^\.(?!htaccess$)">
{$denyAuthz}
</FilesMatch>

<IfModule mod_headers.c>
    Header always set X-Content-Type-Options "nosniff"
    Header always set X-Frame-Options "SAMEORIGIN"
    Header always set Referrer-Policy "same-origin"
    Header always set Permissions-Policy "camera=(), microphone=(), geolocation=()"
    Header always set Content-Security-Policy "default-src 'self'; base-uri 'self'; object-src 'none'; frame-ancestors 'self'; form-action 'self'; img-src 'self'; style-src 'self' 'unsafe-inline'; script-src 'self'; font-src 'self'; connect-src 'self'"
</IfModule>
HTACCESS,
    ];
}

/**
 * Escribe los .htaccess solo cuando faltan o cuando cambia su versión.
 */
function syncHtaccessFiles(array $config): void {
    foreach (htaccessFiles($config) as $path => $content) {
        $needsWrite = !is_file($path);
        if (!$needsWrite) {
            $existing = (string)@file_get_contents($path);
            $needsWrite = strpos($existing, 'Tenma-htaccess-version: 14') === false;
        }
        if ($needsWrite) {
            writeFileAtomic($path, $content);
        }
    }
}

/* =============================================================================
 * 4. RUTAS Y URLs
 * ========================================================================== */

/**
 * Ruta base de la aplicación a partir de SCRIPT_NAME (sin barra final).
 */
function siteBasePath(): string {
    $scriptName = isset($_SERVER['SCRIPT_NAME']) ? str_replace('\\', '/', (string)$_SERVER['SCRIPT_NAME']) : '';
    // dirname() usa el separador de la plataforma (en Windows devuelve "\"),
    // así que se normaliza antes de recortar para no generar URLs como "\/x".
    $scriptDir = str_replace('\\', '/', dirname($scriptName));
    $scriptDir = rtrim($scriptDir, '/');
    return $scriptDir === '' || $scriptDir === '.' ? '' : $scriptDir;
}

/**
 * Construye una URL absoluta de ruta (sin esquema ni host) para el sitio.
 */
function siteUrl(string $path = ''): string {
    $base = siteBasePath();
    $path = '/' . ltrim($path, '/');
    return $base === '' ? $path : $base . $path;
}

function requestHostName(): string {
    $host = strtolower(trim((string)($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? '')));
    if ($host === '') {
        return '';
    }

    $name = parse_url('http://' . $host, PHP_URL_HOST);
    if (!is_string($name) || $name === '') {
        return '';
    }

    $name = strtolower($name);
    return preg_match('/\A[\[\]a-z0-9.\-]+\z/', $name) === 1 ? $name : '';
}

/**
 * Ruta de la cookie de sesión/administración, limitada al subdirectorio de
 * la aplicación cuando no está en la raíz del dominio.
 */
function cookiePath(): string {
    $base = siteBasePath();
    return $base === '' ? '/' : $base . '/';
}

function pageUrl(string $view, array $parameters = []): string {
    if ($view === 'home') {
        return siteUrl('');
    }
    if ($view === 'rules' || $view === 'help' || $view === 'privacy' || $view === 'donate' || $view === 'news' || $view === 'contact') {
        $paths = [
            'rules' => 'reglas',
            'help' => 'ayuda',
            'privacy' => 'privacidad',
            'donate' => 'donaciones',
            'news' => 'noticias',
            'contact' => 'contacto',
        ];
        return siteUrl($paths[$view] . '/');
    }
    if ($view === 'overboard') {
        $page = max(0, (int)($parameters['p'] ?? 0));
        return siteUrl('overboard/' . ($page > 0 ? 'pagina/' . $page . '/' : ''));
    }
    if ($view === 'archive') {
        $slug = (string)($parameters['board'] ?? '');
        if (preg_match('/\A[a-z0-9]+\z/', $slug) === 1) {
            return siteUrl($slug . '/archivados/');
        }
    }
    if ($view === 'board') {
        $slug = (string)($parameters['board'] ?? '');
        if (preg_match('/\A[a-z0-9]+\z/', $slug) === 1) {
            $page = max(0, (int)($parameters['p'] ?? 0));
            return siteUrl($slug . '/' . ($page > 0 ? 'pagina/' . $page . '/' : ''));
        }
    }
    if ($view === 'thread') {
        $num = max(0, (int)($parameters['num'] ?? 0));
        if ($num > 0) {
            return siteUrl('hilo/' . $num . '/');
        }
    }

    return siteUrl('index.php') . '?' . http_build_query(['view' => $view] + $parameters);
}

function threadUrl(int $num): string {
    return pageUrl('thread', ['num' => $num]);
}

/**
 * Devuelve los tablones disponibles, indexados por su slug.
 */
function boardDefinitions(array $config): array {
    $boards = [];
    foreach (($config['boards'] ?? []) as $board) {
        if (!is_array($board)
            || !isset($board['slug'], $board['name'], $board['description'])
            || !is_string($board['slug'])
            || preg_match('/\A[a-z0-9]+\z/', $board['slug']) !== 1) {
            continue;
        }
        $boards[$board['slug']] = $board;
    }
    return $boards;
}

function boardFlagHtml(array $board): string {
    $flag = $board['flag'] ?? null;
    if ($flag === null || $flag === '') {
        return '';
    }
    if (!is_string($flag) || preg_match('/\A[a-z]{2}\z/', $flag) !== 1) {
        throw new RuntimeException('Código de bandera inválido en el tablón ' . (string)($board['slug'] ?? ''));
    }

    $flagPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'imgs' . DIRECTORY_SEPARATOR
        . 'flags' . DIRECTORY_SEPARATOR . $flag . '.svg';
    if (!is_file($flagPath)) {
        throw new RuntimeException('No se encontró el archivo de bandera para el tablón ' . (string)($board['slug'] ?? ''));
    }

    return '<img class="board-flag" src="' . e(siteUrl('imgs/flags/' . $flag . '.svg'))
        . '" alt="" aria-hidden="true">';
}

/**
 * Construye la URL dinámica de un tablón.
 */
function boardUrl(string $slug, int $page = 0): string {
    return pageUrl('board', ['board' => $slug, 'p' => $page]);
}

function archiveUrl(string $slug): string {
    return pageUrl('archive', ['board' => $slug]);
}

/**
 * Construye los enlaces descriptivos de los tablones para el menú lateral.
 */
function boardSidebarHtml(array $config, string $currentSlug = ''): string {
    $links = '';
    foreach (boardDefinitions($config) as $slug => $board) {
        $current = $slug === $currentSlug ? ' aria-current="page"' : '';
        $links .= '<a class="site-sidebar-board" href="' . e(boardUrl($slug)) . '"' . $current . '>'
            . '<span>' . boardFlagHtml($board) . '/' . e($slug) . '/ - ' . e((string)$board['name']) . '</span>'
            . '<small>' . e((string)$board['description']) . '</small></a>';
    }
    return $links;
}

/**
 * Indica si la petición se sirve por HTTPS. Solo confía en cabeceras de proxy
 * si la IP de origen figura como proxy de confianza.
 */
function isHttps(array $config): bool {
    if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if ((int)($_SERVER['SERVER_PORT'] ?? 0) === 443) {
        return true;
    }
    $remote = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    if ($remote !== '' && isTrustedProxy($remote, $config)
        && strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https') {
        return true;
    }
    return false;
}

/* =============================================================================
 * 5. IP, PROXIES Y SECRETOS
 * ========================================================================== */

/**
 * Comprueba si una IP pertenece a un rango CIDR (IPv4 o IPv6).
 */
function ipMatchesCidr(string $ip, string $cidr): bool {
    $ipBin = @inet_pton($ip);
    if ($ipBin === false) {
        return false;
    }

    if (strpos($cidr, '/') === false) {
        $subnetBin = @inet_pton($cidr);
        return $subnetBin !== false && strlen($ipBin) === strlen($subnetBin) && $ipBin === $subnetBin;
    }

    [$subnet, $bits] = explode('/', $cidr, 2);
    if ($subnet === '' || !ctype_digit($bits)) {
        return false;
    }
    $subnetBin = @inet_pton($subnet);
    if ($subnetBin === false || strlen($ipBin) !== strlen($subnetBin)) {
        return false;
    }

    $bits = (int)$bits;
    if ($bits > strlen($ipBin) * 8) {
        return false;
    }

    $bytes     = intdiv($bits, 8);
    $remainder = $bits % 8;
    if ($bytes > 0 && substr($ipBin, 0, $bytes) !== substr($subnetBin, 0, $bytes)) {
        return false;
    }
    if ($remainder > 0) {
        $mask = ~(0xFF >> $remainder) & 0xFF;
        if ((ord($ipBin[$bytes]) & $mask) !== (ord($subnetBin[$bytes]) & $mask)) {
            return false;
        }
    }
    return true;
}

/**
 * Indica si una IP de origen está en la lista de proxies inversos de confianza.
 */
function isTrustedProxy(string $remoteAddr, array $config): bool {
    $trustedProxies = $config['trustedproxies'] ?? [];
    if (!is_array($trustedProxies)) {
        return false;
    }
    foreach ($trustedProxies as $cidr) {
        if (is_string($cidr) && ipMatchesCidr($remoteAddr, $cidr)) {
            return true;
        }
    }
    return false;
}

/**
 * Determina la IP real del visitante. Solo se confía en cabeceras como
 * CF-Connecting-IP o X-Forwarded-For cuando la petición llega desde un proxy
 * declarado en 'trustedproxies'; en caso contrario se usa REMOTE_ADDR para
 * impedir que un cliente falsifique su IP y evada baneos.
 */
function clientIp(array $config): string {
    $remote = (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    if (!empty($config['trustedproxies']) && isTrustedProxy($remote, $config)) {
        foreach (['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR'] as $header) {
            if (!empty($_SERVER[$header])) {
                $candidate = trim(explode(',', (string)$_SERVER[$header])[0]);
                if (filter_var($candidate, FILTER_VALIDATE_IP)) {
                    return $candidate;
                }
            }
        }
    }
    return $remote;
}

/**
 * Carga (creando si hace falta) un secreto local de 32 bytes. Se usa para
 * derivar el hash de IP y para firmar la sesión de administración. Sin estos
 * secretos, los hashes serían reversibles o falsificables.
 */
function loadOrCreateSecret(string $path, string $label): string {
    ensureDir(dirname($path), 0700);

    $lock = @fopen($path . '.lock', 'c');
    if ($lock === false) {
        throw new RuntimeException('No se pudo abrir el bloqueo del secreto de ' . $label . '.');
    }
    if (!flock($lock, LOCK_EX)) {
        fclose($lock);
        throw new RuntimeException('No se pudo bloquear el secreto de ' . $label . '.');
    }

    try {
        if (!is_file($path)) {
            $newSecret = bin2hex(random_bytes(32));
            if (file_put_contents($path, $newSecret, LOCK_EX) !== strlen($newSecret)) {
                throw new RuntimeException('No se pudo guardar el secreto de ' . $label . '.');
            }
            @chmod($path, 0600);
        }

        $secret = file_get_contents($path);
        if ($secret === false || preg_match('/\A[a-f0-9]{64}\z/', $secret) !== 1) {
            throw new RuntimeException('El secreto de ' . $label . ' no se pudo leer o no tiene un formato válido.');
        }
        return $secret;
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}

function ipHashSecret(array $config): string {
    return loadOrCreateSecret(rtrim($config['databasefolder'], '/') . '/iphash.secret', 'IP');
}

function adminSessionSecret(array $config): string {
    return loadOrCreateSecret(rtrim($config['databasefolder'], '/') . '/admin.secret', 'administración');
}

/**
 * Compara un hash guardado con el actual y con el heredado (SHA-1 sin pepper)
 * para no perder baneos creados por versiones anteriores.
 */
function matchesClientIpHash(string $storedHash, string $currentHash, string $legacyHash): bool {
    return hash_equals($storedHash, $currentHash) || hash_equals($storedHash, $legacyHash);
}

/* =============================================================================
 * 6. SESIÓN Y AUTENTICACIÓN DE ADMINISTRACIÓN
 * ========================================================================== */

/**
 * Inicia la sesión de administración con cookies endurecidas. No se inicia
 * para visitantes anónimos: solo el panel la necesita (CSRF).
 */
function startAdminSession(array $config): void {
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_secure', isHttps($config) ? '1' : '0');
    ini_set('session.cookie_samesite', 'Lax');
    ini_set('session.cache_limiter', 'nocache');

    session_name('tenma_admin');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => cookiePath(),
        'domain'   => '',
        'secure'   => isHttps($config),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    if (!session_start()) {
        throw new RuntimeException('No se pudo iniciar la sesión de administración.');
    }
}

/**
 * Hash de la contraseña de administración. Permite definirlo por variable de
 * entorno (TENMA_ADMIN_PASSWORD_HASH) para no guardarlo en el archivo.
 */
function adminPasswordHash(array $config): string {
    $environmentHash = getenv('TENMA_ADMIN_PASSWORD_HASH');
    if (is_string($environmentHash) && preg_match('/\A\$(2[aby]|argon2i|argon2id)\$/', $environmentHash) === 1) {
        return $environmentHash;
    }
    return (string)$config['adminpasswordhash'];
}

function adminCookieOptions(array $config, int $expires = 0): array {
    return [
        'expires'  => $expires,
        'path'     => cookiePath(),
        'domain'   => '',
        'secure'   => isHttps($config),
        'httponly' => true,
        'samesite' => 'Lax',
    ];
}

/**
 * Token de sesión firmado con caducidad: "<expiración>.<firma HMAC>".
 * Incluye el hash de la contraseña, de modo que cambiarla invalida todas las
 * cookies emitidas anteriormente.
 */
function adminSessionToken(array $config, int $expiresAt): string {
    $payload = $config['adminusername'] . '|' . $expiresAt . '|'
        . hash('sha256', adminPasswordHash($config));
    return $expiresAt . '.' . hash_hmac('sha256', $payload, adminSessionSecret($config));
}

/**
 * Emite/renueva la cookie de administración (caducidad deslizante).
 */
function issueAdminCookie(array $config): void {
    $ttl = max(300, (int)($config['adminsessionttl'] ?? 43200));
    $token = adminSessionToken($config, time() + $ttl);
    setcookie($config['managecookie'], $token, adminCookieOptions($config));
}

/**
 * Comprueba la cookie de administración: firma válida y sin caducar.
 */
function isAdminAuthenticated(array $config): bool {
    $cookie = $_COOKIE[$config['managecookie']] ?? '';
    if (!is_string($cookie) || $cookie === '') {
        return false;
    }

    $parts = explode('.', $cookie, 2);
    if (count($parts) !== 2 || !ctype_digit($parts[0])) {
        return false;
    }

    $expiresAt = (int)$parts[0];
    if ($expiresAt < time()) {
        return false;
    }

    return hash_equals(adminSessionToken($config, $expiresAt), $cookie);
}

/**
 * Fuerza la invalidación de todas las cookies de administrador emitidas.
 */
function rotateAdminSessionSecret(array $config): void {
    $path = rtrim($config['databasefolder'], '/') . '/admin.secret';
    ensureDir(dirname($path), 0700);

    $lock = fopen($path . '.lock', 'c');
    if ($lock === false) {
        throw new RuntimeException('No se pudo abrir el bloqueo del secreto de administración.');
    }
    if (!flock($lock, LOCK_EX)) {
        fclose($lock);
        throw new RuntimeException('No se pudo bloquear el secreto de administración.');
    }

    try {
        $newSecret = bin2hex(random_bytes(32));
        if (file_put_contents($path, $newSecret, LOCK_EX) !== strlen($newSecret)) {
            throw new RuntimeException('No se pudo renovar el secreto de administración.');
        }
        @chmod($path, 0600);
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}

function generateAdminCsrfToken(array $config): string {
    startAdminSession($config);

    if (empty($_SESSION['tenma_admin_csrf']) || !is_string($_SESSION['tenma_admin_csrf'])) {
        $_SESSION['tenma_admin_csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['tenma_admin_csrf'];
}

function verifyAdminCsrfToken(array $config, $token): bool {
    startAdminSession($config);

    $expected = $_SESSION['tenma_admin_csrf'] ?? '';
    return is_string($expected) && $expected !== '' && is_string($token) && hash_equals($expected, $token);
}

/**
 * Comprueba que una petición POST provenga del mismo sitio. Es una defensa
 * CSRF adicional para los formularios públicos (reportes y borrado), que no
 * tienen sesión ni token propio.
 */
function assertSameOriginRequest(array $config): void {
    if (!isPostRequest()) {
        return;
    }

    $fetchSite = strtolower(trim((string)($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '')));
    if ($fetchSite !== '' && !in_array($fetchSite, ['same-origin', 'same-site', 'none'], true)) {
        showError($config, 'La solicitud fue bloqueada por seguridad. Recarga la página e inténtalo de nuevo.', 403);
    }

    $host = requestHostName();
    if ($host === '') {
        return;
    }

    $origin = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
    if ($origin !== '' && $origin !== 'null') {
        $originParts = parse_url($origin);
        $originScheme = is_array($originParts) ? strtolower((string)($originParts['scheme'] ?? '')) : '';
        $originHost = is_array($originParts) ? strtolower((string)($originParts['host'] ?? '')) : '';
        if ($originHost === '' || $originHost !== $host) {
            showError($config, 'La solicitud fue bloqueada por seguridad. Recarga la página e inténtalo de nuevo.', 403);
        }
        $expectedScheme = isHttps($config) ? 'https' : 'http';
        if ($originScheme !== $expectedScheme) {
            showError($config, 'La solicitud fue bloqueada por seguridad. Recarga la página e inténtalo de nuevo.', 403);
        }
        return;
    }

    $referer = (string)($_SERVER['HTTP_REFERER'] ?? '');
    if ($referer !== '') {
        $refererParts = parse_url($referer);
        $refererScheme = is_array($refererParts) ? strtolower((string)($refererParts['scheme'] ?? '')) : '';
        $refererHost = is_array($refererParts) ? strtolower((string)($refererParts['host'] ?? '')) : '';
        if ($refererHost === '' || $refererHost !== $host) {
            showError($config, 'La solicitud fue bloqueada por seguridad. Recarga la página e inténtalo de nuevo.', 403);
        }
        $expectedScheme = isHttps($config) ? 'https' : 'http';
        if ($refererScheme !== $expectedScheme) {
            showError($config, 'La solicitud fue bloqueada por seguridad. Recarga la página e inténtalo de nuevo.', 403);
        }
        return;
    }

    showError($config, 'La solicitud fue bloqueada por seguridad. Recarga la página e inténtalo de nuevo.', 403);
}

/**
 * Valida una ruta de retorno interna para evitar redirecciones abiertas.
 */
function isSafeReturnPath(string $path): bool {
    if ($path === '' || $path[0] !== '/') {
        return false;
    }
    if (strpos($path, '//') === 0 || strpos($path, '\\') !== false) {
        return false;
    }
    if (preg_match('/[\x00-\x1F\x7F]/', $path) === 1) {
        return false;
    }
    return preg_match('#\A/[A-Za-z0-9._~!$&\'()*+,;=:@%/?-]*\z#', $path) === 1;
}

