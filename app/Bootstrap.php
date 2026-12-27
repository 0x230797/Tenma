<?php
/* =============================================================================
 * 2. ARRANQUE Y ENDURECIMIENTO
 * ========================================================================== */

error_reporting(E_ALL);
ini_set('display_errors', '0');   // nunca mostrar trazas al visitante
ini_set('log_errors', '1');
ini_set('default_charset', 'UTF-8');

if (function_exists('mb_internal_encoding')) {
    mb_internal_encoding('UTF-8');
}
global $config;
date_default_timezone_set((string)$config['timezone']);
$siteName = (string)($config['title'] ?: 'Tenma');

// Resolver siempre las rutas relativas desde el directorio de la aplicación.
// Así el comportamiento no depende del directorio de trabajo de Apache/PHP.
if (getcwd() !== dirname(__DIR__)) {
    @chdir(dirname(__DIR__));
}

/**
 * Manejo global de errores no controlados: registra el detalle y muestra una
 * página genérica para no filtrar rutas, consultas SQL ni versiones.
 */
set_exception_handler(static function (Throwable $error): void {
    error_log('[Tenma] ' . get_class($error) . ': ' . $error->getMessage()
        . ' en ' . $error->getFile() . ':' . $error->getLine());

    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store');
    }

    echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1.0">'
        . '<title>Error</title><link rel="stylesheet" href="index.php?asset=css"></head><body class="fatal-error-page">'
        . '<h1>Ha ocurrido un error</h1>'
        . '<p>No se pudo completar la operación. Inténtalo de nuevo en unos minutos.</p>'
        . '</body></html>';
});

// Mínimos corregidos para CVE-2026-151113 y CVE-2026-150630 por rama.
$minimumPhpVersions = [
    '8.3' => '8.3.38',
    '8.4' => '8.4.29',
    '8.5' => '8.5.14',
    '8.6' => '8.6.1',
];
$phpBranch = PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION;
$minimumPhpVersion = $minimumPhpVersions[$phpBranch] ?? '8.6.1';
if (version_compare(PHP_VERSION, $minimumPhpVersion, '<')) {
    die($siteName . ' requiere PHP con los parches de seguridad actuales (mínimos por rama: 8.3.38, 8.4.29, 8.5.14 o 8.6.1). Versión detectada: ' . PHP_VERSION);
}

foreach (['pdo_sqlite', 'mbstring'] as $requiredExtension) {
    if (!extension_loaded($requiredExtension)) {
        die($siteName . ' requiere la extensión de PHP "' . $requiredExtension . '", que no está activa en este servidor.');
    }
}

sendSecurityHeaders($config);

try {
    ensureDir($config['uploadfolder'], 0755);
    ensureDir($config['databasefolder'], 0700);
    syncHtaccessFiles($config);
} catch (RuntimeException $setupError) {
    error_log('[Tenma] Error de preparación: ' . $setupError->getMessage());
    die($siteName . ' no pudo preparar sus carpetas de datos. Revisa los permisos de escritura del proyecto.');
}

