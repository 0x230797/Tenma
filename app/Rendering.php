<?php
/* =============================================================================
 * 10. FORMATO DE COMENTARIOS Y VISTAS DE PUBLICACIONES
 * ========================================================================== */

/**
 * Devuelve la fecha y hora actual en el formato legible usado por el tablón.
 */
function spanishDate(): string {
    $days = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];
    return date('d/m/y') . '(' . $days[(int)date('w')] . ')' . date('H:i:s');
}

/**
 * Convierte un timestamp en un texto humano como 'Hace 5min' o 'Hace 2h'.
 */
function relativeTime(int $timestamp): string {
    $diff = max(0, time() - $timestamp);
    if ($diff < 60)       return 'Ahora';
    if ($diff < 3600)     return 'Hace ' . floor($diff / 60) . 'min';
    if ($diff < 86400)    return 'Hace ' . floor($diff / 3600) . 'h';
    if ($diff < 2592000)  return 'Hace ' . floor($diff / 86400) . 'd';
    if ($diff < 31536000) return 'Hace ' . floor($diff / 2592000) . 'mes';
    return 'Hace ' . floor($diff / 31536000) . 'a';
}

/**
 * Muestra una página de error y termina la ejecución. El mensaje se escapa
 * por defecto; solo se permite HTML de confianza con $allowHtml = true.
 */
function showError(array $config, string $message, int $status = 400, bool $allowHtml = false): void {
    if (!headers_sent()) {
        http_response_code($status);
        header('Cache-Control: no-store');
    }

    $content = '<div class="error-page-card">'
        . '<h3 class="content-card-title">Error</h3>'
        . '<div class="error-page-content">'
        . '<span class="error-message">' . ($allowHtml ? $message : e($message)) . '</span>'
        . '<br>[<a href="' . e(pageUrl('home')) . '">Inicio</a>]'
        . '</div></div>';

    echo renderPage($config['title'] ?: 'Tenma', $content, $config);
    exit;
}

/**
 * Formatea un número de bytes en una unidad legible.
 */
function formatBytes(int $bytes, int $precision = 2): string {
    $units = ['B', 'KB', 'MB', 'GB'];
    $pow   = min((int)floor(($bytes ? log($bytes) : 0) / log(1024)), count($units) - 1);
    return round(max($bytes, 0) / pow(1024, $pow), $precision) . ' ' . $units[$pow];
}

/**
 * Botones para insertar formatos en un comentario.
 */
function commentFormatToolbar(): string {
    return '<div class="comment-format-toolbar" role="toolbar" aria-label="Formatos del comentario">'
        . '<button type="button" class="comment-format-button" data-format-open="**" data-format-close="**" aria-label="Negrita" title="Negrita"><strong>N</strong></button>'
        . '<button type="button" class="comment-format-button" data-format-open="~" data-format-close="~" aria-label="Cursiva" title="Cursiva"><em>C</em></button>'
        . '<button type="button" class="comment-format-button" data-format-open="_" data-format-close="_" aria-label="Subrayado" title="Subrayado"><u>S</u></button>'
        . '<button type="button" class="comment-format-button" data-format-open="-" data-format-close="-" aria-label="Tachado" title="Tachado"><s>T</s></button>'
        . '<button type="button" class="comment-format-button" data-format-open="||" data-format-close="||" aria-label="Spoiler" title="Spoiler"><span class="comment-spoiler" tabindex="0">S</span></button>'
        . '</div>';
}

/**
 * Aplica el formato visual del tablón al texto de un comentario:
 * >>citas, >greentext, <pinktext, **negrita**, ~cursiva~, _subrayado_,
 * -tachado-, ||spoiler|| y enlaces HTTP(S).
 * El texto se escapa antes de generar el HTML para evitar que se inyecten etiquetas.
 */
function formatComment(string $text, array $allposts): string {
    $links = [];
    $text = preg_replace_callback('~https?://[^\s<>"\']+~i', function (array $match) use (&$links): string {
        $matchedUrl = $match[0];
        $url = rtrim($matchedUrl, '.,!?;:*~_|-');
        $suffix = substr($matchedUrl, strlen($url));
        $token = "\x1A" . count($links) . "\x1A";
        $escapedUrl = e($url);
        $links[$token] = '<a href="' . $escapedUrl . '" target="_blank" rel="noopener noreferrer">'
            . $escapedUrl . '</a>';

        return $token . $suffix;
    }, $text);
    $text = htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');

    // >>citas con enlace
    $text = preg_replace_callback('/&gt;&gt;(\d+)/', function (array $match) use ($allposts): string {
        $num = (int)$match[1];
        foreach ($allposts as $post) {
            if ((int)$post['num'] === $num) {
                $thread = (int)$post['parent'] > 0 ? (int)$post['parent'] : (int)$post['num'];
                return '<a href="' . e(threadUrl($thread)) . '#p' . $num . '" class="quotelink">&gt;&gt;' . $num . '</a>';
            }
        }
        return '<s class="quote-post-missing">&gt;&gt;' . $num . '</s>';
    }, $text);

    // Negrita: **texto**
    $text = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $text);

    // Cursiva: ~texto~
    $text = preg_replace('/~(.+?)~/s', '<em>$1</em>', $text);

    // Subrayado: _texto_
    $text = preg_replace('/_(.+?)_/s', '<u>$1</u>', $text);

    // Tachado: -texto-
    $text = preg_replace('/-(.+?)-/s', '<s>$1</s>', $text);

    // Spoiler: ||texto||; el texto permanece oculto hasta enfocarlo o pasar el cursor.
    $text = preg_replace('/\|\|(.+?)\|\|/s', '<span class="comment-spoiler" tabindex="0">$1</span>', $text);

    // >greentext y <pinktext, por línea.
    $lines = preg_split('/\r\n|\r|\n/', $text) ?: [];
    foreach ($lines as &$line) {
        if (preg_match('/^&gt;[^>]/', $line) === 1) {
            $line = '<span class="comment-greentext">' . $line . '</span>';
        } elseif (preg_match('/^&lt;/', $line) === 1) {
            $line = '<span class="comment-pinktext">' . $line . '</span>';
        }
    }
    unset($line);

    return strtr(implode('<br/>', $lines), $links);
}

/**
 * Organiza las publicaciones en hilos, agrupando cada respuesta bajo su padre.
 */
function getThreads(array $posts): array {
    $threads = [];
    foreach ($posts as $post) {
        if ((int)$post['parent'] === 0 && (int)$post['deleted'] === 0) {
            $threads[(int)$post['num']] = ['op' => $post, 'replies' => []];
        }
    }
    foreach ($posts as $post) {
        $parent = (int)$post['parent'];
        if ($parent > 0 && isset($threads[$parent])) {
            $threads[$parent]['replies'][] = $post;
        }
    }

    $list = array_values($threads);
    usort($list, function (array $a, array $b): int {
        $aPinned = (int)($a['op']['pinned'] ?? 0);
        $bPinned = (int)($b['op']['pinned'] ?? 0);
        if ($aPinned !== $bPinned) {
            return $bPinned <=> $aPinned;
        }
        $aTime = !empty($a['replies']) ? (int)end($a['replies'])['now'] : (int)$a['op']['now'];
        $bTime = !empty($b['replies']) ? (int)end($b['replies'])['now'] : (int)$b['op']['now'];
        return $bTime - $aTime;
    });

    return $list;
}

/**
 * Pie de página reutilizable.
 */
function footerHtml(array $config): string {
    $title = $config['title'] ?: 'Tenma';
    $subtitle = trim((string)($config['subtitle'] ?? ''));
    return '<div class="site-footer">'
        . e($title) . ($subtitle !== '' ? ' &mdash; ' . e($subtitle) : '') . '</div>';
}

function siteSidebarHtml(array $config): string {
    $title = (string)($config['title'] ?: 'Tenma');
    $currentBoard = inputString($_GET, 'board');

    return '<aside class="site-sidebar" id="site-sidebar" aria-label="Menú lateral">'
        . '<div class="site-sidebar-header"><a class="site-sidebar-brand" href="' . e(pageUrl('home')) . '">' . e($title) . '</a>'
        . '<button class="site-sidebar-close" type="button" aria-label="Cerrar menú" data-sidebar-close>&times;</button></div>'
        . '<nav class="site-sidebar-nav" aria-label="Páginas"><h2>Navegación</h2>'
        . '<a class="site-sidebar-page" href="' . e(pageUrl('home')) . '"><span class="site-sidebar-icon" data-icon="home" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"></path></svg></span>Inicio</a>'
        . '<a class="site-sidebar-page" href="' . e(pageUrl('overboard')) . '"><span class="site-sidebar-icon" data-icon="overboard" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 6v3l4-4-4-4v3c-4.42 0-8 3.58-8 8 0 1.57.46 3.03 1.24 4.26L6.7 14.8c-.45-.83-.7-1.79-.7-2.8 0-3.31 2.69-6 6-6m6.76 1.74L17.3 9.2c.44.84.7 1.79.7 2.8 0 3.31-2.69 6-6 6v-3l-4 4 4 4v-3c4.42 0 8-3.58 8-8 0-1.57-.46-3.03-1.24-4.26"></path></svg></span>Overboard</a>'
        . '<a class="site-sidebar-page" href="' . e(pageUrl('rules')) . '"><span class="site-sidebar-icon" data-icon="rules" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M21 5c-1.11-.35-2.33-.5-3.5-.5-1.95 0-4.05.4-5.5 1.5-1.45-1.1-3.55-1.5-5.5-1.5S2.45 4.9 1 6v14.65c0 .25.25.5.5.5.1 0 .15-.05.25-.05C3.1 20.45 5.05 20 6.5 20c1.95 0 4.05.4 5.5 1.5 1.35-.85 3.8-1.5 5.5-1.5 1.65 0 3.35.3 4.75 1.05.1.05.15.05.25.05.25 0 .5-.25.5-.5V6c-.6-.45-1.25-.75-2-1m0 13.5c-1.1-.35-2.3-.5-3.5-.5-1.7 0-4.15.65-5.5 1.5V8c1.35-.85 3.8-1.5 5.5-1.5 1.2 0 2.4.15 3.5.5z"></path><path d="M17.5 10.5c.88 0 1.73.09 2.5.26V9.24c-.79-.15-1.64-.24-2.5-.24-1.7 0-3.24.29-4.5.83v1.66c1.13-.64 2.7-.99 4.5-.99M13 12.49v1.66c1.13-.64 2.7-.99 4.5-.99.88 0 1.73.09 2.5.26V11.9c-.79-.15-1.64-.24-2.5-.24-1.7 0-3.24.3-4.5.83m4.5 1.84c-1.7 0-3.24.29-4.5.83v1.66c1.13-.64 2.7-.99 4.5-.99.88 0 1.73.09 2.5.26v-1.52c-.79-.16-1.64-.24-2.5-.24"></path></svg></span>Reglas</a>'
        . '<a class="site-sidebar-page" href="' . e(pageUrl('help')) . '"><span class="site-sidebar-icon" data-icon="help" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2m1 17h-2v-2h2zm2.07-7.75-.9.92C13.45 12.9 13 13.5 13 15h-2v-.5c0-1.1.45-2.1 1.17-2.83l1.24-1.26c.37-.36.59-.86.59-1.41 0-1.1-.9-2-2-2s-2 .9-2 2H8c0-2.21 1.79-4 4-4s4 1.79 4 4c0 .88-.36 1.68-.93 2.25"></path></svg></span>Ayuda</a>'
        . '<a class="site-sidebar-page" href="' . e(pageUrl('privacy')) . '"><span class="site-sidebar-icon" data-icon="help" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m11.998 2l.118.007l.059.008l.061.013l.111.034a1 1 0 0 1 .217.112l.104.082l.255.218a11 11 0 0 0 7.189 2.537l.342-.01a1 1 0 0 1 1.005.717a13 13 0 0 1-9.208 16.25a1 1 0 0 1-.502 0A13 13 0 0 1 2.54 5.718a1 1 0 0 1 1.005-.717a11 11 0 0 0 7.531-2.527l.263-.225l.096-.075a1 1 0 0 1 .217-.112l.112-.034a1 1 0 0 1 .119-.021zM12 9a2 2 0 0 0-1.995 1.85L10 11l.005.15A2 2 0 0 0 11 12.731V14.5l.007.117A1 1 0 0 0 13 14.5l.001-1.768A2 2 0 0 0 12 9"/></svg></span>Privacidad</a>'
        . '<a class="site-sidebar-page" href="' . e(pageUrl('contact')) . '"><span class="site-sidebar-icon" data-icon="contact" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4-8 5-8-5V6l8 5 8-5z"></path></svg></span>Contacto</a>'
        . '<a class="site-sidebar-page" href="' . e(pageUrl('news')) . '"><span class="site-sidebar-icon" data-icon="news" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m22 3-1.67 1.67L18.67 3 17 4.67 15.33 3l-1.66 1.67L12 3l-1.67 1.67L8.67 3 7 4.67 5.33 3 3.67 4.67 2 3v16c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2zM11 19H4v-6h7zm9 0h-7v-2h7zm0-4h-7v-2h7zm0-4H4V8h16z"></path></svg></span>Noticias</a>'
        . '<a class="site-sidebar-page" href="' . e(pageUrl('donate')) . '"><span class="site-sidebar-icon" data-icon="donate" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m19.83 7.5-2.27-2.27c.07-.42.18-.81.32-1.15.08-.18.12-.37.12-.58 0-.83-.67-1.5-1.5-1.5-1.64 0-3.09.79-4 2h-5C4.46 4 2 6.46 2 9.5S4.5 21 4.5 21H10v-2h2v2h5.5l1.68-5.59 2.82-.94V7.5zM13 9H8V7h5zm3 2c-.55 0-1-.45-1-1s.45-1 1-1 1 .45 1 1-.45 1-1 1"></path></svg></span>Donaciones</a></nav>'
        . '<nav class="site-sidebar-nav" aria-label="Tablones"><h2>Tablones</h2>'
        . boardSidebarHtml($config, $currentBoard) . '</nav>'
        . '<div class="site-sidebar-theme"><label for="site-theme-select">Estilo de color</label>'
        . '<select id="site-theme-select" data-theme-select>'
        . '<option value="Yotsuba">Yotsuba</option>'
        . '<option value="YotsubaB">Yotsuba B</option>'        
        . '<option value="Sakura">Sakura</option>'
        . '<option value="Tomorrow">Tomorrow</option>'
        . '</select></div></aside>';
}

function postNameField(array $config): string {
    if (isAdminAuthenticated($config)) {
        return '<input class="admin-name-input" type="text" name="name" size="28" value="Administrador" readonly autocomplete="off" placeholder="Nombre">';
    }
    if (!empty($config['forcedanonymity'])) {
        return '<input type="text" name="name" size="28" value="' . e((string)$config['defaultname']) . '" disabled autocomplete="off" placeholder="Nombre">';
    }
    return '<input type="text" name="name" size="28" maxlength="' . (int)$config['namelimit'] . '" autocomplete="off" placeholder="Nombre">';
}

/**
 * Envuelve el contenido en la plantilla HTML completa. El título y la
 * navegación se escapan aquí, así que las vistas pueden pasarlos en
 * crudo.
 */
function renderPage(
    string $title,
    string $content,
    array $config,
    array $nav = [],
    bool $showSidebar = true
): string {
    sendSecurityHeaders($config);

    if (!headers_sent()) {
        header('Vary: Cookie');
        header('Cache-Control: no-store');
    }

    $navHtml = '';
    if (!$showSidebar && $nav !== []) {
        $navHtml = '<div class="nav">';
        foreach ($nav as $href => $label) {
            $navHtml .= '[<a href="' . e(siteUrl((string)$href)) . '">' . e((string)$label) . '</a>] ';
        }
        $navHtml .= '</div>';
    }

    $footer        = footerHtml($config);
    $description   = (string)($config['subtitle'] ?? '');
    $sidebarHtml   = $showSidebar ? siteSidebarHtml($config) : '';
    $sidebarToggle = $showSidebar
        ? '<button class="sidebar-toggle" type="button" aria-controls="site-sidebar" aria-expanded="false" data-sidebar-toggle>Menú</button>'
        : '';
    $sidebarBackdrop = $showSidebar
        ? '<button class="sidebar-backdrop" type="button" aria-label="Cerrar menú" data-sidebar-close hidden></button>'
        : '';
    $bodyClasses = [];
    if ($showSidebar) {
        $bodyClasses[] = 'has-sidebar';
    }
    $bodyClass = $bodyClasses !== [] ? ' class="' . e(implode(' ', $bodyClasses)) . '"' : '';
    $layoutOpen = $showSidebar
        ? '<div class="page-layout">' . $sidebarHtml . $sidebarBackdrop . '<main class="container">'
        : '<div class="container">';
    $layoutClose = $showSidebar ? '</main></div>' : '</div>';
    $threadBaseUrl = siteUrl('hilo/');
    $faviconUrl    = siteUrl('index.php?asset=favicon');
    $styleUrl      = siteUrl('index.php?asset=css&v=' . hash('sha256', generateStyles($config)));
    $scriptUrl     = siteUrl('index.php?asset=js&v=' . hash('sha256', generateScript()));

    return '<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="description" content="' . e($description) . '">
<title>' . e($title) . '</title>
<link rel="icon" type="image/x-icon" href="' . e($faviconUrl) . '">
<link rel="stylesheet" href="' . e($styleUrl) . '">
</head>
<body' . $bodyClass . ' data-thread-base="' . e($threadBaseUrl) . '">
' . $sidebarToggle . $layoutOpen . '
' . $content . '
<hr>
' . $navHtml . '
' . $footer . '
' . $layoutClose . '
<script src="' . e($scriptUrl) . '"></script>
</body>
</html>';
}

/**
 * Renderiza el bloque de imagen de una publicación.
 */
function renderImageBlock(array $post, bool $large, array $config): string {
    $imageName = (string)($post['image'] ?? '');
    if (!isSafeUploadName($imageName)) {
        return '';
    }

    $diskPath = rtrim($config['uploadfolder'], '/') . '/' . $imageName;
    if (!is_file($diskPath)) {
        return '';
    }

    $url      = siteUrl(rtrim($config['uploadfolder'], '/') . '/' . $imageName);
    $size     = formatBytes((int)($post['filesize'] ?? 0));
    $dims     = @getimagesize($diskPath);
    $dimsText = $dims !== false ? $dims[0] . 'x' . $dims[1] : '';
    $imageSizeClass = $large ? 'post-image-large' : 'post-image-small';
    $extensionLabel = strtoupper((string)pathinfo($imageName, PATHINFO_EXTENSION));

    $fileInfo = '<div class="fileinfo desktop-fileinfo">Archivo: <a href="' . e($url) . '" target="_blank" rel="noopener noreferrer">'
        . e($imageName) . '</a> (' . e($size) . ($dimsText !== '' ? ', ' . e($dimsText) : '') . ')</div>';

    $image = '<div class="post-media">'
        . '<a class="post-image-link" href="' . e($url) . '" aria-haspopup="dialog">'
        . '<img class="' . $imageSizeClass . '" src="' . e($url) . '" alt="Imagen adjunta">'
        . '<span class="mobile-file-info mobile">' . e($size) . ' ' . e($extensionLabel) . '</span>'
        . '</a></div>';

    return $fileInfo . $image;
}

/**
 * Iconos de hilo fijado, bloqueado o archivado.
 */
function renderThreadStatusIcons(array $post): string {
    $icons = '';
    if (!empty($post['pinned'])) {
        $icons .= '<img src="' . e(siteUrl('index.php?asset=thread-pin')) . '" alt="Hilo fijado" title="Hilo fijado">';
    }
    if (!empty($post['archived'])) {
        $icons .= '<img src="' . e(siteUrl('index.php?asset=thread-archive')) . '" alt="Hilo archivado" title="Hilo archivado">';
    } elseif (!empty($post['locked'])) {
        $icons .= '<img src="' . e(siteUrl('index.php?asset=thread-lock')) . '" alt="Hilo bloqueado" title="Hilo bloqueado">';
    }
    return $icons !== '' ? '<span class="thread-status-icons">' . $icons . '</span>' : '';
}

/**
 * Nombre del autor, con distintivo si la publicación es del administrador.
 */
function renderPostAuthor(array $post, array $config): string {
    $name = (string)($post['name'] ?? '');
    if (empty($post['author_admin'])) {
        return '<span class="post-author-name">' . e($name) . '</span>';
    }
    return '<span class="post-author-name post-author-admin">' . e($name) . '</span> '
        . '<img class="admin-icon" src="' . e(siteUrl('index.php?asset=admin-icon')) . '" alt="Administrador" title="Administrador" width="16" height="16">';
}

/**
 * Enlaces de vuelta hacia las publicaciones que citan a esta.
 */
function renderPostBacklinks(array $post, array $allposts): string {
    $num = (int)$post['num'];
    $backlinks = [];

    foreach ($allposts as $referencingPost) {
        $referencingNum = (int)$referencingPost['num'];
        if ($referencingNum === $num || (int)$referencingPost['deleted'] > 0) {
            continue;
        }
        if (preg_match_all('/>>(\d+)/', (string)$referencingPost['comment'], $matches) === 0) {
            continue;
        }
        if (!in_array((string)$num, $matches[1], true)) {
            continue;
        }
        $referencingThread = (int)$referencingPost['parent'] > 0
            ? (int)$referencingPost['parent']
            : $referencingNum;
        $backlinks[$referencingNum] = '<a class="quotelink post-backlink" href="'
            . e(threadUrl($referencingThread)) . '#p' . $referencingNum
            . '" title="Respuesta que cita esta publicación">&gt;&gt;' . $referencingNum . '</a>';
    }

    return $backlinks !== []
        ? '<span class="post-backlinks"> ' . implode(' ', $backlinks) . '</span>'
        : '';
}

/**
 * Cabecera de publicación para móvil.
 */
function renderMobilePostInfo(array $post, array $allposts, int $threadnum, bool $isOp, array $config, bool $showCheckbox = true, bool $adminView = false): string {
    $num         = (int)$post['num'];
    $name        = renderPostAuthor($post, $config);
    $subject     = (string)($post['subject'] ?? '');
    $subjectHtml = $isOp && $subject !== '' ? '<span class="mobile-subject">' . e($subject) . '</span>' : '';
    $statusIcons = $isOp ? renderThreadStatusIcons($post) : '';
    $threadUrl   = threadUrl($threadnum);
    $postMenu    = $adminView ? '' : renderPostMenu($post, $threadnum, $config);
    $lockedPost  = $isOp && !empty($post['locked']);

    $postNumber = $adminView || $lockedPost
        ? 'No.' . $num
        : '<a href="' . e($threadUrl) . '#p' . $num . '">No.</a>'
            . '<a href="' . e($threadUrl) . '#q' . $num . '" data-quote="' . $num . '">' . $num . '</a>';

    $backlinks = renderPostBacklinks($post, $allposts);
    $checkbox  = $showCheckbox
        ? '<input class="post-checkbox" type="checkbox" name="delete_posts[]" value="' . $num . '" aria-label="Seleccionar publicación">'
        : '';

    return '<div class="mobile mobile-post-info">'
        . $checkbox
        . $postMenu
        . '<span class="name-block">' . $name . ' ' . $subjectHtml . '</span>'
        . '<span class="mobile-date">' . e((string)$post['time']) . '<span class="mobile-number">'
        . $postNumber
        . $backlinks
        . $statusIcons
        . '</span></span></div>';
}

/**
 * Menú de acciones de una publicación (reportar, ocultar, buscar imagen).
 */
function renderPostMenu(array $post, int $threadnum, array $config): string {
    $num = (int)$post['num'];
    $reportUrl = siteUrl($config['tenmafile']) . '?mode=report&num=' . $num;

    $reportLink = !empty($post['deleted']) || !empty($post['pinned'])
        || !empty($post['locked']) || !empty($post['author_admin'])
        ? ''
        : '<a href="' . e($reportUrl) . '">Reportar</a>';

    $menu = '<details class="post-menu"><summary title="Más acciones"></summary><div class="post-menu-content">'
        . $reportLink
        . '<button type="button" data-hide-post="' . $num . '">Ocultar</button>';

    if (!empty($post['image']) && isSafeUploadName((string)$post['image'])
        && is_file(rtrim($config['uploadfolder'], '/') . '/' . (string)$post['image'])) {
        $imageUrl = siteUrl(rtrim($config['uploadfolder'], '/') . '/' . (string)$post['image']);
        $menu .= '<div class="post-menu-label">Buscar imagen »<div class="post-menu-submenu">'
            . '<a href="https://www.google.com/searchbyimage?image_url=' . rawurlencode($imageUrl) . '" target="_blank" rel="noopener noreferrer">Google</a>'
            . '<a href="https://yandex.com/images/search?rpt=imageview&url=' . rawurlencode($imageUrl) . '" target="_blank" rel="noopener noreferrer">Yandex</a>'
            . '<a href="https://saucenao.com/search.php?url=' . rawurlencode($imageUrl) . '" target="_blank" rel="noopener noreferrer">SauceNAO</a>'
            . '</div></div>';
    }

    return ' ' . $menu . '</div></details>';
}

/**
 * Renderiza el mensaje inicial (OP) de un hilo.
 */
function renderOP(array $post, array $allposts, bool $isthread, bool $summarize, array $config, bool $showCheckbox = true, bool $adminView = false): string {
    $num      = (int)$post['num'];
    $postMenu = $adminView ? '' : renderPostMenu($post, $num, $config);

    if ((int)$post['deleted'] > 0) {
        return '<div id="p' . $num . '" class="op-post deleted-op-post" data-post-id="' . $num . '" data-thread-id="' . $num . '">'
            . '<i>' . e((string)$config['deletionphrase']) . '</i>'
            . '<span class="postactions">' . $postMenu . '</span>'
            . '</div>';
    }

    $name        = renderPostAuthor($post, $config);
    $subject     = (string)($post['subject'] ?? '');
    $subjectHtml = $subject !== '' ? '<span class="subject">' . e($subject) . '</span> ' : '';
    $statusIcons = renderThreadStatusIcons($post);

    $comment = (string)$post['comment'];
    if ($summarize && mb_strlen($comment) > 150) {
        $comment = mb_substr($comment, 0, 150) . '...';
    }
    $comment = formatComment($comment, $allposts);

    $imageHtml = renderImageBlock($post, true, $config);
    $mobileInfo = renderMobilePostInfo($post, $allposts, $num, true, $config, $showCheckbox, $adminView);

    $replyLink = !$isthread && empty($post['locked'])
        ? ' [<a href="' . e(threadUrl($num)) . '">Responder</a>]'
        : '';

    $replyCount = count(array_filter($allposts, fn(array $p): bool => (int)$p['parent'] === $num));
    $imageCount = count(array_filter($allposts, fn(array $p): bool => (int)$p['parent'] === $num && !empty($p['image'])));

    $mobileLink = !$isthread
        ? '<div class="mobile mobile-post-link"><span class="info">' . $replyCount . ' respuestas / '
            . $imageCount . ' imágenes</span><a class="button" href="' . e(threadUrl($num)) . '">Ver hilo</a></div>'
        : '';

    $checkbox = $showCheckbox
        ? ' <input class="post-checkbox" type="checkbox" name="delete_posts[]" value="' . $num . '" aria-label="Seleccionar publicación">'
        : '';

    $postNumber = $adminView || !empty($post['locked'])
        ? 'No.' . $num
        : '<span class="postnum" role="button" tabindex="0" data-quote="' . $num . '" title="Responder citando esta publicación">No.' . $num . '</span>';

    $backlinks = renderPostBacklinks($post, $allposts);

    return '<div id="p' . $num . '" class="op-post" data-post-id="' . $num . '" data-thread-id="' . $num . '">'
        . $mobileInfo
        . $imageHtml
        . '<div class="postheader desktop">'
        . $checkbox
        . $subjectHtml
        . $name . ' '
        . '<span>' . e((string)$post['time']) . '</span> '
        . $postNumber
        . $statusIcons
        . '<span class="postactions">' . $replyLink . $postMenu . '</span>'
        . $backlinks
        . '</div>'
        . '<div class="post-content mobile-post-content">' . $comment . '</div>'
        . $mobileLink
        . '</div>';
}

/**
 * Renderiza una respuesta dentro de un hilo.
 */
function renderReply(array $post, array $allposts, bool $summarize, array $config, bool $showCheckbox = true, bool $adminView = false): string {
    $num      = (int)$post['num'];
    $postMenu = $adminView ? '' : renderPostMenu($post, (int)$post['parent'], $config);
    $name     = renderPostAuthor($post, $config);

    if ((int)$post['deleted'] > 0) {
        $comment = '<i>' . e((string)$config['deletionphrase']) . '</i>';
    } else {
        $comment = (string)$post['comment'];
        if ($summarize && mb_strlen($comment) > 150) {
            $comment = mb_substr($comment, 0, 150) . '...';
        }
        $comment = formatComment($comment, $allposts);
    }

    $imageHtml  = renderImageBlock($post, false, $config);
    $mobileInfo = renderMobilePostInfo($post, $allposts, (int)$post['parent'], false, $config, $showCheckbox, $adminView);

    $checkbox = $showCheckbox
        ? ' <input class="post-checkbox" type="checkbox" name="delete_posts[]" value="' . $num . '" aria-label="Seleccionar publicación">'
        : '';

    $postNumber = $adminView
        ? 'No.' . $num
        : '<span class="postnum" role="button" tabindex="0" data-quote="' . $num . '" title="Responder citando esta publicación">No.' . $num . '</span>';

    $backlinks = renderPostBacklinks($post, $allposts);

    return '<div id="p' . $num . '" class="reply-post" data-post-id="' . $num . '" data-thread-id="' . (int)$post['parent'] . '">'
        . $mobileInfo
        . $imageHtml
        . '<div class="postheader desktop">'
        . $checkbox
        . $name . ' '
        . '<span>' . e((string)$post['time']) . '</span> '
        . $postNumber
        . '<span class="postactions">' . $postMenu . '</span>'
        . $backlinks
        . '</div>'
        . '<div class="post-content mobile-post-content">' . $comment . '<br class="clear-float"></div>'
        . '</div>';
}

