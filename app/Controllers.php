<?php
/* =============================================================================
 * 13. CONTROLADORES DE PETICIONES
 * ========================================================================== */

/**
 * Traduce los códigos de error de subida de PHP a mensajes comprensibles.
 */
function getUploadErrorMessage(int $errorCode): string {
    switch ($errorCode) {
        case UPLOAD_ERR_INI_SIZE:
            return 'El archivo supera el límite permitido por el servidor.';
        case UPLOAD_ERR_FORM_SIZE:
            return 'El archivo supera el límite permitido por el formulario.';
        case UPLOAD_ERR_PARTIAL:
            return 'La subida se interrumpió antes de completarse.';
        case UPLOAD_ERR_NO_FILE:
            return 'No se seleccionó ningún archivo.';
        case UPLOAD_ERR_NO_TMP_DIR:
            return 'No hay un directorio temporal disponible para la subida.';
        case UPLOAD_ERR_CANT_WRITE:
            return 'No se pudo escribir el archivo en disco.';
        case UPLOAD_ERR_EXTENSION:
            return 'Una extensión de PHP detuvo la subida.';
        default:
            return 'Ocurrió un error desconocido al subir el archivo.';
    }
}

/**
 * Valida y guarda una imagen subida. Devuelve el nombre final, el tamaño real
 * y el MIME. Comprueba que el archivo venga de una subida real, que sea una
 * imagen, sus dimensiones y su tamaño; el nombre se genera al azar para evitar
 * colisiones y extensiones peligrosas.
 */
function storeUploadedImage(array $config, array $file): array {
    if (!isset($file['error']) || !is_int($file['error'])) {
        throw new RuntimeException('La información del archivo no es válida.');
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException(getUploadErrorMessage((int)$file['error']));
    }

    $tmpName = $file['tmp_name'] ?? '';
    if (!is_string($tmpName) || $tmpName === '' || !is_uploaded_file($tmpName) || !is_readable($tmpName)) {
        throw new RuntimeException('El archivo no pasó la validación de subida.');
    }

    // Tamaño real en disco; no se confía en el tamaño declarado por el cliente.
    $fileSize = @filesize($tmpName);
    if ($fileSize === false || $fileSize <= 0) {
        throw new RuntimeException('No se pudo comprobar el tamaño de la imagen.');
    }
    if ($fileSize > $config['maximagesize']) {
        throw new RuntimeException('La imagen supera el tamaño máximo de 3 MB.');
    }

    // getimagesize() valida la cabecera real, no solo el MIME declarado.
    $imageInfo = @getimagesize($tmpName);
    if ($imageInfo === false) {
        throw new RuntimeException('El archivo no es una imagen válida.');
    }

    $mimeType = (string)($imageInfo['mime'] ?? '');
    if (!in_array($mimeType, $config['allowedtypes'], true)) {
        throw new RuntimeException('Tipo de imagen no permitido. Usa JPG, PNG, GIF o WEBP.');
    }

    $width  = (int)($imageInfo[0] ?? 0);
    $height = (int)($imageInfo[1] ?? 0);
    if ($width <= 0 || $height <= 0) {
        throw new RuntimeException('No se pudieron leer las dimensiones de la imagen.');
    }
    if ($width > $config['maximagewidth']
        || $height > $config['maximageheight']
        || ($width * $height) > $config['maximagepixels']) {
        throw new RuntimeException('La imagen tiene dimensiones demasiado grandes.');
    }

    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp',
    ];
    $extension = $extensions[$mimeType] ?? '';
    if ($extension === '') {
        throw new RuntimeException('Tipo de imagen no permitido.');
    }

    $targetDir = rtrim($config['uploadfolder'], '/');
    ensureDir($targetDir, 0755);

    $filename    = time() . '_' . bin2hex(random_bytes(8)) . '.' . $extension;
    $destination = $targetDir . '/' . $filename;

    if (!move_uploaded_file($tmpName, $destination)) {
        throw new RuntimeException('Error al guardar la imagen en el servidor.');
    }
    @chmod($destination, 0644);

    return [
        'filename' => $filename,
        'filesize' => $fileSize,
        'mimetype' => $mimeType,
    ];
}

/**
 * Formulario y envío de reportes de moderación.
 */
function handleReportRequest(array $config, string $hashedip): void {
    $num = inputInt($_GET, 'num');
    if ($num <= 0) {
        $num = inputInt($_POST, 'num');
    }
    if ($num <= 0) {
        showError($config, 'Publicación inválida.');
    }

    $post = getPublicPostByNum($config, $num);
    if ($post === null) {
        showError($config, 'La publicación no existe.', 404);
    }
    if ((int)$post['deleted'] !== 0) {
        showError($config, 'La publicación ya fue eliminada.');
    }
    if (!empty($post['pinned']) || !empty($post['locked']) || !empty($post['author_admin'])) {
        showError($config, 'No se pueden reportar publicaciones del administrador, fijadas o bloqueadas.');
    }

    if (isPostRequest()) {
        assertSameOriginRequest($config);

        $reason = trim(inputString($_POST, 'reason'));
        if ($reason === '') {
            showError($config, 'Debes indicar un motivo de reporte.');
        }

        // Límite por IP y por publicación para evitar inundar la moderación.
        if (!rateLimitAllow($config, 'report:' . $hashedip, (int)$config['reportspershour'], 3600)
            || !rateLimitAllow($config, 'report:' . $hashedip . ':' . $num, 3, 21600)) {
            header('Retry-After: 3600');
            showError($config, 'Has enviado demasiados reportes. Espera un rato antes de volver a intentarlo.', 429);
        }

        insertReport($config, $num, mb_substr($reason, 0, 500));
        pruneRateLimits($config);

        $content = pageHeading('Reporte enviado', 'Gracias por ayudar a mantener la comunidad.')
            . '<section class="report-form-card report-confirmation" role="status">'
            . '<h2>Reporte recibido</h2><p>Tu reporte para la publicación No.' . $num
            . ' fue enviado al equipo de moderación.</p>'
            . '<a class="report-cancel" href="' . e(pageUrl('home')) . '">Volver al inicio</a></section>';

        echo renderPage($config['title'] ?: 'Tenma', $content, $config);
        exit;
    }

    $title   = $config['title'] ?: 'Tenma';
    $content = pageHeading('Reportar publicación No.' . $num, 'Ayuda a mantener la comunidad segura y respetuosa.')
        . '<section class="report-form-card">'
        . '<form class="report-form" method="POST" action="' . e(siteUrl($config['tenmafile'])) . '?mode=report&amp;num=' . $num . '">'
        . '<label class="report-form-title" for="report-reason">Motivo del reporte</label>'
        . '<p>Antes de enviar un reporte, asegúrate de que la publicación infrinja las <a href="' . e(pageUrl('rules')) . '">reglas</a>. No reportes contenido solo porque no estés de acuerdo con él.</p>'
        . '<textarea id="report-reason" name="reason" maxlength="500" placeholder="Explica brevemente qué regla incumple esta publicación." autocomplete="off" required></textarea>'
        . '<div class="report-form-actions"><a class="report-cancel" href="' . e(pageUrl('home')) . '">Cancelar</a>'
        . '<button class="report-submit" type="submit">Enviar reporte</button></div></form></section>';

    echo renderPage($title, $content, $config);
    exit;
}

/**
 * Eliminación de publicaciones por parte de su autor (dentro de los primeros
 * 30 segundos) o del administrador.
 */
function handleDeleteRequest(array $config, string $hashedip, string $legacyhashedip): void {
    if (!isPostRequest() || !isset($_POST['delete_posts'])) {
        return;
    }

    assertSameOriginRequest($config);

    $postNumbers = is_array($_POST['delete_posts']) ? $_POST['delete_posts'] : [$_POST['delete_posts']];
    $isAdmin     = isAdminAuthenticated($config);
    $expiredPostIds = [];

    foreach ($postNumbers as $postNumber) {
        if (!is_string($postNumber) || !ctype_digit($postNumber) || (int)$postNumber <= 0) {
            continue;
        }

        $num  = (int)$postNumber;
        $post = getPostByNum($config, $num);
        if ($post === null || (int)$post['deleted'] !== 0) {
            continue;
        }

        $age = time() - (int)$post['now'];
        $isAuthorWithinDeletionWindow = $age >= 0 && $age <= 30
            && matchesClientIpHash((string)$post['postiphash'], $hashedip, $legacyhashedip);

        if ($isAdmin || $isAuthorWithinDeletionWindow) {
            deletePostCompletely($config, $num);
        } elseif ($age > 30) {
            $expiredPostIds[$num] = $num;
        }
    }

    $returnTo = inputString($_POST, 'return_to', boardUrl('hc'));
    if (!isSafeReturnPath($returnTo)) {
        $returnTo = boardUrl('hc');
    }

    if ($expiredPostIds !== []) {
        $postIds = implode(', ', array_values($expiredPostIds));
        $message = count($expiredPostIds) === 1
            ? 'No puedes eliminar la publicación No. ' . $postIds . ' porque se excedió el tiempo límite de 30 segundos.'
            : 'No puedes eliminar las publicaciones No. ' . $postIds . ' porque se excedió el tiempo límite de 30 segundos.';

        $content = '<div class="delete-expired-message">'
            . '<p class="error-message">' . e($message) . '</p>'
            . '<p class="delete-expired-return"><a href="' . e($returnTo) . '">Volver</a></p>'
            . '</div>';

        echo renderPage($config['title'] ?: 'Tenma', $content, $config);
        exit;
    }

    header('Location: ' . $returnTo, true, 303);
    exit;
}

/**
 * Panel de administración: acceso, reportes, baneos, publicaciones y ajustes.
 */
function handleAdminRequest(array $config, string $hashedip, string $legacyhashedip): void {
    startAdminSession($config);

    if (!headers_sent()) {
        header('X-Robots-Tag: noindex, nofollow');
        header('Cache-Control: no-store');
    }

    $csrfToken = generateAdminCsrfToken($config);
    $canManage = false;

    // ---- Acceso ----
    if (isPostRequest() && isset($_POST['managepassword'])) {
        assertSameOriginRequest($config);

        if (!verifyAdminCsrfToken($config, inputString($_POST, 'csrf_token'))) {
            showError($config, 'La sesión de administración ha caducado. Recarga la página e inténtalo de nuevo.', 403);
        }

        checkLoginRateLimit($config, $hashedip);

        $username = inputString($_POST, 'manageusername');
        $password = inputString($_POST, 'managepassword');
        $hash     = adminPasswordHash($config);

        if (!$config['allowdefaultadminpassword'] && hash_equals(DEFAULT_ADMIN_PASSWORD_HASH, $hash)) {
            showError($config, 'El acceso está bloqueado mientras siga configurada la contraseña de administrador de ejemplo.', 403);
        }

        // Se evalúan ambos factores siempre para no revelar por tiempos si el
        // nombre de usuario existe.
        $validUser = hash_equals((string)$config['adminusername'], trim($username));
        $validPass = password_verify($password, $hash);

        if ($validUser && $validPass) {
            clearLoginAttempts($config, $hashedip);
            session_regenerate_id(true);
            issueAdminCookie($config);
            header('Location: ' . siteUrl($config['tenmafile']) . '?mode=manage', true, 303);
            exit;
        }

        registerFailedLogin($config, $hashedip);
        showError($config, 'Usuario o contraseña incorrectos.', 401);
    } elseif (isAdminAuthenticated($config)) {
        $canManage = true;
        // Renueva la caducidad de la cookie en cada visita (sesión deslizante),
        // salvo cuando la propia petición es el cierre de sesión.
        if (!(isPostRequest() && isset($_POST['logout']))) {
            issueAdminCookie($config);
        }
    }

    if (!$canManage) {
        $title = ($config['title'] ?: 'Tenma') . ' - Admin';

        $content = '<div class="admin-login">
<h1 class="admin-login-title">' . e($config['title'] ?: 'Tenma') . '</h1>
<hr>
<h2 class="admin-login-subtitle">Acceso de administrador</h2>
<form method="POST" action="' . e(siteUrl($config['tenmafile'])) . '?mode=manage" class="admin-login-form">
<input type="hidden" name="csrf_token" value="' . e($csrfToken) . '">
<table class="admin-login-table"><tbody>
<tr>
  <td class="admin-login-label"><b>Usuario</b></td>
  <td><input type="text" name="manageusername" size="28" autocomplete="username" required></td>
</tr>
<tr>
  <td class="admin-login-label"><b>Contraseña</b></td>
  <td><input type="password" name="managepassword" size="28" autocomplete="current-password" required> <input class="admin-login-submit" type="submit" value="Entrar"></td>
</tr>
</tbody></table>
</form>
</div>';

        echo renderPage($title, $content, $config, ['index.php?view=home' => 'Inicio']);
        exit;
    }

    // ---- Acciones del panel (POST) ----
    if (isPostRequest() && !isset($_POST['managepassword'])) {
        assertSameOriginRequest($config);

        if (!verifyAdminCsrfToken($config, inputString($_POST, 'csrf_token'))) {
            showError($config, 'La sesión de administración ha caducado. Recarga la página e inténtalo de nuevo.', 403);
        }

        $page = inputInt($_POST, 'page');
        $tab  = inputString($_POST, 'tab', 'dashboard');
        $tab  = in_array($tab, ['dashboard', 'posts', 'pending', 'reports', 'bans', 'news', 'settings'], true) ? $tab : 'dashboard';
        $redirectFilters = '';
        if ($tab === 'reports') {
            foreach (['status', 'reason', 'from', 'to'] as $filterName) {
                $filterValue = inputString($_GET, $filterName);
                if ($filterValue !== '') {
                    $redirectFilters .= '&' . $filterName . '=' . rawurlencode($filterValue);
                }
            }
        } elseif ($tab === 'bans') {
            $filterValue = inputString($_GET, 'ban_status');
            if ($filterValue !== '') {
                $redirectFilters .= '&ban_status=' . rawurlencode($filterValue);
            }
        }

        if (isset($_POST['logout'])) {
            // Invalida de inmediato todas las cookies de administrador emitidas.
            rotateAdminSessionSecret($config);
            $_SESSION = [];
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_destroy();
            }
            setcookie($config['managecookie'], '', adminCookieOptions($config, time() - 3600));
            header('Location: ' . siteUrl($config['tenmafile']) . '?mode=manage', true, 303);
            exit;
        }

        if (isset($_POST['togglelock'])) {
            $lockPath = $config['lockfile'];
            if (is_file($lockPath)) {
                if (!@unlink($lockPath)) {
                    throw new RuntimeException('No se pudo quitar el bloqueo de publicaciones.');
                }
            } elseif (file_put_contents($lockPath, 'locked', LOCK_EX) === false) {
                throw new RuntimeException('No se pudo activar el bloqueo de publicaciones.');
            }
            header('Location: ' . siteUrl($config['tenmafile']) . '?mode=manage&tab=settings', true, 303);
            exit;
        }

        if (isset($_POST['save_notice'])) {
            $noticeMessage = inputString($_POST, 'notice_message');
            $noticeEnabled = inputString($_POST, 'notice_enabled');

            if (!in_array($noticeEnabled, ['', '1'], true)) {
                showError($config, 'El aviso no es válido.');
            }

            $noticeMessage = trim($noticeMessage);
            if (mb_strlen($noticeMessage) > $config['commentlimit']) {
                showError($config, 'El aviso no puede tener más de ' . (int)$config['commentlimit'] . ' caracteres.');
            }

            setSiteSetting($config, 'notice_message', $noticeMessage);
            setSiteSetting($config, 'notice_enabled', $noticeEnabled);
            header('Location: ' . siteUrl($config['tenmafile']) . '?mode=manage&tab=settings', true, 303);
            exit;
        }

        if (isset($_POST['save_moderation'])) {
            $moderationEnabled = inputString($_POST, 'moderation_enabled');
            if (!in_array($moderationEnabled, ['', '1'], true)) {
                showError($config, 'La configuración del modo seguro no es válida.');
            }

            setSiteSetting($config, 'moderation_enabled', $moderationEnabled);
            header('Location: ' . siteUrl($config['tenmafile']) . '?mode=manage&tab=settings', true, 303);
            exit;
        }

        if (isset($_POST['save_news'])) {
            $newsIdRaw = $_POST['news_id'] ?? '';
            if (!is_string($newsIdRaw)
                || ($newsIdRaw !== '' && (!ctype_digit($newsIdRaw) || (int)$newsIdRaw <= 0))) {
                showError($config, 'La noticia seleccionada no es válida.');
            }

            $newsTitle = trim(inputString($_POST, 'news_title'));
            $newsContent = trim(inputString($_POST, 'news_content'));
            if ($newsTitle === '' || $newsContent === '') {
                showError($config, 'Escribe un título y el contenido de la noticia.');
            }
            if (mb_strlen($newsTitle) > NEWS_TITLE_MAX_LENGTH) {
                showError($config, 'El título no puede superar ' . NEWS_TITLE_MAX_LENGTH . ' caracteres.');
            }
            if (mb_strlen($newsContent) > NEWS_CONTENT_MAX_LENGTH) {
                showError($config, 'El contenido no puede superar ' . NEWS_CONTENT_MAX_LENGTH . ' caracteres.');
            }

            if ($newsIdRaw === '') {
                createNewsPost($config, $newsTitle, $newsContent, time());
            } else {
                $newsId = (int)$newsIdRaw;
                if (getNewsPostById($config, $newsId) === null) {
                    showError($config, 'La noticia que intentas editar ya no existe.');
                }
                updateNewsPost($config, $newsId, $newsTitle, $newsContent, time());
            }

            header('Location: ' . siteUrl($config['tenmafile']) . '?mode=manage&tab=news', true, 303);
            exit;
        }

        if (isset($_POST['delete_news'])) {
            $newsId = $_POST['delete_news'];
            if (!is_string($newsId) || !ctype_digit($newsId) || (int)$newsId <= 0) {
                showError($config, 'La noticia seleccionada no es válida.');
            }
            if (!deleteNewsPost($config, (int)$newsId)) {
                showError($config, 'La noticia ya no existe o ya fue eliminada.');
            }
            header('Location: ' . siteUrl($config['tenmafile']) . '?mode=manage&tab=news', true, 303);
            exit;
        }

        if (isset($_POST['approve_post']) || isset($_POST['reject_post'])) {
            $action = isset($_POST['approve_post']) ? 'approve_post' : 'reject_post';
            $postValue = $_POST[$action];
            if (!is_string($postValue) || !ctype_digit($postValue) || (int)$postValue <= 0) {
                showError($config, 'La publicación seleccionada no es válida.');
            }

            $pendingPost = getPostByNum($config, (int)$postValue);
            if ($pendingPost === null || (int)$pendingPost['deleted'] !== 0
                || (int)($pendingPost['approved'] ?? 1) !== 0) {
                showError($config, 'La publicación ya no está pendiente de aprobación.');
            }

            if ($action === 'approve_post') {
                approvePost($config, (int)$postValue);
                if ((int)$pendingPost['parent'] === 0) {
                    enforceThreadLimits($config);
                }
            } elseif ((int)$pendingPost['parent'] === 0) {
                deleteThreadCompletely($config, (int)$postValue);
            } else {
                deletePostCompletely($config, (int)$postValue);
            }
        }

        if (isset($_POST['toggle_thread_lock']) || isset($_POST['toggle_thread_pin'])) {
            $action = isset($_POST['toggle_thread_lock']) ? 'toggle_thread_lock' : 'toggle_thread_pin';
            $threadValue = $_POST[$action];

            if (!is_string($threadValue) || !ctype_digit($threadValue) || (int)$threadValue <= 0) {
                showError($config, 'El hilo seleccionado no es válido.');
            }

            $threadNum  = (int)$threadValue;
            $threadPost = getPostByNum($config, $threadNum);
            if ($threadPost === null || (int)$threadPost['parent'] !== 0 || (int)$threadPost['deleted'] !== 0) {
                showError($config, 'El hilo seleccionado no existe o no se puede modificar.');
            }

            $flag = $action === 'toggle_thread_lock' ? 'locked' : 'pinned';
            setThreadFlag($config, $threadNum, $flag, empty($threadPost[$flag]));
        }

        if (isset($_POST['archive_thread'])) {
            $threadValue = $_POST['archive_thread'];
            if (!is_string($threadValue) || !ctype_digit($threadValue) || (int)$threadValue <= 0) {
                showError($config, 'El hilo seleccionado no es válido.');
            }

            $threadNum = (int)$threadValue;
            $threadPost = getPostByNum($config, $threadNum);
            if ($threadPost === null || (int)$threadPost['parent'] !== 0
                || (int)$threadPost['deleted'] !== 0 || (int)($threadPost['approved'] ?? 1) !== 1
                || !empty($threadPost['archived'])) {
                showError($config, 'El hilo seleccionado no existe o ya está archivado.');
            }
            if (!archiveThread($config, $threadNum, time())) {
                showError($config, 'El hilo ya no está disponible para archivar.');
            }
            enforceThreadLimits($config);
        }

        if (isset($_POST['delete'])) {
            $deleteValue = $_POST['delete'];
            if (!is_string($deleteValue) || !ctype_digit($deleteValue) || (int)$deleteValue <= 0) {
                showError($config, 'La publicación seleccionada no es válida.');
            }
            deletePostCompletely($config, (int)$deleteValue);
        }

        if (isset($_POST['delete_selected'])) {
            $selectedPosts = $_POST['selected_posts'] ?? null;
            if (!is_array($selectedPosts) || $selectedPosts === []) {
                showError($config, 'Selecciona al menos una publicación para eliminar.');
            }

            $postNumbers = [];
            foreach ($selectedPosts as $postNumber) {
                if (!is_string($postNumber) || !ctype_digit($postNumber) || (int)$postNumber <= 0) {
                    showError($config, 'La selección de publicaciones no es válida.');
                }
                $postNumbers[(int)$postNumber] = (int)$postNumber;
            }

            foreach ($postNumbers as $postNumber) {
                $selectedPost = getPostByNum($config, $postNumber);
                if ($selectedPost !== null && (int)$selectedPost['deleted'] === 0) {
                    deletePostCompletely($config, $postNumber);
                }
            }
        }

        if (isset($_POST['delete_ban'])) {
            $deleteBan = $_POST['delete_ban'];
            $parts = is_string($deleteBan) ? explode('|', $deleteBan, 2) : [];

            if (count($parts) !== 2 || !ctype_digit($parts[0]) || (int)$parts[0] <= 0
                || ($parts[1] !== '' && preg_match('/\A[a-f0-9]{16}\z/i', $parts[1]) !== 1)) {
                showError($config, 'La publicación o el hash del baneo no son válidos.');
            }

            deletePostCompletely($config, (int)$parts[0]);
            if ($parts[1] !== '') {
                addBan($config, $parts[1]);
            }
        }

        if (isset($_POST['ban']) && $_POST['ban'] !== '') {
            $durationOptions = ['3600' => 3600, '86400' => 86400, '604800' => 604800, '2592000' => 2592000, '0' => 0];
            $banValue = $_POST['ban'];
            $duration = $_POST['ban_duration'] ?? '';
            $hash = $banValue;
            $banReasonKey = null;

            if (is_string($banValue) && strpos($banValue, '|') !== false) {
                $banParts = explode('|', $banValue);
                if (count($banParts) < 2 || count($banParts) > 3) {
                    showError($config, 'La publicación seleccionada para el baneo no es válida.');
                }
                $hash = $banParts[0];
                $postValue = $banParts[1];
                if (!ctype_digit($postValue) || (int)$postValue <= 0) {
                    showError($config, 'La publicación seleccionada para el baneo no es válida.');
                }
                $banReasonKey = $postValue;
                if (isset($banParts[2])) {
                    if (!ctype_digit($banParts[2]) || (int)$banParts[2] <= 0) {
                        showError($config, 'El reporte seleccionado para el baneo no es válido.');
                    }
                    $banReasonKey = $banParts[2];
                }
                $banPost = getPostByNum($config, (int)$postValue);
                if ($banPost === null || !hash_equals((string)$banPost['postiphash'], $hash)) {
                    showError($config, 'El hash del baneo no corresponde a la publicación.');
                }
                $duration = is_array($duration) ? ($duration[$banReasonKey] ?? '') : '';
            }

            if (!is_string($duration) || !isset($durationOptions[$duration])
                || !is_string($hash) || preg_match('/\A[a-f0-9]{16}\z/i', $hash) !== 1) {
                showError($config, 'La duración o el hash del baneo no son válidos.');
            }

            $banReason = $_POST['ban_reason'] ?? '';
            if (is_array($banReason) && $banReasonKey !== null) {
                $banReason = $banReason[$banReasonKey] ?? '';
            }
            if (!is_string($banReason) || mb_strlen(trim($banReason)) > 500) {
                showError($config, 'El motivo del baneo no es válido o supera los 500 caracteres.');
            }
            addBan(
                $config,
                $hash,
                $durationOptions[$duration] === 0 ? 0 : time() + $durationOptions[$duration],
                trim($banReason)
            );
        }

        if (isset($_POST['unban']) && $_POST['unban'] !== '') {
            $hash = $_POST['unban'];
            if (!is_string($hash) || preg_match('/\A[a-f0-9]{16}\z/i', $hash) !== 1) {
                showError($config, 'El hash del baneo no es válido.');
            }
            removeBan($config, $hash);
        }

        if (isset($_POST['mark_report_reviewed']) || isset($_POST['resolve_report'])
            || isset($_POST['reopen_report']) || isset($_POST['dismiss_report'])) {
            if (isset($_POST['mark_report_reviewed'])) {
                $action = 'reviewed';
                $reportValue = $_POST['mark_report_reviewed'];
            } elseif (isset($_POST['reopen_report'])) {
                $action = 'open';
                $reportValue = $_POST['reopen_report'];
            } else {
                $action = 'resolved';
                $reportValue = $_POST['resolve_report'] ?? $_POST['dismiss_report'];
            }
            if (!is_string($reportValue) || !ctype_digit($reportValue) || (int)$reportValue <= 0) {
                showError($config, 'El reporte seleccionado no es válido.');
            }
            updateReportsStatus($config, [(int)$reportValue], $action);
        }

        if (isset($_POST['apply_bulk_reports'])) {
            $bulkAction = $_POST['bulk_action'] ?? '';
            $reportIds = $_POST['report_ids'] ?? null;
            if (!is_string($bulkAction) || !in_array($bulkAction, ['reviewed', 'resolved', 'open'], true)
                || !is_array($reportIds) || $reportIds === []) {
                showError($config, 'Selecciona reportes y una acción válida.');
            }

            $validReportIds = [];
            foreach ($reportIds as $reportId) {
                if (!is_string($reportId) || !ctype_digit($reportId) || (int)$reportId <= 0) {
                    showError($config, 'La selección de reportes no es válida.');
                }
                $validReportIds[(int)$reportId] = (int)$reportId;
            }
            updateReportsStatus($config, array_values($validReportIds), $bulkAction);
        }
        header('Location: ' . siteUrl($config['tenmafile']) . '?mode=manage&tab=' . rawurlencode($tab)
            . '&page=' . $page . $redirectFilters, true, 303);
        exit;
    }

    // ---- Panel (GET) ----
    $tab = inputString($_GET, 'tab', 'dashboard');
    $tab = in_array($tab, ['dashboard', 'posts', 'pending', 'reports', 'bans', 'news', 'settings'], true) ? $tab : 'dashboard';

    $reportStatus = inputString($_GET, 'status', 'open');
    if (!in_array($reportStatus, ['all', 'open', 'reviewed', 'resolved'], true)) {
        showError($config, 'El filtro de reportes no es válido.');
    }
    $reportReason = trim(inputString($_GET, 'reason'));
    if (mb_strlen($reportReason) > 120) {
        showError($config, 'El filtro de motivo supera los 120 caracteres.');
    }
    $reportFromDate = inputString($_GET, 'from');
    $reportToDate = inputString($_GET, 'to');
    foreach ([$reportFromDate, $reportToDate] as $reportDate) {
        if ($reportDate !== '' && preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $reportDate) !== 1) {
            showError($config, 'Una fecha del filtro no es válida.');
        }
        if ($reportDate !== '' && !checkdate((int)substr($reportDate, 5, 2), (int)substr($reportDate, 8, 2), (int)substr($reportDate, 0, 4))) {
            showError($config, 'Una fecha del filtro no es válida.');
        }
    }
    $reportFrom = $reportFromDate !== '' ? strtotime($reportFromDate . ' 00:00:00') : null;
    $reportUntil = $reportToDate !== '' ? strtotime($reportToDate . ' +1 day') : null;
    if (($reportFromDate !== '' && $reportFrom === false) || ($reportToDate !== '' && $reportUntil === false)) {
        showError($config, 'Una fecha del filtro no se pudo interpretar.');
    }
    if ($reportFrom !== null && $reportUntil !== null && $reportFrom >= $reportUntil) {
        showError($config, 'El rango de fechas de reportes no es válido.');
    }

    $banStatus = inputString($_GET, 'ban_status', 'active');
    if (!in_array($banStatus, ['all', 'active', 'expired'], true)) {
        showError($config, 'El filtro de baneos no es válido.');
    }


    $allPosts   = array_reverse(readPosts($config));
    $postsByNum = [];
    foreach ($allPosts as $post) {
        $postsByNum[(int)$post['num']] = $post;
    }

    $publishedPosts = array_values(array_filter(
        $allPosts,
        static fn(array $post): bool => (int)($post['approved'] ?? 1) === 1
    ));
    $pendingPosts = array_values(array_filter(
        $allPosts,
        static fn(array $post): bool => (int)($post['approved'] ?? 1) === 0 && (int)$post['deleted'] === 0
    ));
    $totalCount = count($publishedPosts);
    $totalPages = max(1, (int)ceil($totalCount / $config['postsperpage']));
    $pageNumber = min(inputInt($_GET, 'page'), $totalPages - 1);
    $pagePosts  = array_slice($publishedPosts, $pageNumber * $config['postsperpage'], $config['postsperpage']);
    $pendingTotalPages = max(1, (int)ceil(count($pendingPosts) / $config['postsperpage']));
    $pendingPageNumber = min(inputInt($_GET, 'page'), $pendingTotalPages - 1);
    $pendingPagePosts = array_slice($pendingPosts, $pendingPageNumber * $config['postsperpage'], $config['postsperpage']);
    $title      = ($config['title'] ?: 'Tenma') . ' - Admin';

    $content = '<div class="admin-page">
<header class="admin-heading"><h1>' . e($config['title'] ?: 'Tenma') . ' - Panel de administración</h1></header>
<hr>';

    if (hash_equals(DEFAULT_ADMIN_PASSWORD_HASH, adminPasswordHash($config))) {
        $content .= '<p class="admin-warning">Estás usando la contraseña de administrador de ejemplo. Cámbiala antes de publicar el sitio.</p>';
    }
    if (password_needs_rehash(adminPasswordHash($config), PASSWORD_DEFAULT)) {
        $content .= '<p class="admin-warning">El hash de la contraseña de administrador usa un algoritmo obsoleto; genera uno nuevo.</p>';
    }

    $reportCounts = getReportStatusCounts($config);
    $reports = $tab === 'reports'
        ? getReports($config, $reportStatus, $reportReason, $reportFrom, $reportUntil)
        : [];
    $allBans = getBans($config);
    $activeBanCount = count(array_filter($allBans, static fn(array $ban): bool =>
        (int)$ban['expires_at'] === 0 || (int)$ban['expires_at'] > time()
    ));
    $bans = $tab === 'bans' ? getBans($config, $banStatus) : $allBans;
    $visiblePostCount = count(array_filter($publishedPosts, static fn(array $post): bool =>
        (int)$post['deleted'] === 0
    ));

    $content .= '<nav class="admin-tab-nav admin-button-group" aria-label="Secciones de administración">';
    foreach ([
        'dashboard' => 'Resumen',
        'posts'    => 'Publicaciones',
        'pending'  => 'Pendientes (' . count($pendingPosts) . ')',
        'reports'  => 'Reportes (' . $reportCounts['open'] . ')',
        'bans'     => 'Baneos (' . $activeBanCount . ')',
        'news'     => 'Blog / Noticias',
        'settings' => 'Ajustes',
    ] as $tabValue => $tabLabel) {
        $current = $tab === $tabValue ? ' aria-current="page"' : '';
        $content .= '<form method="GET" action="' . e(siteUrl($config['tenmafile'])) . '">
<input type="hidden" name="mode" value="manage">
<button type="submit" name="tab" value="' . $tabValue . '"' . $current . '>' . $tabLabel . '</button>
</form>';
    }
    $content .= '<form method="POST" action="' . e(siteUrl($config['tenmafile'])) . '?mode=manage" data-confirm="Esto cerrará todas las sesiones de administrador activas. ¿Continuar?">
<input type="hidden" name="csrf_token" value="' . e($csrfToken) . '">
<button type="submit" name="logout" value="1">Cerrar sesión</button>
</form>
</nav>
<hr>
<main class="admin-content">';

    if ($tab === 'dashboard') {
        $content .= '<section class="admin-section"><h2 class="admin-section-title">Resumen de moderación</h2>
<div class="report-grid">
<a class="report-card admin-summary-card" href="' . e(siteUrl($config['tenmafile'])) . '?mode=manage&amp;tab=reports&amp;status=open">
<div class="rc-num">Reportes nuevos</div><div class="rc-reason">' . $reportCounts['open'] . '</div></a>
<a class="report-card admin-summary-card" href="' . e(siteUrl($config['tenmafile'])) . '?mode=manage&amp;tab=pending">
<div class="rc-num">Publicaciones pendientes</div><div class="rc-reason">' . count($pendingPosts) . '</div></a>
<a class="report-card admin-summary-card" href="' . e(siteUrl($config['tenmafile'])) . '?mode=manage&amp;tab=bans&amp;ban_status=active">
<div class="rc-num">Baneos activos</div><div class="rc-reason">' . $activeBanCount . '</div></a>
<a class="report-card admin-summary-card" href="' . e(siteUrl($config['tenmafile'])) . '?mode=manage&amp;tab=posts">
<div class="rc-num">Publicaciones visibles</div><div class="rc-reason">' . $visiblePostCount . '</div></a>
</div>
<div class="admin-button-group">
<a href="' . e(siteUrl($config['tenmafile'])) . '?mode=manage&amp;tab=reports&amp;status=open">Revisar reportes</a>
<a href="' . e(siteUrl($config['tenmafile'])) . '?mode=manage&amp;tab=pending">Revisar pendientes</a>
</div></section>';
    }

    if ($tab === 'settings') {
        $noticeMessage = e(getSiteSetting($config, 'notice_message'));
        $noticeEnabled = getSiteSetting($config, 'notice_enabled') === '1' ? ' checked' : '';
        $moderationEnabled = getSiteSetting($config, 'moderation_enabled') === '1' ? ' checked' : '';
        $lockStatus    = is_file($config['lockfile']) ? 'Bloqueadas' : 'Abiertas';

        $content .= '<section class="admin-section"><h2 class="admin-section-title">Ajustes</h2>
<section class="admin-settings-block">
<h3>Avisos importantes</h3>
<form method="POST" action="' . e(siteUrl($config['tenmafile'])) . '?mode=manage">
<input type="hidden" name="csrf_token" value="' . e($csrfToken) . '">
<label class="admin-notice-toggle"><input type="checkbox" name="notice_enabled" value="1"' . $noticeEnabled . '> Mostrar aviso en el tablón</label>
<textarea class="admin-notice-input" name="notice_message" maxlength="' . (int)$config['commentlimit'] . '" rows="3" placeholder="Escribe el aviso que se mostrará en rojo y centrado">' . $noticeMessage . '</textarea>
<div class="admin-button-group admin-settings-submit"><button type="submit" name="save_notice" value="1">Guardar aviso</button></div>
</form>
</section>
<hr>
<section class="admin-settings-block">
<h3>Modo seguro de publicaciones</h3>
<form method="POST" action="' . e(siteUrl($config['tenmafile'])) . '?mode=manage">
<input type="hidden" name="csrf_token" value="' . e($csrfToken) . '">
<label class="admin-notice-toggle"><input type="checkbox" name="moderation_enabled" value="1"' . $moderationEnabled . '> Requerir aprobación para publicaciones y respuestas</label>
<p>Al activarlo, el contenido de los usuarios quedará oculto hasta que lo apruebe un administrador. Las publicaciones del administrador se mostrarán directamente.</p>
<div class="admin-button-group admin-settings-submit"><button type="submit" name="save_moderation" value="1">Guardar modo seguro</button></div>
</form>
</section>
<hr>
<section class="admin-settings-block">
<h3>Estado de publicaciones</h3>
<p class="admin-status">Estado actual: <b>' . $lockStatus . '</b></p>
<div class="admin-toolbar admin-button-group">
<form method="POST" action="' . e(siteUrl($config['tenmafile'])) . '?mode=manage">
<input type="hidden" name="csrf_token" value="' . e($csrfToken) . '">
<button type="submit" name="togglelock" value="1">' . (is_file($config['lockfile']) ? 'Desbloquear publicaciones' : 'Bloquear publicaciones') . '</button>
</form>
</div>
</section>
</section>';
    }

    if ($tab === 'news') {
        $newsPosts = getNewsPosts($config);
        $editIdRaw = $_GET['news_edit'] ?? '';
        if (!is_string($editIdRaw)
            || ($editIdRaw !== '' && (!ctype_digit($editIdRaw) || (int)$editIdRaw <= 0))) {
            showError($config, 'La noticia seleccionada no es válida.');
        }
        $editId = $editIdRaw === '' ? 0 : (int)$editIdRaw;
        $editingNews = $editId > 0 ? getNewsPostById($config, $editId) : null;
        if ($editId > 0 && $editingNews === null) {
            showError($config, 'La noticia que intentas editar no existe.', 404);
        }

        $content .= '<section class="admin-section"><h2 class="admin-section-title">'
            . ($editingNews !== null ? 'Editar noticia' : 'Publicar noticia') . '</h2>'
            . '<form class="admin-news-editor" method="POST" action="' . e(siteUrl($config['tenmafile'])) . '?mode=manage">'
            . '<input type="hidden" name="tab" value="news">'
            . '<input type="hidden" name="csrf_token" value="' . e($csrfToken) . '">'
            . '<input type="hidden" name="news_id" value="' . e((string)($editingNews['id'] ?? '')) . '">'
            . '<label for="news-title">Título</label>'
            . '<input id="news-title" type="text" name="news_title" maxlength="' . NEWS_TITLE_MAX_LENGTH
            . '" value="' . e((string)($editingNews['title'] ?? '')) . '" required>'
            . '<label for="news-content">Contenido</label>'
            . '<textarea id="news-content" name="news_content" maxlength="' . NEWS_CONTENT_MAX_LENGTH
            . '" rows="12" required>' . e((string)($editingNews['content'] ?? '')) . '</textarea>'
            . '<p>La noticia se publicará directamente. Se admite texto plano y saltos de línea (máximo '
            . NEWS_CONTENT_MAX_LENGTH . ' caracteres).</p>'
            . '<div class="admin-button-group"><button type="submit" name="save_news" value="1">'
            . ($editingNews !== null ? 'Guardar cambios' : 'Publicar noticia') . '</button>';
        if ($editingNews !== null) {
            $content .= '<a class="admin-news-cancel" href="' . e(siteUrl($config['tenmafile']))
                . '?mode=manage&amp;tab=news">Cancelar</a>';
        }
        $content .= '</div></form><hr><h2 class="admin-section-title">Noticias publicadas (' . count($newsPosts) . ')</h2>';

        if ($newsPosts === []) {
            $content .= '<p class="admin-empty-state">Todavía no hay noticias publicadas.</p>';
        } else {
            $content .= '<div class="admin-news-list">';
            foreach ($newsPosts as $newsPost) {
                $newsPostId = (int)$newsPost['id'];
                $newsPostTime = (int)$newsPost['updated_at'] > 0
                    ? (int)$newsPost['updated_at']
                    : (int)$newsPost['created_at'];
                $content .= '<article class="admin-news-entry"><div><h3>' . e((string)$newsPost['title'])
                    . '</h3><time datetime="' . e(date('c', $newsPostTime)) . '">'
                    . e(date('d/m/Y H:i', $newsPostTime)) . '</time></div>'
                    . '<div class="admin-button-group"><a href="' . e(siteUrl($config['tenmafile']))
                    . '?mode=manage&amp;tab=news&amp;news_edit=' . $newsPostId . '">Editar</a>'
                    . '<form method="POST" action="' . e(siteUrl($config['tenmafile'])) . '?mode=manage">'
                    . '<input type="hidden" name="tab" value="news">'
                    . '<input type="hidden" name="csrf_token" value="' . e($csrfToken) . '">'
                    . '<button type="submit" name="delete_news" value="' . $newsPostId
                    . '" data-confirm="¿Eliminar esta noticia? Esta acción no se puede deshacer.">Eliminar</button>'
                    . '</form></div></article>';
            }
            $content .= '</div>';
        }
        $content .= '</section>';
    }

    if ($tab === 'reports') {
        $content .= '<section class="admin-section"><h2 class="admin-section-title">Reportes (' . count($reports)
            . ' de ' . array_sum($reportCounts) . ')</h2>
<p class="admin-status">Nuevos: ' . $reportCounts['open'] . ' · Revisados: ' . $reportCounts['reviewed']
            . ' · Resueltos: ' . $reportCounts['resolved'] . '</p>
<form class="admin-report-filters" method="GET" action="' . e(siteUrl($config['tenmafile'])) . '">
<input type="hidden" name="mode" value="manage"><input type="hidden" name="tab" value="reports">
<label>Estado <select name="status">
<option value="open"' . ($reportStatus === 'open' ? ' selected' : '') . '>Nuevos</option>
<option value="reviewed"' . ($reportStatus === 'reviewed' ? ' selected' : '') . '>Revisados</option>
<option value="resolved"' . ($reportStatus === 'resolved' ? ' selected' : '') . '>Resueltos</option>
<option value="all"' . ($reportStatus === 'all' ? ' selected' : '') . '>Todos</option>
</select></label>
<label>Motivo <input type="search" name="reason" maxlength="120" value="' . e($reportReason) . '"></label>
<label>Desde <input type="date" name="from" value="' . e($reportFromDate) . '"></label>
<label>Hasta <input type="date" name="to" value="' . e($reportToDate) . '"></label>
<button type="submit">Filtrar</button>
<a href="' . e(siteUrl($config['tenmafile'])) . '?mode=manage&amp;tab=reports">Limpiar filtros</a>
</form>';

        if ($reports !== []) {
            $reportsAction = siteUrl($config['tenmafile']) . '?mode=manage&tab=reports&status='
                . rawurlencode($reportStatus) . '&reason=' . rawurlencode($reportReason)
                . '&from=' . rawurlencode($reportFromDate) . '&to=' . rawurlencode($reportToDate);
            $statusLabels = ['open' => 'Nuevo', 'reviewed' => 'Revisado', 'resolved' => 'Resuelto'];
            $content .= '<form method="POST" action="' . e($reportsAction) . '">
<input type="hidden" name="tab" value="reports">
<input type="hidden" name="page" value="' . $pageNumber . '">
<input type="hidden" name="csrf_token" value="' . e($csrfToken) . '">
<div class="report-grid">';
            foreach ($reports as $report) {
                $reportId = (int)$report['id'];
                $reportNum = (int)$report['num'];
                $reason = e(mb_substr((string)$report['reason'], 0, 120));
                $reportTime = e((string)$report['time']);
                $reportState = (string)$report['status'];
                $reportStatusLabel = $statusLabels[$reportState] ?? 'Nuevo';
                $reportedPost = $postsByNum[$reportNum] ?? null;
                $reportedHash = is_array($reportedPost) ? (string)$reportedPost['postiphash'] : '';

                $content .= '<article class="report-card reported-post">
<label><input type="checkbox" name="report_ids[]" value="' . $reportId . '"> Seleccionar</label>
<div class="rc-num">Reporte de No.' . $reportNum . ' · ' . $reportStatusLabel . '</div>
<div class="rc-reason">' . $reason . '</div>
<div class="rc-time">' . $reportTime . '</div>
<div class="rc-actions admin-button-group">';

                if ($reportState === 'open') {
                    $content .= '<button type="submit" name="mark_report_reviewed" value="' . $reportId . '">Marcar revisado</button>';
                }
                if ($reportState !== 'resolved') {
                    $content .= '<button type="submit" name="resolve_report" value="' . $reportId . '">Resolver</button>';
                } else {
                    $content .= '<button type="submit" name="reopen_report" value="' . $reportId . '">Reabrir</button>';
                }
                if ($reportedPost !== null && (int)$reportedPost['deleted'] === 0) {
                    $content .= '<button type="submit" name="delete" value="' . $reportNum . '">Eliminar publicación</button>';
                    $threadNum = (int)$reportedPost['parent'] > 0 ? (int)$reportedPost['parent'] : $reportNum;
                    $content .= '<a href="' . e(threadUrl($threadNum) . '#p' . $reportNum) . '">Ver hilo</a>';
                }

                if (preg_match('/\A[a-f0-9]{16}\z/i', $reportedHash) === 1
                    && $reportedPost !== null && (int)$reportedPost['deleted'] === 0) {
                    $content .= '<label>Motivo del baneo <input type="text" maxlength="500" name="ban_reason['
                        . $reportId . ']" value="' . e((string)$report['reason']) . '"></label>
<label>Duración <select name="ban_duration[' . $reportId . ']">
<option value="3600">1 hora</option>
<option value="86400">1 día</option>
<option value="604800">7 días</option>
<option value="2592000">30 días</option>
<option value="0">Permanente</option>
</select></label>
<button type="submit" name="ban" value="' . e($reportedHash . '|' . $reportNum . '|' . $reportId) . '">Banear IP</button>';
                }

                $content .= '</div><div class="reported-publication">';
                if ($reportedPost !== null) {
                    $content .= (int)$reportedPost['parent'] > 0
                        ? renderReply($reportedPost, $allPosts, false, $config, false, true)
                        : renderOP($reportedPost, $allPosts, false, false, $config, false, true);
                } else {
                    $content .= '<p class="error-message">La publicación reportada ya no está disponible.</p>';
                }
                $content .= '</div></article>';
            }
            $content .= '</div>
<div class="admin-button-group">
<label>Acción para los seleccionados <select name="bulk_action">
<option value="reviewed">Marcar revisados</option>
<option value="resolved">Resolver</option>
<option value="open">Reabrir</option>
</select></label>
<button type="submit" name="apply_bulk_reports" value="1">Aplicar a seleccionados</button>
</div></form>';
        } else {
            $content .= '<p class="admin-empty-state">No se encontraron reportes con estos filtros.</p>';
        }

        $content .= '</section>';
    }

    if ($tab === 'bans') {
        $content .= '<section class="admin-section"><h2 class="admin-section-title">Baneos (' . count($bans) . ')</h2>
<form class="admin-report-filters" method="GET" action="' . e(siteUrl($config['tenmafile'])) . '">
<input type="hidden" name="mode" value="manage"><input type="hidden" name="tab" value="bans">
<label>Mostrar <select name="ban_status">
<option value="active"' . ($banStatus === 'active' ? ' selected' : '') . '>Activos</option>
<option value="expired"' . ($banStatus === 'expired' ? ' selected' : '') . '>Vencidos</option>
<option value="all"' . ($banStatus === 'all' ? ' selected' : '') . '>Todos</option>
</select></label>
<button type="submit">Filtrar</button>
</form>';

        if ($bans !== []) {
            $bansAction = siteUrl($config['tenmafile']) . '?mode=manage&tab=bans&ban_status=' . rawurlencode($banStatus);
            $content .= '<form method="POST" action="' . e($bansAction) . '">
<input type="hidden" name="tab" value="bans">
<input type="hidden" name="page" value="' . $pageNumber . '">
<input type="hidden" name="csrf_token" value="' . e($csrfToken) . '">
<div class="report-grid">';

            foreach ($bans as $ban) {
                $banHash   = (string)$ban['hash'];
                $expiresAt = (int)$ban['expires_at'];

                if ($expiresAt === 0) {
                    $banLabel = 'Permanente';
                } elseif ($expiresAt <= time()) {
                    $banLabel = 'Vencido el ' . date('Y-m-d H:i:s', $expiresAt);
                } else {
                    $banLabel = 'Hasta el ' . date('Y-m-d H:i:s', $expiresAt);
                }
                $createdAt = (int)$ban['created_at'];

                $content .= '<div class="report-card">
<div class="rc-num">Hash: ' . e($banHash) . '</div>
<div class="rc-time">' . e($banLabel) . '</div>
<div class="rc-reason">Motivo: ' . e((string)$ban['reason'] !== '' ? (string)$ban['reason'] : 'No especificado') . '</div>'
                    . ($createdAt > 0 ? '<div class="rc-time">Creado: ' . e(date('Y-m-d H:i:s', $createdAt)) . '</div>' : '')
                    . '
<div class="rc-actions admin-button-group"><button type="submit" name="unban" value="' . e($banHash) . '">Quitar baneo</button></div>
</div>';
            }

            $content .= '</div></form>';
        } else {
            $content .= '<p class="admin-empty-state">No hay baneos registrados.</p>';
        }

        $content .= '</section>';
    }

    if ($tab === 'posts') {
        $content .= '<section class="admin-section"><h2 class="admin-section-title">Publicaciones (' . $totalCount . ')</h2>';
        $content .= '<form method="POST" action="' . e(siteUrl($config['tenmafile'])) . '?mode=manage">
<input type="hidden" name="tab" value="posts">
<input type="hidden" name="page" value="' . $pageNumber . '">
<input type="hidden" name="csrf_token" value="' . e($csrfToken) . '">
<div class="admin-button-group"><button type="submit" name="delete_selected" value="1" data-confirm="¿Eliminar todas las publicaciones seleccionadas?">Eliminar seleccionadas</button></div>
<div class="admin-post-list">';

        foreach ($pagePosts as $post) {
            $num  = (int)$post['num'];
            $hash = (string)$post['postiphash'];

            $postHtml = (int)$post['parent'] > 0
                ? renderReply($post, $allPosts, true, $config, false, true)
                : renderOP($post, $allPosts, false, true, $config, false, true);

            $content .= '<div class="admin-post-entry">'
                . $postHtml
                . '<div class="admin-post-controls"><span class="admin-post-hash">ID: '
                . e($hash) . '</span><div class="admin-post-actions admin-button-group">';

            if ((int)$post['deleted'] > 0) {
                $content .= '<i>Eliminado</i>';
            } else {
                $content .= '<label><input type="checkbox" name="selected_posts[]" value="' . $num
                    . '"> Seleccionar</label><button type="submit" name="delete" value="' . $num . '">Eliminar</button>';
            }

            $content .= '<label>Motivo del baneo: <input type="text" maxlength="500" name="ban_reason[' . $num . ']"></label>
<label>Duración del baneo: <select name="ban_duration[' . $num . ']">
<option value="3600">1 hora</option>
<option value="86400">1 día</option>
<option value="604800">7 días</option>
<option value="2592000">30 días</option>
<option value="0">Permanente</option>
</select></label>
<button type="submit" name="ban" value="' . e($hash . '|' . $num) . '">Banear IP</button>';

            if ((int)$post['parent'] === 0 && (int)$post['deleted'] === 0) {
                if (!empty($post['archived'])) {
                    $content .= '<i>Archivado</i>';
                } else {
                    $locked = !empty($post['locked']);
                    $pinned = !empty($post['pinned']);

                    $content .= '<button class="thread-admin-action" type="submit" name="toggle_thread_lock" value="' . $num
                        . '" aria-label="' . ($locked ? 'Desbloquear hilo' : 'Bloquear hilo') . '" title="'
                        . ($locked ? 'Desbloquear hilo' : 'Bloquear hilo') . '">' . ($locked ? 'Desbloquear' : 'Bloquear') . '</button>'
                        . '<button class="thread-admin-action" type="submit" name="toggle_thread_pin" value="' . $num
                        . '" aria-label="' . ($pinned ? 'Quitar fijado' : 'Fijar hilo') . '" title="'
                        . ($pinned ? 'Quitar fijado' : 'Fijar hilo') . '">' . ($pinned ? 'Desfijar' : 'Fijar') . '</button>'
                        . '<button class="thread-admin-action" type="submit" name="archive_thread" value="' . $num
                        . '" data-confirm="¿Archivar este hilo? Se conservará para lectura, pero no admitirá respuestas. Si el archivo está lleno, se eliminará el archivado más antiguo.">'
                        . 'Archivar</button>';
                }
            }

            $content .= '</div></div><hr class="clear-posts"></div>';
        }

        $content .= '</div></form>';
        $content .= paginationHtml($pageNumber, $totalPages, 'manage', $config, 'tab=posts');
        $content .= '</section>';
    }

    if ($tab === 'pending') {
        $content .= '<section class="admin-section"><h2 class="admin-section-title">Pendientes de aprobación (' . count($pendingPosts) . ')</h2>';

        if ($pendingPagePosts !== []) {
            $content .= '<form method="POST" action="' . e(siteUrl($config['tenmafile'])) . '?mode=manage">
<input type="hidden" name="tab" value="pending">
<input type="hidden" name="page" value="' . $pendingPageNumber . '">
<input type="hidden" name="csrf_token" value="' . e($csrfToken) . '">
<div class="admin-post-list">';
            foreach ($pendingPagePosts as $post) {
                $num = (int)$post['num'];
                $postHtml = (int)$post['parent'] > 0
                    ? renderReply($post, $allPosts, false, $config, false, true)
                    : renderOP($post, $allPosts, true, false, $config, false, true);
                $description = (int)$post['parent'] > 0
                    ? 'Respuesta pendiente al hilo No.' . (int)$post['parent']
                    : 'Hilo pendiente';

                $content .= '<div class="admin-post-entry">'
                    . '<p class="admin-status">' . e($description) . ' · No.' . $num . '</p>'
                    . $postHtml
                    . '<div class="admin-post-controls"><span class="admin-post-hash">ID: '
                    . e((string)$post['postiphash']) . '</span><div class="admin-post-actions admin-button-group">'
                    . '<button type="submit" name="delete" value="' . $num . '">Eliminar</button>'
                    . '<label>Motivo del baneo: <input type="text" maxlength="500" name="ban_reason[' . $num . ']"></label>'
                    . '<label>Duración del baneo: <select name="ban_duration[' . $num . ']">
<option value="3600">1 hora</option>
<option value="86400">1 día</option>
<option value="604800">7 días</option>
<option value="2592000">30 días</option>
<option value="0">Permanente</option>
</select></label>'
                    . '<button type="submit" name="ban" value="' . e((string)$post['postiphash'] . '|' . $num) . '">Banear IP</button>';

                if ((int)$post['parent'] === 0) {
                    $locked = !empty($post['locked']);
                    $pinned = !empty($post['pinned']);
                    $content .= '<button class="thread-admin-action" type="submit" name="toggle_thread_lock" value="' . $num
                        . '" aria-label="' . ($locked ? 'Desbloquear hilo' : 'Bloquear hilo') . '" title="'
                        . ($locked ? 'Desbloquear hilo' : 'Bloquear hilo') . '">' . ($locked ? 'Desbloquear' : 'Bloquear') . '</button>'
                        . '<button class="thread-admin-action" type="submit" name="toggle_thread_pin" value="' . $num
                        . '" aria-label="' . ($pinned ? 'Quitar fijado' : 'Fijar hilo') . '" title="'
                        . ($pinned ? 'Quitar fijado' : 'Fijar hilo') . '">' . ($pinned ? 'Desfijar' : 'Fijar') . '</button>';
                }

                $content .= '<button type="submit" name="approve_post" value="' . $num . '">Aprobar</button>'
                    . '<button type="submit" name="reject_post" value="' . $num
                    . '" data-confirm="¿Deseas rechazar y eliminar esta publicación?">Rechazar y eliminar</button>'
                    . '</div></div><hr class="clear-posts"></div>';
            }
            $content .= '</div></form>';
            $content .= paginationHtml($pendingPageNumber, $pendingTotalPages, 'manage', $config, 'tab=pending');
        } else {
            $content .= '<p class="admin-empty-state">No hay publicaciones pendientes de aprobación.</p>';
        }

        $content .= '</section>';
    }

    $content .= '</main></div>';

    echo renderPage($title, $content, $config, ['index.php?view=home' => 'Inicio']);
    exit;
}

/**
 * Impide publicar mientras el tablón está bloqueado (los administradores
 * autenticados pueden seguir publicando).
 */
function enforceBoardLock(array $config): void {
    if (!is_file($config['lockfile']) || isAdminAuthenticated($config)) {
        return;
    }
    showError($config, 'Las publicaciones están bloqueadas temporalmente.', 403);
}

/**
 * Publicación de hilos y respuestas.
 */
function handlePublishRequest(array $config, string $hashedip, string $legacyhashedip): void {
    if (!isPostRequest()) {
        return;
    }

    assertSameOriginRequest($config);
    $isAdminPost = isAdminAuthenticated($config);

    foreach (['name', 'subject', 'com'] as $field) {
        if (isset($_POST[$field]) && !is_string($_POST[$field])) {
            showError($config, 'Los datos de la publicación no son válidos.');
        }
    }

    $name    = trim(inputString($_POST, 'name'));
    $subject = trim(inputString($_POST, 'subject'));
    $comment = trim(inputString($_POST, 'com'));

    $parentValue = $_POST['parent'] ?? '0';
    if (!is_string($parentValue) || !ctype_digit($parentValue)) {
        showError($config, 'El hilo seleccionado no es válido.');
    }
    $parent = (int)$parentValue;

    if ($parent > 0) {
        $parentThread = $isAdminPost
            ? getPostByNum($config, $parent)
            : getPublicPostByNum($config, $parent);
        if ($parentThread === null || (int)$parentThread['parent'] !== 0 || (int)$parentThread['deleted'] !== 0) {
            showError($config, 'El hilo al que intentas responder no existe.', 404);
        }
        if (!empty($parentThread['archived'])) {
            showError($config, 'Este hilo está archivado y no admite nuevas respuestas.', 403);
        }
        if (!empty($parentThread['locked'])) {
            showError($config, 'Este hilo está bloqueado y no admite nuevas respuestas.', 403);
        }
        $boardSlug = (string)($parentThread['board'] ?? 'hc');
    } else {
        if (isset($_POST['board']) && !is_string($_POST['board'])) {
            showError($config, 'El tablón seleccionado no es válido.');
        }
        $boardSlug = inputString($_POST, 'board', 'hc');
    }

    if (!isset(boardDefinitions($config)[$boardSlug])) {
        showError($config, 'El tablón seleccionado no existe.', 404);
    }

    if (!mb_check_encoding($name . $subject . $comment, 'UTF-8')) {
        showError($config, 'El texto contiene caracteres no válidos.');
    }

    if (!empty($config['badstrings'])) {
        $pattern = '/' . implode('|', array_map(fn(string $bad): string => preg_quote($bad, '/'), $config['badstrings'])) . '/i';
        if (preg_match($pattern, $comment) === 1
            || preg_match($pattern, $name) === 1
            || preg_match($pattern, $subject) === 1) {
            showError($config, 'Tu publicación contiene frases prohibidas.');
        }
    }

    // Validación del texto ANTES de mover la imagen: así no quedan archivos
    // huérfanos cuando el formulario tiene un error.
    $hasImageUpload = isset($_FILES['image'])
        && is_array($_FILES['image'])
        && isset($_FILES['image']['error'])
        && is_int($_FILES['image']['error'])
        && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE;

    if (isset($_FILES['image']) && !is_array($_FILES['image'])) {
        showError($config, 'La información del archivo no es válida.');
    }
    if (isset($_FILES['image']) && is_array($_FILES['image'])
        && isset($_FILES['image']['error']) && !is_int($_FILES['image']['error'])) {
        showError($config, 'La información del archivo no es válida.');
    }

    if ($parent === 0) {
        if (!$hasImageUpload) {
            showError($config, 'Para crear un hilo debes adjuntar una imagen.');
        }
        if ($subject === '') {
            showError($config, 'Para crear un hilo debes indicar un asunto.');
        }
        if ($comment === '') {
            showError($config, 'Para crear un hilo debes escribir un comentario.');
        }
    } elseif ($comment === '' && !$hasImageUpload) {
        showError($config, 'Debes escribir un comentario o subir una imagen.');
    }

    if (mb_strlen($name) > $config['namelimit']) {
        showError($config, 'Tu nombre no puede tener más de ' . (int)$config['namelimit'] . ' caracteres.');
    }
    if (mb_strlen($subject) > $config['subjectlimit']) {
        showError($config, 'Tu asunto no puede tener más de ' . (int)$config['subjectlimit'] . ' caracteres.');
    }
    if (mb_strlen($comment) > $config['commentlimit']) {
        showError($config, 'Tu comentario no puede tener más de ' . (int)$config['commentlimit'] . ' caracteres.');
    }

    $name = $name !== '' ? $name : (string)$config['defaultname'];
    if ($config['forcedanonymity']) {
        $name = (string)$config['defaultname'];
    }
    if ($isAdminPost) {
        $name = 'Administrador';
    }

    // Subida de la imagen (si la hay).
    $imageFile = '';
    $fileSize  = 0;
    if ($hasImageUpload) {
        try {
            $uploaded  = storeUploadedImage($config, $_FILES['image']);
            $imageFile = $uploaded['filename'];
            $fileSize  = $uploaded['filesize'];
        } catch (RuntimeException $uploadError) {
            showError($config, $uploadError->getMessage());
        }
    }

    // Tiempo de espera y duplicados, por IP (no globales).
    $now  = time();
    $last = getLastPostByHash($config, $hashedip);
    if ($last !== null) {
        $elapsed = $now - (int)$last['now'];
        if ($elapsed >= 0 && $elapsed < (int)$config['cooldown']) {
            header('Retry-After: ' . (int)$config['cooldown']);
            showError($config, 'Por favor espera ' . ((int)$config['cooldown'] - $elapsed) . ' segundo(s) entre publicaciones.', 429);
        }
        if ((string)$last['name'] === $name && (string)$last['comment'] === $comment) {
            showError($config, 'Ya dijiste eso recientemente.', 429);
        }
    }

    if (countPostsByHashSince($config, $hashedip, $now - 3600) >= (int)$config['postsperhour']) {
        header('Retry-After: 3600');
        showError($config, 'Has alcanzado el límite de publicaciones por hora. Inténtalo más tarde.', 429);
    }

    $approved = (getSiteSetting($config, 'moderation_enabled') !== '1' || $isAdminPost) ? 1 : 0;

    try {
        $num = insertPost($config, [
            'name'         => $name,
            'subject'      => $subject,
            'comment'      => $comment,
            'time'         => spanishDate(),
            'now'          => $now,
            'postiphash'   => $hashedip,
            'image'        => $imageFile,
            'parent'       => $parent,
            'filesize'     => $fileSize,
            'author_admin' => $isAdminPost ? 1 : 0,
            'board'        => $boardSlug,
            'approved'     => $approved,
        ]);
    } catch (Throwable $insertError) {
        if ($imageFile !== '') {
            @unlink(rtrim($config['uploadfolder'], '/') . '/' . $imageFile);
        }
        throw $insertError;
    }

    if ($parent === 0) {
        enforceThreadLimits($config);
    }

    if ($approved === 0) {
        $location = $parent > 0
            ? threadUrl($parent) . '?pendiente=1#p' . $num
            : boardUrl($boardSlug) . '?pendiente=1';
    } else {
        $location = $parent > 0
            ? threadUrl($parent) . '#p' . $num
            : boardUrl($boardSlug);
    }

    header('Location: ' . $location, true, 303);
    exit;
}

function handlePageRequest(array $config): void {
    $view = inputString($_GET, 'view', 'home');
    if ($view === 'rules') {
        echo renderRules($config);
        return;
    }
    if ($view === 'help') {
        echo renderHelp($config);
        return;
    }
    if ($view === 'privacy') {
        echo renderPrivacy($config);
        return;
    }
    if ($view === 'contact') {
        echo renderContact($config);
        return;
    }
    if ($view === 'donate') {
        echo renderDonate($config);
        return;
    }
    if ($view === 'news') {
        echo renderNews(getNewsPosts($config), $config);
        return;
    }

    $posts = readPublicPosts($config);
    if ($view === 'home') {
        echo renderHome($posts, $config);
        return;
    }

    if ($view === 'board') {
        $slug = inputString($_GET, 'board');
        if (!isset(boardDefinitions($config)[$slug])) {
            http_response_code(404);
            echo renderNotFound($config);
            return;
        }

        $boardPosts = array_values(array_filter(
            $posts,
            static fn(array $post): bool => (string)($post['board'] ?? 'hc') === $slug
        ));
        $threads = array_values(array_filter(
            getThreads($boardPosts),
            static fn(array $thread): bool => empty($thread['op']['archived'])
        ));
        $threads = array_slice($threads, 0, (int)$config['postsperpage'] * (int)$config['maxpages']);
        $searchQuery = trim(inputString($_GET, 'q'));
        if (!mb_check_encoding($searchQuery, 'UTF-8')) {
            showError($config, 'La búsqueda contiene caracteres no válidos.');
        }
        if ($searchQuery !== '') {
            $threads = array_values(array_filter(
                $threads,
                static function (array $thread) use ($searchQuery): bool {
                    $op = $thread['op'];
                    $searchableText = (string)($op['subject'] ?? '') . "\n" . (string)($op['comment'] ?? '');
                    return mb_stripos($searchableText, $searchQuery, 0, 'UTF-8') !== false;
                }
            ));
        }
        $totalPages = max(1, (int)ceil(count($threads) / (int)$config['postsperpage']));
        $page = inputInt($_GET, 'p');
        if ($page >= $totalPages) {
            http_response_code(404);
            echo renderNotFound($config);
            return;
        }

        $pageThreads = array_slice($threads, $page * (int)$config['postsperpage'], (int)$config['postsperpage']);
        echo renderBoard($pageThreads, $page, $totalPages, $posts, $config, $slug);
        return;
    }

    if ($view === 'archive') {
        $slug = inputString($_GET, 'board');
        if (!isset(boardDefinitions($config)[$slug])) {
            http_response_code(404);
            echo renderNotFound($config);
            return;
        }

        $boardPosts = array_values(array_filter(
            $posts,
            static fn(array $post): bool => (string)($post['board'] ?? 'hc') === $slug
        ));
        $threads = array_values(array_filter(
            getThreads($boardPosts),
            static fn(array $thread): bool => !empty($thread['op']['archived'])
        ));
        usort($threads, static function (array $a, array $b): int {
            $timeOrder = (int)$b['op']['archived_at'] <=> (int)$a['op']['archived_at'];
            return $timeOrder !== 0 ? $timeOrder : (int)$b['op']['num'] <=> (int)$a['op']['num'];
        });

        echo renderArchivedThreads($threads, count($threads), $config, $slug);
        return;
    }

    if ($view === 'thread') {
        $threadNum = inputInt($_GET, 'num');
        $threadPost = $threadNum > 0 ? getPublicPostByNum($config, $threadNum) : null;
        $threadBoard = (string)($threadPost['board'] ?? 'hc');
        if ($threadPost === null || (int)$threadPost['parent'] !== 0 || (int)$threadPost['deleted'] !== 0
            || ($threadBoard !== 'hc' && !isset(boardDefinitions($config)[$threadBoard]))) {
            http_response_code(404);
            echo renderNotFound($config);
            return;
        }

        $replies = array_values(array_filter(
            $posts,
            static fn(array $post): bool => (int)$post['parent'] === $threadNum
        ));
        echo renderThread(['op' => $threadPost, 'replies' => $replies], $posts, $config);
        return;
    }

    if ($view === 'overboard') {
        $threads = array_values(array_filter(
            getThreads($posts),
            static fn(array $thread): bool => empty($thread['op']['archived'])
        ));
        $threads = array_slice($threads, 0, 100);
        $pages = array_chunk($threads, 10) ?: [[]];
        $page = inputInt($_GET, 'p');
        if ($page >= count($pages)) {
            http_response_code(404);
            echo renderNotFound($config);
            return;
        }

        echo renderOverboard($pages[$page], $page, count($pages), $posts, $config);
        return;
    }

    http_response_code(404);
    echo renderNotFound($config);
}
