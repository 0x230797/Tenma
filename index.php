<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/app/Support.php';
require_once __DIR__ . '/app/Database.php';
require_once __DIR__ . '/app/Rendering.php';
require_once __DIR__ . '/app/Assets.php';
require_once __DIR__ . '/app/Pages.php';
require_once __DIR__ . '/app/Controllers.php';
require_once __DIR__ . '/app/Bootstrap.php';

handleAssetRequest($config);

$ip             = clientIp($config);
$hashedip       = substr(hash_hmac('sha256', $ip, ipHashSecret($config)), 0, IP_HASH_LENGTH);
$legacyhashedip = substr(sha1($ip), 0, IP_HASH_LENGTH);
$mode           = inputString($_GET, 'mode');

enforceBan($config, $hashedip, $legacyhashedip);

if (isPostRequest() && empty($_POST) && empty($_FILES) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    showError($config, 'La solicitud supera el tamaño máximo permitido por el servidor.', 413);
}

if ($mode === 'report') {
    handleReportRequest($config, $hashedip);
}

handleDeleteRequest($config, $hashedip, $legacyhashedip);

if ($mode === 'manage') {
    handleAdminRequest($config, $hashedip, $legacyhashedip);
}

enforceBoardLock($config);
handlePublishRequest($config, $hashedip, $legacyhashedip);
handlePageRequest($config);
