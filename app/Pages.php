<?php
/* =============================================================================
 * 12. GENERADORES DE PÁGINAS
 * ========================================================================== */

/**
 * Página de error 404 para hilos o recursos que ya no existen.
 */
function renderNotFound(array $config): string {
    $title = ($config['title'] ?: 'Tenma') . ' - No encontrado';
    $content = '<div class="error-page-card">
        <h3 class="content-card-title">Error 404</h3>
        <div class="error-page-content">
            <p>El hilo o la imagen que buscas ya no existe.<br>Puede que haya sido eliminado por el administrador o eliminado automáticamente por antigüedad.</p>
            <br>
            [<a href="' . e(pageUrl('home')) . '">Volver</a>]
        </div>
    </div>';
    return renderPage($title, $content, $config);
}

function pageHeading(string $title, string $subtitle): string {
    return '<header class="page-heading"><h1>' . e($title) . '</h1><p>' . e($subtitle) . '</p></header><hr>';
}

/**
 * Genera la página de reglas del sitio.
 */
function renderRules(array $config): string {
    $title = ($config['title'] ?: 'Tenma') . ' - Reglas';
    $groups = [
        'global' => [
            'id' => 'reglas-globales',
            'title' => 'Reglas globales',
            'intro' => 'Aplican a todos los tablones, publicaciones y usuarios.',
        ],
        'media' => [
            'id' => 'publicaciones-imagenes',
            'title' => 'Publicaciones e imágenes',
            'intro' => 'Criterios para crear hilos, responder y compartir archivos.',
        ],
        'general' => [
            'id' => 'tablon-general',
            'title' => 'Tablón general',
            'intro' => 'Reglas adicionales para conversaciones variadas.',
        ],
        'interests' => [
            'id' => 'tablones-intereses',
            'title' => 'Tablones de intereses',
            'intro' => 'Mantén cada conversación relacionada con el tema del tablón.',
        ],
        'adult' => [
            'id' => 'tablones-adultos',
            'title' => 'Tablones para adultos (+18)',
            'intro' => 'Reglas adicionales para los tablones que requieren mayoría de edad.',
        ],
    ];
    $rulesByGroup = array_fill_keys(array_keys($groups), []);
    foreach ($config['rules'] as $rule) {
        if (!is_array($rule)) {
            continue;
        }
        $group = (string)($rule['group'] ?? 'global');
        if (!array_key_exists($group, $rulesByGroup)) {
            $group = 'global';
        }
        $rulesByGroup[$group][] = $rule;
    }

    $boards = boardDefinitions($config);
    $scopes = [
        'media' => array_keys($boards),
        'general' => isset($boards['b']) ? ['b'] : [],
        'interests' => [],
        'adult' => [],
    ];
    foreach ($boards as $slug => $board) {
        if ((string)($board['category'] ?? '') === 'Intereses') {
            $scopes['interests'][] = $slug;
        }
        if (!empty($board['adult'])) {
            $scopes['adult'][] = $slug;
        }
    }

    $indexLinks = '';
    $sections = '';
    foreach ($groups as $key => $group) {
        $groupId = (string)$group['id'];
        $groupTitle = (string)$group['title'];
        $indexLinks .= '<a href="#' . e($groupId) . '">' . e($groupTitle) . '</a>';

        $scopeHtml = '';
        if (isset($scopes[$key]) && $scopes[$key] !== []) {
            $scopeLabels = [];
            foreach ($scopes[$key] as $slug) {
                if (isset($boards[$slug])) {
                    $scopeLabels[] = '/' . e((string)$slug) . '/ ' . e((string)$boards[$slug]['name']);
                }
            }
            if ($scopeLabels !== []) {
                $scopeHtml = '<p class="rules-board-scope"><strong>Tablones:</strong> '
                    . implode(' · ', $scopeLabels) . '</p>';
            }
        }

        $items = '';
        foreach ($rulesByGroup[$key] as $rule) {
            $items .= '<li><h3>' . e((string)($rule['title'] ?? '')) . '</h3><p>'
                . e((string)($rule['desc'] ?? '')) . '</p></li>';
        }

        $sections .= '<section class="rules-group" id="' . e($groupId) . '">'
            . '<header class="rules-group-header"><h2>' . e($groupTitle) . '</h2></header>'
            . '<p class="rules-group-intro">' . e((string)$group['intro']) . '</p>'
            . $scopeHtml . '<ol class="rules-numbered-list">' . $items . '</ol></section>';
    }

    $content = pageHeading($title, 'Lee las reglas antes de publicar. Se aplican a todos los tablones y ayudan a mantener una comunidad útil y segura.')
        . '<div class="rules-layout"><aside class="rules-index" aria-label="Índice de reglas">'
        . '<h2>Secciones</h2><nav>' . $indexLinks . '</nav></aside>'
        . '<div class="rules-content">' . $sections . '</div></div>';

    return renderPage($title, $content, $config);
}

/**
 * Genera la página de ayuda con ejemplos de formato.
 */
function renderHelp(array $config): string {
    $title = ($config['title'] ?: 'Tenma') . ' - Ayuda';
    $rows  = '';

    foreach ($config['helps'] as $help) {
        // 'html' y 'desc' son contenido de confianza definido en $config;
        // el resto de campos se escapa.
        $rows .= '<div class="help-row">
<span class="help-syntax">' . e((string)$help['syntax']) . '</span>
<span class="help-preview">' . (string)$help['html'] . '</span>
<span class="help-desc">' . (string)$help['desc'] . '</span>
</div>';
    }

    $content = pageHeading($title, 'Página de ayuda para el correcto uso del sitio.') . '<div class="content-card">
<h3 class="content-card-title">Formatos disponibles</h3>
<div class="help-list">' . $rows . '</div>
</div>';

    return renderPage($title, $content, $config);
}

/**
 * Genera la página de donaciones con los métodos configurados por el sitio.
 */
function renderDonate(array $config): string {
    $siteTitle = (string)($config['title'] ?: 'Tenma');
    $title = $siteTitle . ' - Donaciones';
    $donations = is_array($config['donations'] ?? null) ? $config['donations'] : [];
    $paypal = trim((string)($donations['paypal'] ?? ''));
    $paypalUrl = '';
    if ($paypal !== '') {
        $parts = parse_url($paypal);
        if (is_array($parts) && strtolower((string)($parts['scheme'] ?? '')) === 'https') {
            $paypalUrl = $paypal;
        }
    }

    $methods = '';
    if ($paypalUrl !== '') {
        $methods .= '<li><h4>PayPal</h4><p><a href="' . e($paypalUrl)
            . '" target="_blank" rel="noopener noreferrer">Donar con PayPal</a></p></li>';
    }

    $cryptoMethods = is_array($donations['crypto'] ?? null) ? $donations['crypto'] : [];
    foreach ($cryptoMethods as $method) {
        if (!is_array($method)) {
            continue;
        }
        $name = trim((string)($method['name'] ?? ''));
        $symbol = trim((string)($method['symbol'] ?? ''));
        $protocol = strtolower(trim((string)($method['protocol'] ?? '')));
        $address = trim((string)($method['address'] ?? ''));
        if ($name === '' || $symbol === '' || $address === ''
            || !in_array($protocol, ['bitcoin', 'ethereum', 'litecoin', 'monero'], true)) {
            continue;
        }

        $walletUrl = $protocol . ':' . rawurlencode($address);
        $methods .= '<li><h4>' . e($name) . ' (' . e($symbol) . ')</h4><p>Dirección: '
            . '<code class="donation-address">' . e($address) . '</code></p>'
            . '<p><a href="' . e($walletUrl) . '">Abrir en wallet</a></p></li>';
    }

    $emptyMessage = $methods === ''
        ? '<li><h4>Configura tus métodos de donación</h4>'
            . '<p>Todavía no hay métodos configurados. Reemplaza los valores de ejemplo en <code>config.php</code> por tu enlace y tus direcciones reales:</p>'
            . '<pre class="donation-example"><code>\'paypal\' =&gt; \'https://paypal.me/TU_USUARIO\','
            . "\n" . '\'crypto\' =&gt; ['
            . "\n" . '    [\'name\' =&gt; \'Bitcoin\', \'symbol\' =&gt; \'BTC\', \'protocol\' =&gt; \'bitcoin\', \'address\' =&gt; \'TU_DIRECCION_BTC\'],'
            . "\n" . '    [\'name\' =&gt; \'Ethereum\', \'symbol\' =&gt; \'ETH\', \'protocol\' =&gt; \'ethereum\', \'address\' =&gt; \'TU_DIRECCION_ETH\'],'
            . "\n" . '],</code></pre></li>'
        : '';
    $content = pageHeading($title, 'Apoya el proyecto y ayuda a cubrir sus costos de operación.')
        . '<div class="content-card">
<h3 class="content-card-title">Apoya el proyecto</h3>
<p class="rules-intro">Si disfrutas de ' . e($siteTitle) . ', puedes colaborar con una donación voluntaria.<br>Tu apoyo ayuda a cubrir los costos de operación.</p>
<ol class="rules-list donation-list">' . $methods . $emptyMessage . '</ol>
<p class="donation-note">Las transacciones con criptomonedas pueden ser irreversibles. Verifica la red y la dirección antes de enviar.</p>
</div>';

    return renderPage($title, $content, $config);
}

/**
 * Genera la página pública con los canales de contacto del administrador.
 */
function renderContact(array $config): string {
    $siteTitle = (string)($config['title'] ?: 'Tenma');
    $title = $siteTitle . ' - Contacto';
    $contact = is_array($config['contact'] ?? null) ? $config['contact'] : [];
    $email = trim((string)($contact['email'] ?? ''));
    $xProfile = trim((string)($contact['x'] ?? ''));

    if ($email === '') {
        $emailContent = '<span class="contact-unconfigured">Correo aún no configurado</span>';
    } elseif (filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
        $emailContent = '<a href="mailto:' . e($email) . '">' . e($email) . '</a>';
    } else {
        $emailContent = '<span class="contact-unconfigured">El correo configurado no es válido</span>';
    }

    $xParts = $xProfile !== '' ? parse_url($xProfile) : false;
    $xHost = is_array($xParts) ? strtolower((string)($xParts['host'] ?? '')) : '';
    $validXProfile = filter_var($xProfile, FILTER_VALIDATE_URL) !== false
        && is_array($xParts)
        && strtolower((string)($xParts['scheme'] ?? '')) === 'https'
        && in_array($xHost, ['x.com', 'www.x.com', 'twitter.com', 'www.twitter.com'], true);
    if ($xProfile === '') {
        $xContent = '<span class="contact-unconfigured">Perfil de X / Twitter aún no configurado</span>';
    } elseif ($validXProfile) {
        $xContent = '<a href="' . e($xProfile) . '" target="_blank" rel="noopener noreferrer">Visitar perfil en X / Twitter</a>';
    } else {
        $xContent = '<span class="contact-unconfigured">Configura una URL HTTPS de x.com o twitter.com</span>';
    }

    $content = pageHeading($title, '¿Tienes una consulta, sugerencia o necesitas informar de un problema? Puedes escribir al administrador por correo o contactarlo a través de X / Twitter. Describe tu consulta con claridad y evita incluir contraseñas u otra información sensible.')
        . '<section class="contact-methods" aria-label="Canales de contacto">'
        . '<article class="contact-method"><h2>Correo electrónico</h2><p>' . $emailContent . '</p></article>'
        . '<article class="contact-method"><h2>X / Twitter</h2><p>' . $xContent . '</p></article>'
        . '</section>';

    return renderPage($title, $content, $config);
}

/**
 * Genera el archivo público de noticias.
 */
function renderNews(array $newsPosts, array $config): string {
    $siteTitle = (string)($config['title'] ?: 'Tenma');
    $title = $siteTitle . ' - Blog / Noticias';
    $articles = '';

    foreach ($newsPosts as $post) {
        $createdAt = (int)$post['created_at'];
        $updatedAt = (int)$post['updated_at'];
        $timestamp = $updatedAt > 0 ? $updatedAt : $createdAt;
        $dateLabel = $updatedAt > 0
            ? 'Actualizado ' . date('H:i d/m/y', $updatedAt)
            : 'Publicado ' . date('H:i d/m/y', $createdAt);
        $body = str_replace(["\r\n", "\r"], "\n", (string)$post['content']);

        $articles .= '<article class="news-article"><header class="news-article-header">'
            . '<h2>' . e((string)$post['title']) . '</h2><time datetime="' . e(date('c', $timestamp))
            . '">' . e($dateLabel) . '</time></header><div class="news-article-content">'
            . nl2br(e($body), false) . '</div></article>';
    }

    if ($articles === '') {
        $articles = '<p class="news-empty">Todavía no hay noticias. Vuelve pronto para ver las novedades de ' . e($siteTitle) . '.</p>';
    }

    $content = pageHeading($title, 'Novedades y anuncios de ' . $siteTitle . '.')
        . '<main class="news-list">' . $articles . '</main>';

    return renderPage($title, $content, $config);
}

/**
 * Genera la página principal con actividad reciente, galería y estadísticas.
 */
function renderHome(array $allposts, array $config): string {
    $title = $config['title'] ?: 'Tenma';
    $subtitle = trim((string)($config['subtitle'] ?? ''));
    $boards = boardDefinitions($config);

    $visiblePosts = array_values(array_filter($allposts, fn(array $post): bool => (int)$post['deleted'] === 0));
    $recent = array_reverse(array_slice($visiblePosts, -10));

    $activityItems = '';
    foreach ($recent as $post) {
        $thread  = (int)$post['parent'] > 0 ? (int)$post['parent'] : (int)$post['num'];
        $comment = trim(str_replace(["\r\n", "\r", "\n"], ' ', (string)$post['comment']));
        if ($comment === '' && !empty($post['image'])) {
            $preview = '[imagen]';
        } else {
            $previewText = mb_substr($comment, 0, 60);
            $isTruncated = mb_strlen($comment) > 60;
            if ($isTruncated
                && substr_count($previewText, '||') % 2 === 1
                && substr_count($comment, '||') % 2 === 0) {
                $previewText .= '||';
            }
            $preview = formatComment($previewText, $allposts) . ($isTruncated ? '...' : '');
        }

        $timestamp = (int)$post['now'];
        $boardSlug = (string)($post['board'] ?? 'hc');
        $boardName = (string)($boards[$boardSlug]['name'] ?? $boardSlug);

        $nameClass = !empty($post['author_admin']) ? 'activity-poster-name activity-poster-admin' : 'activity-poster-name';
        $activityItems .= '<li><small class="activity-time" data-ts="' . $timestamp . '">('
            . e(relativeTime($timestamp)) . ')</small><a class="activity-board-label" href="' . e(boardUrl($boardSlug)) . '">'
            . '/' . e($boardSlug) . '/ ' . e($boardName) . ':</a> <b class="' . $nameClass . '">'
            . e((string)$post['name']) . '</b>: ' . $preview . ' <a href="' . e(threadUrl($thread))
            . '#p' . (int)$post['num'] . '">&gt;&gt;</a></li>';
    }

    $activity = '<section class="index-boards-activity content-card">
<h3 class="content-card-title">Última actividad</h3>
<ul>' . $activityItems . '</ul></section>';
    $waifuImage = '<div class="home-waifu"><img src="' . e(siteUrl('imgs/waifu/girl.webp')) . '" alt=""></div>';
    $homeActivityHero = '<div class="home-activity-hero">' . $waifuImage . $activity . '</div>';

    $boardGroups = [];
    foreach ($boards as $slug => $board) {
        $category = (string)($board['category'] ?? 'OTROS');
        $generalClass = $slug === 'b' && $category === 'General' ? ' index-board-general' : '';
        $boardGroups[$category][] = '<a class="index-board-link' . $generalClass . '" href="' . e(boardUrl($slug)) . '">'
            . e((string)$board['name']) . ' <span class="index-board-slug">/' . e($slug) . '/</span></a>';
    }

    $leftBoardGroupsHtml = '';
    $rightBoardGroupsHtml = '';
    foreach ($boardGroups as $category => $links) {
        $groupHtml = '<div class="index-board-group"><h4>' . e($category) . '</h4>'
            . implode('', $links) . '</div>';
        if (in_array($category, ['General', 'NSFW'], true)) {
            $leftBoardGroupsHtml .= $groupHtml;
        } else {
            $rightBoardGroupsHtml .= $groupHtml;
        }
    }
    $boardsHtml = '<section class="index-boards-panel" id="tablones">'
        . '<h3 class="index-section-title">Tablones</h3><div class="index-boards">'
        . '<div class="index-board-column">' . $leftBoardGroupsHtml . '</div>'
        . '<div class="index-board-column">' . $rightBoardGroupsHtml . '</div></div></section>';

    $images = array_slice(array_reverse(array_values(array_filter(
        $allposts,
        fn(array $post): bool => !empty($post['image'])
            && isSafeUploadName((string)$post['image'])
            && (int)$post['deleted'] === 0
            && (int)$post['parent'] === 0
            && is_file(rtrim($config['uploadfolder'], '/') . '/' . (string)$post['image'])
    ))), 0, 8);

    $gallery = '';
    if ($images !== []) {
        $thumbs = '';
        foreach ($images as $image) {
            $thread  = (int)$image['parent'] > 0 ? (int)$image['parent'] : (int)$image['num'];
            $postUrl = threadUrl($thread) . '#p' . (int)$image['num'];

            $label = trim((string)($image['subject'] ?? ''));
            if ($label === '') {
                $label = (string)$image['name'];
            }
            $comment = trim((string)$image['comment']);
            $preview = $comment !== '' ? mb_substr($comment, 0, 120) . (mb_strlen($comment) > 120 ? '...' : '') : '';
            $imageUrl = siteUrl(rtrim($config['uploadfolder'], '/') . '/' . (string)$image['image']);

            $thumbs .= '<a class="index-image-card" href="' . e($postUrl) . '">
<img src="' . e($imageUrl) . '" alt="Imagen de la publicación No.' . (int)$image['num'] . '">
<span class="index-image-caption"><b>' . e($label) . '</b>'
                . ($preview !== '' ? ' ' . e($preview) : '')
                . '</span></a>';
        }

        $gallery = '<div class="content-card">
<h3 class="content-card-title">Imágenes recientes</h3>
<div class="index-image-gallery">' . $thumbs . '</div></div>';
    }

    $totalPosts  = count($allposts);
    $totalImages = count(array_filter($allposts, fn(array $post): bool => !empty($post['image'])));
    $totalSize   = array_sum(array_map(fn(array $post): int => (int)$post['filesize'], $allposts));
    $uniqueUsers = count(array_unique(array_filter(
        array_column($allposts, 'postiphash'),
        fn($hash): bool => is_string($hash) && $hash !== ''
    )));

    $stats = '<div class="content-card">
<h3 class="content-card-title">Estadísticas</h3>
<div class="index-stats">
<span><b>Usuarios:</b> ' . $uniqueUsers . '</span>
<span><b>Publicaciones:</b> ' . $totalPosts . '</span>
<span><b>Imágenes:</b> ' . $totalImages . '</span>
<span><b>Contenido:</b> ' . e(formatBytes($totalSize)) . '</span>
</div></div>';

    $welcome = '<section class="index-welcome" id="home-welcome" aria-labelledby="home-welcome-title">
<header class="index-welcome-header"><h2 id="home-welcome-title">¿Qué es ' . e($title) . '?</h2>
<button class="index-welcome-close" type="button" aria-label="Cerrar mensaje" data-dismiss-home-welcome>&times;</button></header>
<div class="index-welcome-content">
<p>' . e($title) . ' es un tablón anónimo donde puedes publicar comentarios, compartir imágenes y conversar sobre distintos temas. No necesitas crear una cuenta. Elige un tablón y participa.</p>
<p>Antes de publicar, familiarízate con las <a href="' . e(pageUrl('rules')) . '">reglas</a> y consulta la <a href="' . e(pageUrl('help')) . '">ayuda</a> para conocer cómo usar el sitio.</p>
</div></section>';

    $content = '<header class="home-page-heading"><h1>' . e($title) . '</h1>' . e($subtitle) . '</header><hr>
' . $welcome . '
    ' . $homeActivityHero . $boardsHtml . $gallery . $stats . '
<hr><div class="nav home-admin-link">[<a href="' . e(siteUrl($config['tenmafile'])) . '?mode=manage">Admin</a>]</div>
<div class="home-admin-clear"></div>';

    return renderPage($title, $content, $config, [], false);
}

function importantNoticeHeading(array $config): string {
    $noticeRaw = getSiteSetting($config, 'notice_message');
    if (getSiteSetting($config, 'notice_enabled') !== '1' || trim($noticeRaw) === '') {
        return '';
    }

    $noticeRaw = str_replace(["\r\n", "\r"], "\n", trim($noticeRaw));
    return '<h2 class="board-notice">' . e($noticeRaw) . '</h2>';
}

function randomBoardBannerHtml(): string {
    $directory = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'imgs' . DIRECTORY_SEPARATOR . 'banners';
    if (!is_dir($directory)) {
        return '';
    }

    $files = scandir($directory);
    if ($files === false) {
        throw new RuntimeException('No se pudo leer el directorio de banners.');
    }

    $allowedExtensions = ['gif', 'jpg', 'jpeg', 'png', 'webp'];
    $banners = array_values(array_filter(
        $files,
        static function (string $file) use ($directory, $allowedExtensions): bool {
            return basename($file) === $file
                && !is_link($directory . DIRECTORY_SEPARATOR . $file)
                && is_file($directory . DIRECTORY_SEPARATOR . $file)
                && in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), $allowedExtensions, true);
        }
    ));
    if ($banners === []) {
        return '';
    }

    $banner = $banners[array_rand($banners)];
    return '<div class="board-banner"><img src="' . e(siteUrl('imgs/banners/' . rawurlencode($banner)))
        . '" alt="Banner del tablón"></div>';
}

/**
 * Genera una página del tablón con los hilos recientes y el formulario.
 */
function renderBoard(
    array $threads,
    int $pagenumber,
    int $totalpages,
    array $allposts,
    array $config,
    string $boardSlug = 'hc'
): string {
    $boards = boardDefinitions($config);
    if (!isset($boards[$boardSlug])) {
        throw new RuntimeException('El tablón solicitado no está configurado.');
    }
    $board     = $boards[$boardSlug];
    $title     = ($config['title'] ?: 'Tenma') . ' - ' . (string)$board['name'];
    $subtitle  = (string)$board['description'];
    $bannerHtml = randomBoardBannerHtml();
    $notice    = '<hr>';
    $pendingNotice = inputString($_GET, 'pendiente') === '1'
        ? '<div class="submission-pending" role="status">Tu publicación quedó pendiente de aprobación. Se mostrará cuando un administrador la apruebe.</div>'
        : '';
    $noticeHeading = importantNoticeHeading($config);
    if ($noticeHeading !== '') {
        $notice = '<hr>' . $noticeHeading . '<hr>';
    }

    $nameField = postNameField($config);

    $formHtml = '<div class="post-form-container">
<h3 class="board-new-thread-heading">[<button class="post-form-toggle" type="button" aria-controls="new-thread-form" aria-expanded="false">Crear nueva publicación</button>]</h3>
<div id="new-thread-form" hidden>
<form class="post-form" method="POST" action="' . e(siteUrl($config['tenmafile'])) . '" enctype="multipart/form-data">
<input type="hidden" name="board" value="' . e($boardSlug) . '">
<table class="post-form-table">
    <tbody>
        <tr>
            <td class="post-form-label">
                <b class="post-form-label-text">Nombre</b></td>
            <td>' . $nameField . ' <input class="post-form-submit" type="submit" value="Publicar"></td>
        </tr>
        <tr>
            <td class="post-form-label">
                <b class="post-form-label-text">Asunto</b>
            </td>
            <td>
                <input type="text" name="subject" size="28" maxlength="' . (int)$config['subjectlimit'] . '" autocomplete="off" placeholder="Asunto" required>
            </td>
        </tr>
        <tr>
            <td class="post-form-label">
                <b class="post-form-label-text">Comentario</b>
            </td>
            <td>
                ' . commentFormatToolbar() . '
                <textarea class="post-comment" name="com" cols="40" rows="4" style="vertical-align:bottom" maxlength="' . (int)$config['commentlimit'] . '" autocomplete="off" placeholder="Comentario" required></textarea>
            </td>
        </tr>
        <tr>
            <td class="post-form-label">
                <b class="post-form-label-text">Imagen</b>
            </td>
            <td>
                <input type="file" name="image" accept="image/jpeg,image/png,image/gif,image/webp" autocomplete="off" required>
            </td>
        </tr>
    </tbody>
</table>
<p class="post-form-hint">Puedes leer las <a href="' . e(pageUrl('rules')) . '">reglas</a> y la <a href="' . e(pageUrl('help')) . '">ayuda de formato</a>.</p>
</form></div></div>';

    $postHtml = '';
    foreach ($threads as $thread) {
        $op      = $thread['op'];
        $replies = $thread['replies'];

        $postHtml .= renderOP($op, $allposts, false, true, $config);

        $omitted       = 0;
        $omittedImages = 0;
        $displayReplies = $replies;

        if (count($replies) > $config['maxreplieshown']) {
            $omitted        = count($replies) - $config['maxreplieshown'];
            $hiddenReplies  = array_slice($replies, 0, $omitted);
            $omittedImages  = count(array_filter($hiddenReplies, fn(array $reply): bool => !empty($reply['image'])));
            $displayReplies = array_slice($replies, -$config['maxreplieshown']);
        }

        if ($omitted > 0) {
            $imageText = $omittedImages > 0 ? ' y ' . $omittedImages . ' imágenes' : '';
            $postHtml .= '<div class="omitted"><i>' . $omitted . ' respuestas' . $imageText
                . ' omitidas. <a href="' . e(threadUrl((int)$op['num'])) . '">Haz clic para ver</a>.</i></div>';
        }

        foreach ($displayReplies as $reply) {
            $postHtml .= renderReply($reply, $allposts, true, $config);
        }

        $postHtml .= '<hr class="clear-posts">';
    }

    $deleteButton  = '<div class="delete"><button type="submit">Eliminar</button></div>';
    $lastSeparator = '<hr class="clear-posts">';
    if (substr($postHtml, -strlen($lastSeparator)) === $lastSeparator) {
        $postHtml = substr($postHtml, 0, -strlen($lastSeparator)) . $deleteButton . $lastSeparator;
    }

    $boardPrefix = 'board-' . $boardSlug;
    $pageHtml = paginationHtml($pagenumber, $totalpages, $boardPrefix, $config);

    $adultContent = !empty($board['adult']);
    $content = ($adultContent ? adultContentWarning() : '')
        . '<div class="board-column">' . $bannerHtml . '<header class="board-page-heading"><h1>' . e($title) . '</h1><p>' . e($subtitle) . '</p></header><hr>'
        . $pendingNotice . $formHtml . $notice . '<form method="POST" action="' . e(siteUrl($config['tenmafile'])) . '" data-confirm="¿Deseas eliminar las publicaciones seleccionadas?">'
        . '<input type="hidden" name="return_to" value="' . e(boardUrl($boardSlug, $pagenumber)) . '">'
        . $postHtml . $pageHtml . '</form></div>';

    return renderPage($title, $content, $config, [], true, $adultContent);
}

function adultContentWarning(): string {
    $homeUrl = pageUrl('home');
    return '<dialog class="adult-warning" open data-adult-warning aria-labelledby="adult-warning-title" aria-describedby="adult-warning-description">'
        . '<div class="adult-warning-panel"><header class="adult-warning-header"><h2 id="adult-warning-title">Aviso de contenido para adultos</h2>'
        . '<a class="adult-warning-close" href="' . e($homeUrl) . '" aria-label="Cancelar y volver a Inicio">&times;</a></header>'
        . '<div class="adult-warning-content"><p id="adult-warning-description">Este tablón puede contener material NSFW, incluidas imágenes o lenguaje de carácter sexual, y está destinado exclusivamente a personas adultas.</p>'
        . '<p>Solo continúa si tienes al menos 18 años (o la mayoría de edad legal en tu ubicación) y tienes permitido acceder a este contenido. Si eres menor o no deseas verlo, selecciona Cancelar.</p>'
        . '<p>El contenido lo publican usuarios. Tenma muestra este aviso, pero no verifica la edad.</p>'
        . '<p data-adult-warning-read-error class="adult-warning-storage-message" hidden>No se pudo consultar el almacenamiento local. Si aceptas, es posible que el aviso vuelva a aparecer en otra visita.</p>'
        . '<div class="adult-warning-actions"><button type="button" data-adult-warning-accept>Aceptar</button>'
        . '<a class="adult-warning-cancel" href="' . e($homeUrl) . '">Cancelar</a></div></div></div></dialog>'
        . '<p class="adult-warning-storage-status" data-adult-warning-storage-status role="status" hidden>No se pudo guardar tu aceptación en este navegador. Puedes continuar esta vez, pero el aviso podría aparecer de nuevo.</p>';
}

/**
 * Genera la página completa de un hilo con su OP y sus respuestas.
 */
function renderThread(array $thread, array $allposts, array $config): string {
    $op        = $thread['op'];
    $threadnum = (int)$op['num'];
    $boardSlug = (string)($op['board'] ?? 'hc');
    $boards    = boardDefinitions($config);
    $board     = $boards[$boardSlug] ?? reset($boards);
    $title     = ($config['title'] ?: 'Tenma') . ' - ' . (string)$board['name'] . ' #' . $threadnum;

    $postHtml = renderOP($op, $allposts, true, false, $config);
    foreach ($thread['replies'] as $reply) {
        $postHtml .= renderReply($reply, $allposts, false, $config);
    }

    $nameField = postNameField($config);

    $replyForm = '<div class="post-form-container">
<h3 class="reply-form-heading">[<button class="post-form-toggle" type="button" aria-controls="reply-form" aria-expanded="false">Responder al hilo</button>]</h3>
<div id="reply-form" hidden>
<form class="post-form reply-form" method="POST" action="' . e(siteUrl($config['tenmafile'])) . '" enctype="multipart/form-data">
<input type="hidden" name="parent" value="' . $threadnum . '">
<table class="post-form-table">
    <tbody>
        <tr>
            <td class="post-form-label">
                <b class="post-form-label-text">Nombre</b>
            </td>
            <td>' . $nameField . ' <input class="post-form-submit" type="submit" value="Responder"></td>
        </tr>
            <tr>
                <td class="post-form-label">
                    <b class="post-form-label-text">Comentario</b>
                </td>
            <td>
                ' . commentFormatToolbar() . '
                <textarea class="post-comment" name="com" cols="48" rows="4" maxlength="' . (int)$config['commentlimit'] . '" autocomplete="off" placeholder="Comentario"></textarea>
            </td>
        </tr>
        <tr>
            <td class="post-form-label">
                <b class="post-form-label-text">Imagen</b>
            </td>
            <td><input type="file" name="image" accept="image/jpeg,image/png,image/gif,image/webp" autocomplete="off"> <small>(Máx 3 MB)</small></td>
        </tr>
    </tbody>
</table>
<p class="post-form-hint">Puedes leer las <a href="' . e(pageUrl('rules')) . '">reglas</a> y la <a href="' . e(pageUrl('help')) . '">ayuda de formato</a>.</p>
</form></div>
</div>';

    $replySection = !empty($op['locked'])
        ? '<p class="thread-closed">Hilo cerrado.<br>No se permite responder en este momento.</p>'
        : $replyForm;
    $pendingNotice = inputString($_GET, 'pendiente') === '1'
        ? '<div class="submission-pending" role="status">Tu respuesta quedó pendiente de aprobación. Se mostrará cuando un administrador la apruebe.</div>'
        : '';
    $noticeHeading = importantNoticeHeading($config);
    $importantNotice = $noticeHeading !== ''
        ? '<hr>' . $noticeHeading . '<hr>'
        : '<hr>';

    $deleteForm = '<div class="delete"><button type="submit">Eliminar</button></div>';
    $postHtml .= '<hr class="clear-posts">';

    $adultContent = !empty($board['adult']);
    $content = ($adultContent ? adultContentWarning() : '')
        . '<div class="board-column"><header class="thread-page-heading"><h1>' . e($title) . '</h1></header>
<hr>' . $pendingNotice . $replySection . $importantNotice . '
<form method="POST" action="' . e(siteUrl($config['tenmafile'])) . '" data-confirm="¿Deseas eliminar las publicaciones seleccionadas?">'
        . '<input type="hidden" name="return_to" value="' . e(threadUrl($threadnum)) . '">'
        . $postHtml . $deleteForm . '</form></div>';

    return renderPage($title, $content, $config, [], true, $adultContent);
}

/**
 * Devuelve el icono ICO del sitio.
 */
function faviconBytes(): string {
    $icon = base64_decode(
        'AAABAAEAEBAAAAEAIABoBAAAFgAAACgAAAAQAAAAIAAAAAEAIAAAAAAAAAAAABILAAASCwAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA/wAAAAAAAAD/AAAAAAAAAAAAAAAAAAAAAAAAAP8AAAAAAAAA/wAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA/zPMZv8AAAD/M8xm/wAAAP8AAAAAAAAAAAAAAP8zzGb/AAAA/zPMZv8AAAD/AAAAAAAAAAAAAAAAAAAAAAAAAP8zzGb/M8xm/zPMZv8AAAD/AAAAAAAAAAAAAAD/M8xm/zPMZv8zzGb/AAAA/wAAAAAAAAAAAAAAAAAAAAAAAAD/M8xm/zPMZv8zzGb/AAAA/wAAAAAAAAAAAAAA/zPMZv8zzGb/M8xm/wAAAP8AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAP8zzGb/M8xm/wAAAP8AAAAAAAAAAAAAAP8zzGb/M8xm/wAAAP8AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA/wAAAP8AAAAAAAAAAAAAAAAAAAAAAAAA/wAAAP8AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAP8AAAD/AAAA/wAAAP8AAAAAAAAAAAAAAAAAAAAAAAAA/wAAAP8AAAD/AAAA/wAAAAAAAAAAAAAAAAAAAP8zzGb/M8xm/zPMZv8zzGb/AAAA/wAAAAAAAAAAAAAA/zPMZv8zzGb/M8xm/zPMZv8AAAD/AAAAAAAAAAAAAAAAAAAA/zPMZv8zzGb/M8xm/wAAAP8AAAAAAAAAAAAAAP8zzGb/M8xm/zPMZv8AAAD/AAAAAAAAAAAAAAAAAAAA/zPMZv8zzGb/M8xm/wAAAP8AAAAAAAAAAAAAAAAAAAAAAAAA/zPMZv8zzGb/M8xm/wAAAP8AAAAAAAAAAAAAAAAAAAD/AAAA/wAAAP8AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAD/AAAA/wAAAP8AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA//8AAOvXAADBgwAAwYMAAMGDAADhhwAA888AAP//AAD//wAAw8MAAIGBAADBgwAAg8EAAMfjAAD//////////w==',
        true
    );
    if ($icon === false) {
        throw new RuntimeException('No se pudo decodificar el favicon.');
    }
    return $icon;
}

/**
 * Construye el bloque de paginación del tablón o del panel de administración.
 */
function paginationHtml(int $current, int $total, string $base, array $config, string $extraQuery = ''): string {
    $query = $extraQuery !== '' ? '&' . $extraQuery : '';

    if ($base === 'overboard') {
        $href = fn(int $index): string => pageUrl('overboard', ['p' => $index]);
    } elseif ($base !== 'manage') {
        $slug = substr($base, strlen('board-'));
        $href = fn(int $index): string => boardUrl($slug, $index);
    } else {
        $href = fn(int $index): string => siteUrl($config['tenmafile']) . '?mode=manage&page=' . $index . $query;
    }

    $numbers = '';
    for ($index = 0; $index < $total; $index++) {
        if ($index === $current) {
            $numbers .= '<td class="pagination-cell pagination-current">[' . $index . ']</td>';
        } else {
            $numbers .= '<td class="pagination-cell">[<a class="pagination-link" href="' . e($href($index)) . '">' . $index . '</a>]</td>';
        }
    }

    return '<table class="pagination"><tbody><tr>'
        . $numbers . '</tr></tbody></table>';
}

/**
 * Genera el Overboard con hilos recientes de todos los tablones.
 */
function renderOverboard(array $threads, int $pagenumber, int $totalpages, array $allposts, array $config): string {
    $title = ($config['title'] ?: 'Tenma') . ' - Overboard';
    $noticeHeading = importantNoticeHeading($config);
    $notice = $noticeHeading !== '' ? $noticeHeading . '<hr>' : '';

    $postHtml = '';
    foreach ($threads as $thread) {
        $op = $thread['op'];
        $boardSlug = (string)($op['board'] ?? 'hc');
        $boardName = boardDefinitions($config)[$boardSlug]['name'] ?? $boardSlug;

        $postHtml .= '<div class="overboard-board-label"><a href="' . e(boardUrl($boardSlug)) . '">&gt;&gt; /'
            . e($boardSlug) . '/ ' . e((string)$boardName) . '</a></div>';
        $postHtml .= renderOP($op, $allposts, false, true, $config);

        $replies = $thread['replies'];
        $displayReplies = count($replies) > $config['maxreplieshown']
            ? array_slice($replies, -$config['maxreplieshown'])
            : $replies;

        foreach ($displayReplies as $reply) {
            $postHtml .= renderReply($reply, $allposts, true, $config);
        }
        $postHtml .= '<hr class="clear-posts">';
    }

    $pageHtml = paginationHtml($pagenumber, $totalpages, 'overboard', $config);
    $content = pageHeading('Overboard', 'Últimos 100 hilos de todos los tablones')
        . $notice . '<div class="board-column">' . $postHtml . $pageHtml . '</div>';

    return renderPage($title, $content, $config);
}
