<?php
/* =============================================================================
 * 11. PLANTILLA HTML, ESTILOS Y SCRIPT
 * ========================================================================== */

function handleAssetRequest(array $config): void {
    $asset = inputString($_GET, 'asset');
    if ($asset === '') {
        return;
    }

    $contentTypes = [
        'css' => 'text/css; charset=UTF-8',
        'js' => 'application/javascript; charset=UTF-8',
        'favicon' => 'image/x-icon',
        'admin-icon' => 'image/gif',
        'thread-lock' => 'image/gif',
        'thread-pin' => 'image/gif',
    ];
    if (!isset($contentTypes[$asset])) {
        http_response_code(404);
        exit;
    }

    switch ($asset) {
        case 'css':
            $content = generateStyles($config);
            break;
        case 'js':
            $content = generateScript();
            break;
        case 'favicon':
            $content = faviconBytes();
            break;
        default:
            $icons = threadActionIcons();
            $iconName = [
                'admin-icon'  => 'admin.gif',
                'thread-lock' => 'thread-lock.gif',
                'thread-pin'  => 'thread-pin.gif',
            ][$asset];
            $content = $icons[$iconName];
            break;
    }

    header('Content-Type: ' . $contentTypes[$asset]);
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: public, max-age=3600');
    echo $content;
    exit;
}

/**
 * Genera la hoja de estilos del tablón a partir de los colores configurados.
 */
function generateStyles(array $config): string {
    return <<<CSS
    /* ===== Variables de color y tipografía (configurables desde \$config) ===== */
    :root {
        --font-family: {$config['fonts']};
        --text-color: {$config['textcolor']};
        --link-color: {$config['linkcolor']};
        --link-hover-color: {$config['linkhover']};
        --gradient-color: {$config['gradient']};
        --background-color: {$config['background']};
        --border-color: {$config['border']};
        --section-color: {$config['section']};
        --form-side-color: {$config['formsidecolor']};
        --post-background: {$config['postbackground']};
        --poster-name-color: {$config['posternamecolor']};
        --post-subject-color: {$config['postsubjectcolor']};
        --error-text-color: {$config['errortextcolor']};
        --menu-background: {$config['menubackground']};
        --menu-border: {$config['menuborder']};
        --menu-hover-background: {$config['menuhoverbackground']};
        --placeholder-background: {$config['placeholderbackground']};
        --report-card-background: {$config['reportcardbackground']};
        --report-card-border: {$config['reportcardborder']};
        --muted-text-color: {$config['mutedtextcolor']};
        --help-border-color: {$config['helpbordercolor']};
        --help-desc-color: {$config['helpdesccolor']};
        --mobile-link-background: {$config['mobilelinkbackground']};
        --mobile-button-border: {$config['mobilebuttonbordercolor']};
        --post-border: {$config['postborder']};
        --sidebar-icon-color: {$config['textcolor']};
        --surface-background: #fff;
        --surface-alt-background: #fff4ed;
    }

    /* ===== Base y reset ===== */
    html { font-size: clamp(1rem, calc(.9375rem + .25vw), 1rem) }
    * { margin: 0; padding: 0; box-sizing: border-box; overflow-wrap: break-word; word-wrap: break-word }
    body { font-family: var(--font-family); color: var(--text-color); padding: 10px; background: linear-gradient(to bottom, var(--gradient-color) 0, var(--background-color) 190px) no-repeat; background-color: var(--background-color); overflow-x: hidden }
    body[data-theme="sakura"] {
        --text-color: #70243d; --link-color: #a43766; --link-hover-color: #d94f80;
        --gradient-color: #f8d7e5; --background-color: #fff5f8; --border-color: #a64d6a;
        --section-color: #f2bfd0; --form-side-color: #f4c9d8; --post-background: #f7dce5;
        --post-border: #e5c1cb; --post-subject-color: #a13c58; --error-text-color: #a11;
        --menu-background: #fdeaf0; --menu-border: #dcaaba; --menu-hover-background: #f6d5e0;
        --placeholder-background: #f7cbd7; --report-card-background: #fff7fa;
        --report-card-border: #e4aabc; --muted-text-color: #805866; --help-border-color: #edc7d2;
        --help-desc-color: #805866; --mobile-link-background: #f5dce4; --mobile-button-border: #d3abb7;
        --sidebar-icon-color: #a43766; --surface-background: #fff9fb; --surface-alt-background: #fff0f5;
    }
    body[data-theme="ocean"] {
        --text-color: #243b53; --link-color: #176b87; --link-hover-color: #0b4d68;
        --gradient-color: #beddec; --background-color: #eaf5fb; --border-color: #477b91;
        --section-color: #c9e5f1; --form-side-color: #c3e0ec; --post-background: #dceef5;
        --post-border: #bdd9e4; --post-subject-color: #176b87; --error-text-color: #9c2f35;
        --menu-background: #e3f1f7; --menu-border: #a9cad8; --menu-hover-background: #d2e8f1;
        --placeholder-background: #c6e1eb; --report-card-background: #f4fbfe;
        --report-card-border: #a9cad8; --muted-text-color: #536f7d; --help-border-color: #c6dce5;
        --help-desc-color: #536f7d; --mobile-link-background: #dceef5; --mobile-button-border: #a9cad8;
        --sidebar-icon-color: #176b87; --surface-background: #f8fcff; --surface-alt-background: #eff8fc;
    }
    body[data-theme="midnight"] {
        --text-color: #e4e8f0; --link-color: #9bbcff; --link-hover-color: #c4d6ff;
        --gradient-color: #1c2638; --background-color: #111722; --border-color: #536078;
        --section-color: #28354b; --form-side-color: #303b50; --post-background: #1b2534;
        --post-border: #344158; --post-subject-color: #ff9a91; --error-text-color: #ff8c8c;
        --menu-background: #192231; --menu-border: #3a465c; --menu-hover-background: #263248;
        --placeholder-background: #263248; --report-card-background: #1b2534;
        --report-card-border: #536078; --muted-text-color: #abb6c8; --help-border-color: #3a465c;
        --help-desc-color: #abb6c8; --mobile-link-background: #222e41; --mobile-button-border: #536078;
        --sidebar-icon-color: #9bbcff; --surface-background: #1b2534; --surface-alt-background: #222e41;
    }
    button,
    input,
    select,
    textarea { font-size: 1rem }
    button { padding: 0 .3em }
    hr { border: none; opacity: .3; border-top: 1px solid var(--text-color) }
    ul { list-style-type: none; padding: 0 }
    .error-message { color: var(--error-text-color); font-weight: bold }
    .mobile { display: none }

    /* ===== Layout general ===== */
    .container { width: 100%; max-width: 800px; margin: 5px auto}
    .board-column { width: 100%; }
    .nav { text-align: center; margin: .3em 0 }
    body.has-sidebar { padding: 0; }
    .page-layout { display: grid; grid-template-columns: 285px minmax(0, 1fr); min-height: 100vh; }
    .page-layout .container { max-width: 1000px; }
    .site-sidebar { position: sticky; top: 0; display: flex; flex-direction: column; height: 100vh; overflow-y: auto; padding: 0 12px 16px; border-right: 1px solid var(--menu-border); color: var(--text-color); }
    .site-sidebar-header { display: flex; align-items: center; justify-content: center; min-height: 50px; padding: 5px 10px;}
    .site-sidebar-brand { color: var(--text-color); font-size: 1.15rem; font-weight: bold; text-align: center; }
    .site-sidebar-nav { margin: 0 0 12px; }
    .site-sidebar-nav h2 { margin: 8px 0 5px; color: var(--text-color); font-size: 1.05rem; }
    .site-sidebar-page { display: flex; align-items: center; gap: .45em; padding: 5px 0; color: var(--link-color); }
    .site-sidebar-icon { display: inline-flex; flex: 0 0 1.2em; width: 1.2em; height: 1.2em; align-items: center; justify-content: center; }
    .site-sidebar-icon svg { display: block; width: 100%; height: 100%; fill: var(--sidebar-icon-color); }
    .site-sidebar-board { display: block; padding: 5px 0; color: var(--link-color); }
    .site-sidebar-board small { display: block; margin-top: 3px; color: var(--text-color); }
    .site-sidebar-board[aria-current="page"] { color: var(--link-hover-color); }
    .site-sidebar-theme { margin-top: auto; padding-top: 12px; border-top: 1px solid var(--menu-border); }
    .site-sidebar-theme label { display: block; margin-bottom: 5px; color: var(--text-color); font-size: .9rem; font-weight: bold; }
    .site-sidebar-theme select { width: 100%; padding: 3px; border: 1px solid var(--menu-border); background: var(--menu-background); color: var(--text-color); }
    body[data-theme="midnight"] button,
    body[data-theme="midnight"] input:not([type=checkbox]):not([type=radio]),
    body[data-theme="midnight"] select,
    body[data-theme="midnight"] textarea {
        border-color: var(--border-color);
        background-color: var(--menu-background);
        color: var(--text-color);
    }
    body[data-theme="midnight"] input[type=file]::file-selector-button,
    body[data-theme="midnight"] input[type=file]::-webkit-file-upload-button {
        border: 1px solid var(--border-color);
        background-color: var(--menu-hover-background);
        color: var(--text-color);
    }
    .sidebar-toggle, .site-sidebar-close, .sidebar-backdrop { display: none; }

    /* ===== Enlaces ===== */
    a { text-decoration: none; color: var(--link-color) }
    a:hover { color: var(--link-hover-color) }
    .postnum { cursor: pointer; color: var(--link-color) }
    .postnum:hover { text-decoration: underline; color: var(--link-hover-color) }

    /* ===== Clases estructurales de páginas ===== */
    .content-card, .error-page-card, .delete-expired-message, .index-welcome, .index-boards-panel,
    .contact-method, .news-article, .news-empty, .report-form-card, .adult-warning-panel {
        border: 1px solid var(--border-color);
        background: var(--surface-background);
    }
    .content-card, .error-page-card, .index-welcome, .index-boards-panel { margin: 1em 0; }
    .content-card-title, .index-section-title, .contact-method h2, .news-article-header {
        background: var(--section-color);
    }
    .content-card-title, .index-section-title { margin: 0; padding: 3px 10px; }
    .content-card-title, .index-section-title, .contact-method h2, .rules-index h2, .rules-group-header h2 {
        font-size: 1.2rem;
    }
    .error-page-content { margin: 0 0 10px; padding: 10px; text-align: center; }
    .delete-expired-message { padding: 12px; text-align: center; }
    .delete-expired-return { margin-top: 10px; }
    .fatal-error-page { margin: 3em 1em; font-family: sans-serif; text-align: center; }
    .site-footer { margin-top: 8px; padding: 4px 0; color: var(--text-color); font-size: .9rem; text-align: center; }
    .clear-posts, .clear-float { clear: both; }
    .page-heading, .home-page-heading, .board-page-heading, .thread-page-heading, .admin-heading {
        text-align: center;
    }
    .page-heading, .home-page-heading, .board-page-heading, .thread-page-heading { margin: 8px 0; }
    .page-heading h1, .home-page-heading h1, .board-page-heading h1, .thread-page-heading h1, .admin-heading h1 {
        margin: 0 0 5px;
    }
    .page-heading p, .board-page-heading p { font-size: .92rem; line-height: 1.4; }
    .home-admin-clear { clear: both; }
    .home-admin-link { text-align: end; }
    .index-stats { display: flex; flex-wrap: wrap; justify-content: space-around; gap: 8px; padding: 10px; }
    .home-waifu { margin: 12px auto; text-align: center; }
    .home-waifu img { display: block; width: auto; max-width: 100%; max-height: 240px; margin: 0 auto; object-fit: contain; }
    .activity-time { color: var(--muted-text-color); float: inline-end; }
    .activity-poster-name { color: var(--poster-name-color); }
    .post-author-name { color: var(--poster-name-color); font-weight: bold; }
    .activity-poster-name.activity-poster-admin,
    .post-author-name.post-author-admin,
    .admin-name-input { color: #f00; }
    .admin-icon { vertical-align: top; }
    .post-image-large { max-width: 250px; max-height: 250px; }
    .post-image-small { max-width: 150px; max-height: 150px; }
    .deleted-op-post { background-color: var(--post-background); }
    .quote-post-missing, .help-quote-link { color: red; }
    .comment-greentext { color: #789922; }
    .comment-pinktext { color: #e0609a; }
    .comment-spoiler { padding: 0 .15em; border-radius: 2px; background: #000; color: transparent; cursor: help; }
    .comment-spoiler a { color: inherit; }
    .comment-spoiler:hover, .comment-spoiler:focus { color: var(--surface-background); }
    .comment-spoiler:focus-visible { outline: 2px solid var(--link-color); outline-offset: 2px; }
    .pagination { margin: 10px auto; border-spacing: 1px; }
    .pagination-cell { padding: 2px 4px; text-align: center; }
    .pagination-current { font-weight: bold; }

    /* ===== Formularios ===== */
    input[type=text],
    input[type=password],
    textarea { font-family:sans-serif; padding:.2em; border: 1px solid var(--border-color) }
    .post-form ::placeholder { opacity: 0 }
    .post-form-toggle { padding: 0; border: 0; background: none; color: var(--link-color); font: inherit; font-weight: bold; cursor: pointer }
    .post-form-toggle:hover { color: var(--link-hover-color) }
    .comment-format-toolbar { display: flex; flex-wrap: wrap; gap: 1px; margin-bottom: .5px }
    .comment-format-button { padding: .1em .35em; cursor: pointer; font-size: .9em }
    .comment-format-button:hover { color: var(--link-hover-color) }
    .post-form, .admin-login-form { margin: 10px 0; }
    .post-form-container, .admin-login { text-align: center; }
    .post-form-table, .admin-login-table { margin: 0 auto; border-spacing: 1px; }
    .post-form-table td { text-align: left; }
    .admin-login-table td:nth-child(2) { text-align: left; }
    .post-form-table .post-form-label { text-align: center; }
    .post-form-label, .admin-login-label { padding: .1em; border: 1px solid var(--border-color); background: var(--form-side-color); }
    .post-form-label-text, .admin-login-label b { margin: .3em; }
    .post-form-submit, .admin-login-submit, .delete button { padding: .15em .3em; }
    .post-form-hint, .admin-empty-state { margin: 10px 0; text-align: center; }
    .board-new-thread-heading, .reply-form-heading { margin: .5em 0; text-align: center; font-size: 1.5em; }
    .thread-closed { margin: 10px 0; text-align: center; }
    .admin-name-input { font-weight: bold; }
    .admin-login-title { margin-bottom: 5px; }
    .admin-login-subtitle { margin: .5em 0; }

    /* ===== Publicaciones ===== */
    .fileinfo, .quotelink, .postheader, .postactions { font-size: .92rem; }
    .fileinfo { margin-bottom: 5px }
    .post-media { float: left; margin: 0 15px 5px 0 }
    .post-media img { display: block; height: auto }
    .post-image-link img, .post-video-link video { cursor: zoom-in }
    .media-viewer-backdrop { position: fixed; inset: 0; z-index: 10000; background: rgba(0,0,0,.55) }
    .media-viewer-window { position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); display: flex; flex-direction: column; min-width: 180px; min-height: 160px; max-width: calc(100vw - 16px); max-height: calc(100vh - 16px); overflow: hidden; resize: both; border: 1px solid var(--border-color); background: var(--post-background); }
    .media-viewer-titlebar { display: flex; flex: none; align-items: center; justify-content: space-between; gap: 12px; min-height: 34px; padding: 4px 6px 4px 10px; overflow: hidden; background: var(--section-color); color: var(--text-color); cursor: move; touch-action: none }
    .media-viewer-title { overflow: hidden; font-size: .9rem; font-weight: bold; text-overflow: ellipsis; white-space: nowrap }
    .media-viewer-close { flex: none; padding: 0 5px; border: 1px solid var(--border-color); background: var(--post-background); color: var(--text-color); font-size: 1.1rem; line-height: 1.2; cursor: pointer }
    .media-viewer-content { display: flex; flex: 1; min-height: 0; align-items: center; justify-content: center; overflow: hidden; background: #111 }
    .media-viewer-content img, .media-viewer-content video { display: block; width: 100%; height: 100%; object-fit: contain }
    .media-viewer-resize { position: absolute; right: 0; bottom: 0; width: 20px; height: 20px; background: linear-gradient(135deg, transparent 50%, var(--border-color) 50%); cursor: nwse-resize; touch-action: none }
    .media-viewer-resize:focus-visible { outline: 2px solid var(--link-color); outline-offset: -2px }
    .postheader { display: contents }
    .postheader .subject { color: var(--post-subject-color); font-weight: bold }
    .thread-status-icons { display: inline-flex; align-items: center; gap: 2px; margin:0 5px; vertical-align: top }
    .thread-status-icons img { width: 16px; height: 16px; vertical-align: middle }
    .post-checkbox { margin: 0 5px 0 0; vertical-align: middle }
    .op-post { width: 100%; padding: 5px 0; overflow: visible }
    .reply-post { display: flow-root; padding: 5px; margin: 0 0 4px 0; border: 1px solid var(--post-border); background-color: var(--post-background); overflow: visible; max-width: fit-content; }
    .post-highlight { animation: post-highlight 3s ease-in-out; }
    @keyframes post-highlight {
        0% { background-color: var(--post-background); }
        50% { background-color: #F0C0B0; }
        100% { background-color: var(--post-background); }
    }
    .index-image-gallery { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); justify-items: center; gap: 16px; padding: 10px; }
    .index-image-card { display: flex; flex-direction: column; align-items: center; justify-self: center; width: fit-content; max-width: 100%; min-width: 0; text-align: center; color: var(--text-color); }
    .index-image-card img { display: block; max-width: 100%; max-height: 190px; width: auto; height: auto; border: 1px solid var(--border-color); object-fit: contain; }
    .index-image-caption { display: -webkit-box; max-width: 190px; margin-top: 5px; overflow: hidden; color: var(--text-color); font-size: .9rem; line-height: 1.3; -webkit-box-orient: vertical; -webkit-line-clamp: 5; }
    .index-image-caption b { color: var(--post-subject-color); }
    .activity-board-label { color: var(--post-subject-color); font-weight: bold; }
    .index-welcome-header { display: flex; align-items: center; justify-content: space-between; padding: 3px 8px; background: var(--text-color); color: #fff; }
    .index-welcome-header h2, .adult-warning-header h2, .report-confirmation h2 { font-size: 1.1rem; }
    .index-welcome-close { border: 1px solid #fff; background: transparent; color: #fff; cursor: pointer; line-height: 1; }
    .index-welcome-close:focus-visible { outline: 2px solid #fff; outline-offset: 2px; }
    body[data-theme="midnight"] .index-welcome-header { background: var(--section-color); color: var(--text-color); }
    body[data-theme="midnight"] .index-welcome-close { border-color: var(--text-color); color: var(--text-color); }
    .index-welcome-content { padding: 7px 8px; line-height: 1.5; }
    .index-welcome-content p + p { margin-top: 1em; }
    .index-boards-activity ul li { padding: 5px 5px 5px 10px; }
    .index-boards-activity ul li:nth-child(even) { background: var(--surface-alt-background); }
    .index-boards { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0 10px; padding: 0 15px 10px; }
    .index-board-column { min-width: 0; }
    .index-board-group { min-width: 0; }
    .index-board-group h4 { padding: 10px 0 0; }
    .index-board-link { display: block; margin: 2px 0; line-height: 1.35; text-decoration: none; }
    .index-board-general { font-weight: bold; }
    .index-board-slug { color: var(--muted-text-color); }
    @media (max-width: 760px) {
        .index-boards { grid-template-columns: 1fr; gap: 18px; }
    }
    .overboard-board-label { margin: 8px 0 2px; color: var(--post-subject-color); font-weight: bold; }
    .overboard-board-label a { color: inherit; text-decoration: none }
    .overboard-board-label a:hover, .overboard-board-label a:focus-visible { text-decoration: underline }
    .post-content { margin-top: 4px }
    .omitted { padding: 0 0 5px; font-size: .875rem }
    .hidden-post-placeholder { display: inline-block; padding: 4px 10px; margin: 4px 0; border: 1px dashed var(--border-color); background: var(--placeholder-background); color: var(--text-color); }
    .delete { clear: both; text-align: right; margin: 5px 0; }

    /* ===== Cabecera de publicación en móvil ===== */
    .mobile-post-info .post-menu { float: left; margin: 0 5px 0 20px; }
    .mobile-post-info .post-menu summary::before { content: '...'; font-weight: bold; }
    .mobile-post-info .post-menu[open] summary::before { content: '...'; }
    .mobile-post-info .name-block { display: inline-block; vertical-align: top; }
    .mobile-post-info .mobile-subject { color: var(--post-subject-color); font-weight: bold; }
    .mobile-post-info .mobile-date { float: right; text-align: right; }
    .mobile-post-info .mobile-number a { white-space: nowrap; }
    .mobile-file-info { display: none; }
    .mobile-post-link { display: none; }

    /* ===== Menú de acciones de publicación ===== */
    .post-menu { display: inline-block; position: relative; margin-left: 4px; font-size: .875rem }
    .post-menu summary { display: inline-block; width: 16px; cursor: pointer; color: var(--text-color); list-style: none; font-size: .9em; }
    .post-menu summary::-webkit-details-marker { display: none }
    .post-menu summary::before { content: '►'; }
    .post-menu[open] summary::before { content: '▼'; }
    .post-menu summary:hover { color: var(--link-hover-color); }
    .post-menu-content { position: absolute; z-index: 10; top: 1.35em; left: 0; min-width: 115px; padding: 0; background: var(--menu-background); border: 1px solid var(--menu-border); text-align: left }
    .post-menu-content a,
    .post-menu-content button,
    .post-menu-label { display: block; width: 100%; padding: 3px 6px; border: 0; background: transparent; color: var(--text-color); font: inherit; text-align: left; white-space: nowrap; cursor: pointer }
    .post-menu-content a:hover,
    .post-menu-content button:hover,
    .post-menu-label:hover { background: var(--menu-hover-background); color: var(--link-hover-color); }
    .post-menu-submenu { display: none; position: absolute; top: 44px; left: 100%; min-width: 87px; padding: 0; background: var(--menu-background); border: 1px solid var(--menu-border); }
    .post-menu-submenu.flip { left: auto; right: 100%; }
    .post-menu-label:hover .post-menu-submenu,
    .post-menu-label:focus-within .post-menu-submenu { display: block; }
    .post-menu-submenu a { padding: 3px 6px; }

    /* ===== Reportes (panel de administración) ===== */
    .report-grid { display: flex; flex-wrap: wrap; gap: 10px; padding-bottom: 10px }
    .report-grid > form { flex: 1 1 100%; min-width: 0; margin: 0 }
    .report-card { background: var(--report-card-background); border: 1px solid var(--report-card-border); padding: 10px 14px; min-width: 260px; flex: 1 1 260px }
    .reported-post { flex: 1 1 100%; min-width: 0 }
    .reported-publication { margin-top: 10px; padding-top: 10px; border-top: 1px solid var(--report-card-border) }
    .report-card .rc-num  { font-weight: bold; font-size: .97rem; color: var(--post-subject-color) }
    .report-card .rc-reason { margin: 4px 0 8px; }
    .report-card .rc-time { font-size: .8125rem; color: var(--muted-text-color); margin-bottom: 8px }
    .report-card .rc-actions { display: flex; flex-wrap: wrap; gap: 5px; margin-top: 8px; }
    .report-card .rc-actions button { cursor: pointer }
    .report-form-card { width: min(680px, 100%); margin: 18px auto; padding: 16px }
    .report-form { display: grid; gap: 8px }
    .report-form label { font-weight: bold }
    .report-form-title { margin: -16px -16px 0; padding: 3px 10px; background: var(--section-color); font-size: 1.2rem }
    .report-form textarea { display: block; min-height: 150px; padding: 10px; border: 1px solid var(--border-color); background: var(--menu-background); color: var(--text-color); font: inherit; line-height: 1.5; resize: vertical }
    .report-form-actions { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 8px; margin-top: 4px }
    .report-submit, .report-cancel, .adult-warning-actions button, .adult-warning-cancel {
        border: 1px solid var(--border-color);
        background: var(--menu-background);
        color: var(--text-color);
        font: inherit;
        text-decoration: none;
        cursor: pointer;
    }
    .report-submit, .report-cancel { display: inline-flex; align-items: center; justify-content: center; min-height: 36px; padding: 6px 12px }
    .report-submit { background: var(--section-color); font-weight: bold }
    .report-submit:hover, .report-cancel:hover, .adult-warning-actions button:hover, .adult-warning-cancel:hover {
        background: var(--menu-hover-background);
    }
    .report-confirmation { text-align: center }
    .report-confirmation h2 { margin-bottom: 8px }
    .report-confirmation p { margin-bottom: 16px; line-height: 1.5 }

    /* ===== Página de ayuda ===== */
    .help-list { overflow: hidden }
    .help-row { display: flex; align-items: center; padding: 8px 12px; border-bottom: 1px solid var(--help-border-color); gap: 14px }
    .help-row:last-child { border-bottom: none }
    .help-syntax { font-family: monospace; flex: 0 0 110px }
    .help-preview { flex: 0 0 100px; font-size: .97rem }
    .help-desc { flex: 1 1 auto; color: var(--help-desc-color) }
    .rules-intro { margin: 10px auto; text-align: center }
    .rules-list { padding: 0 10px; list-style: none; }
    .rules-list li { margin-bottom: 10px; }
    .rules-list p { font-size: .92rem; line-height: 1.55 }
    .rules-layout { display: grid; grid-template-columns: minmax(175px, .7fr) minmax(0, 2.3fr); gap: 12px; align-items: start; margin: 12px 0 }
    .rules-index { position: sticky; top: 10px; max-height: calc(100vh - 20px); overflow-y: auto; border: 1px solid #060; background: #efe; color: #060; }
    .rules-index h2 { padding: 5px 8px; background: #9c6; color: #060 }
    .rules-index nav { padding: 5px }
    .rules-index a { display: block; padding: 5px 6px; border-bottom: 1px solid var(--menu-border); font-size: .9rem; color: #0000EE; }
    .rules-index a:last-child { border-bottom: 0 }
    .rules-index a:hover, .rules-index a:focus-visible { color: #FF0000; }
    .rules-content { min-width: 0 }
    .rules-group { margin-bottom: 12px; scroll-margin-top: 12px; border: 1px solid #006; background: #eff; color: #006; }
    .rules-group-header { padding: 5px 8px; background: #59a; color: #fff; }
    .rules-group-intro { padding: 8px 10px 0; font-size: .9rem }
    .rules-board-scope { margin: 5px 10px 0; color: var(--muted-text-color); font-size: .84rem }
    .rules-numbered-list { margin: 0; padding: 8px 16px 8px 34px; list-style: decimal }
    .rules-numbered-list li { margin-bottom: 9px; padding-left: 2px }
    .rules-numbered-list li:last-child { margin-bottom: 0 }
    .rules-numbered-list h3 { margin-bottom: 2px; font-size: .94rem }
    .rules-numbered-list p { font-size: .9rem; line-height: 1.5 }
    .adult-warning { position: fixed; inset: 0; box-sizing: border-box; place-items: center; width: 100%; max-width: none; height: 100%; max-height: none; margin: 0; padding: 18px; border: 0; background: rgba(0, 0, 0, .58); color: var(--text-color) }
    .adult-warning[open] { display: grid }
    .adult-warning::backdrop { background: transparent }
    body.adult-content .container > :not(.adult-warning) { visibility: hidden }
    .adult-warning-panel { width: min(350px, 100%); max-height: calc(100vh - 36px); overflow-y: auto; box-shadow: 0 6px 24px rgba(0, 0, 0, .35) }
    .adult-warning-header { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 6px 10px; background: #8b0000; color: #fff }
    .adult-warning-header h2 { margin: 0 }
    .adult-warning-close { color: #fff; font-size: 1.5rem; line-height: 1; text-decoration: none }
    .adult-warning-content { padding: 12px 14px }
    .adult-warning-content p { margin: 0 0 12px; line-height: 1.45 }
    .adult-warning-storage-message, .adult-warning-storage-status { color: var(--error-text-color); font-size: .9rem }
    .adult-warning-actions { display: flex; justify-content: center; gap: 10px; margin-top: 16px }
    .adult-warning-actions button, .adult-warning-cancel { padding: 5px 12px; border-radius: 2px }
    .adult-warning-storage-status { margin: 8px 0; padding: 8px; border: 1px solid var(--border-color); background: var(--surface-background) }
    @media (max-width: 760px) {
        .rules-layout { grid-template-columns: minmax(0, 1fr); }
        .rules-index { position: static; max-height: none; }
        .rules-index nav { display: grid; grid-template-columns: repeat(auto-fit, minmax(145px, 1fr)); }
    }
    .submission-pending { padding: 10px; border: 1px solid var(--border-color); background: var(--section-color);  }
    .board-notice { color: #f00; margin: 10px 0; line-height: 1.4; text-align: center }
    .submission-pending { margin: 10px auto }

    /* ===== Página de donaciones ===== */
    .donation-address, .donation-note { font-size: .9rem }
    .donation-address { overflow-wrap: anywhere }
    .donation-note { margin: 10px }
    .donation-example { margin: 8px 0; padding: 8px; border: 1px solid var(--post-border); background: var(--post-background); font-size: .84rem; white-space: pre-wrap; overflow-wrap: anywhere }

    /* ===== Página de contacto ===== */
    .contact-methods { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px; max-width: 760px; margin: 2em auto }
    .contact-method h2 { padding: 5px 10px }
    .contact-method p, .news-article-content { padding: 10px }
    .contact-method p { overflow-wrap: anywhere }
    .help-desc, .contact-unconfigured, .contact-setup-note, .admin-news-editor p { font-size: .9rem }
    .contact-unconfigured, .contact-setup-note, .admin-news-editor p { color: var(--muted-text-color) }
    .contact-setup-note { margin: 14px 0; text-align: center }

    /* ===== Blog / noticias ===== */
    .news-list { margin: 1em 0 }
    .news-article { margin: 1em 0 }
    .news-article-header { display: flex; flex-wrap: wrap; align-items: baseline; justify-content: space-between; gap: 5px 12px; padding: 3px 10px }
    .news-article-header h2 { font-size: 1.2rem }
    .news-article-header time, .admin-news-entry time { font-size: .85rem }
    .news-article-content { line-height: 1.55 }
    .news-empty { margin: 1em 0; padding: 10px; text-align: center }
    .admin-news-editor { display: grid; gap: 6px; margin: 10px 0 16px }
    .report-form textarea, .admin-news-editor input[type=text], .admin-news-editor textarea {
        width: 100%;
        max-width: 100%;
    }
    .admin-news-editor input[type=text], .admin-news-editor textarea { padding: 6px; font-family: inherit }
    .admin-news-editor textarea { min-height: 220px; resize: vertical }
    .admin-news-editor label { font-weight: bold }
    .admin-news-list { display: grid; gap: 8px }
    .admin-news-entry { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px; padding: 8px 10px; border: 1px solid var(--post-border); background: var(--post-background) }
    .admin-news-entry h3 { font-size: 1rem }
    .admin-news-entry .admin-button-group { margin: 0 }
    .admin-news-entry form { margin: 0 }
    .admin-news-cancel { padding: 2px 6px }

    /* ===== Panel de administración ===== */
    .admin-page { width: 100% }
    .admin-heading { margin: 8px 0 5px }
    .admin-warning { margin: 10px 0; text-align: center }
    .admin-tab-nav { display: flex; flex-wrap: wrap; justify-content: center; gap: 5px; margin: 10px 0 16px }
    .admin-tab-nav form { display: flex; margin: 0 }
    .admin-tab-nav button[aria-current="page"] { font-weight: bold }
    .admin-content { width: 100% }
    .admin-section { margin: 10px 0 16px }
    .admin-section-title { margin: 8px 0; text-align: center }
    .admin-button-group { display: flex; flex-wrap: wrap; align-items: center; gap: 5px; margin: 8px 0 }
    .admin-toolbar { justify-content: flex-start }
    .admin-toolbar form { margin: 0 }
    .admin-settings-block { margin: 10px 0 }
    .admin-settings-block h3 { margin: 8px 0; }
    .admin-notice-toggle { display: block; margin: 8px 0; }
    .admin-notice-input { display: block; width: calc(100% - 16px); max-width: 600px; resize: vertical }
    .admin-settings-submit { justify-content: flex-start }
    .admin-status { margin-top: 12px; }
    .admin-status p { margin: 10px 0 }
    .admin-post-entry { padding: 5px 0 }
    .admin-post-controls { clear: both; display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 5px 0; font-size: .9rem }
    .admin-post-hash { color: var(--muted-text-color); overflow-wrap: anywhere }
    .admin-post-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 5px }
    .admin-post-actions .thread-admin-action { display: inline-flex; align-items: center; gap: 3px; white-space: nowrap }

    /* ===== Responsive (móvil) ===== */
    @media (max-width: 600px) {
        body { padding: 5px }
        body.has-sidebar { padding: 0; }
        .container { max-width: none; margin: 0 }
        .admin-news-entry { align-items: flex-start }
        .page-layout { display: block; }
        .page-layout .container { padding: 52px 10px 10px; }
        .site-sidebar { position: fixed; top: 0; bottom: 0; left: 0; z-index: 1001; width: min(285px, 85vw); height: 100vh; transform: translateX(-100%); transition: transform .2s ease; }
        body.sidebar-open .site-sidebar { transform: translateX(0); }
        .site-sidebar-close, .sidebar-toggle {
            display: block;
            border: 1px solid var(--menu-border);
            background: var(--menu-background);
            color: var(--text-color);
            cursor: pointer;
        }
        .site-sidebar-close { margin-left: auto; font-size: 1.2rem; }
        .sidebar-toggle { position: fixed; top: 8px; left: 8px; z-index: 1002; padding: 5px 9px; }
        .sidebar-backdrop:not([hidden]) { position: fixed; inset: 0; z-index: 1000; display: block; border: 0; background: var(--border-color); opacity: .35; }
        .postheader { display: block; line-height: 1.35 }
        .desktop { display: none !important; }
        .mobile { display: inline; }
        .mobile-post-info { position: relative; display: block; padding: 7px 6px; background: var(--post-background); border-bottom: 1px solid var(--post-border); line-height: 1.25; }
        .mobile-post-info .post-checkbox { position: absolute; top: 7px; left: 6px; width: 16px; height: 16px; margin: 0; }
        .op-post, .reply-post { background: var(--post-background); }
        .op-post { padding: 0; margin: 0 0 5px; border: 1px solid var(--post-border); }
        .reply-post { display: block; width: fit-content; max-width: 100%; padding: 0; margin: 0 0 6px; }
        .mobile-post-info .mobile-date { display: flex }
        .mobile-post-info .mobile-number { display: block; padding-left: 5px; }
        .mobile-file-info { display: block; clear: both; padding: 7px 6px 4px; color: var(--muted-text-color); }
        .post-media { float: none; max-width: 100%; margin: 0; padding: 7px 6px 0; }
        .post-media img { max-width: 100% !important; max-height: 250px; }
        .post-media .desktop-fileinfo { display: none; }
        .post-media .mobile-file-info { text-align: center; }
        .mobile-post-link { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 7px 6px; border-top: 1px solid var(--post-border); background: var(--mobile-link-background); }
        .mobile-post-link .button { color: var(--text-color); padding: 4px 9px; border: 1px solid var(--mobile-button-border); border-radius: 3px; background: var(--menu-background); }
        .mobile-post-content { display: block; padding: 7px 6px; }
        .fileinfo { display: none !important }
        .post-content { margin-top: 3px; line-height: 1.25 }
        .post-menu-submenu { position: static; margin-left: 8px; box-shadow: none }
        .post-menu-submenu.flip { left: auto; right: auto }
        table { max-width: 100%; overflow: hidden }
        input[type=text], input[type=password], textarea { max-width: 100%; }
        .post-form { width: 100%; }
        .post-form ::placeholder { opacity: 1; }
        .post-form-table { display: block; width: 100%; max-width: 480px; margin: 0 auto !important; border-spacing: 0 !important; }
        .post-form-table tbody, .post-form-table tr { display: grid; width: 100%; }
        .post-form-table tr { margin-bottom: 3px; }
        .post-form-table td { display: block; width: 100%; }
        .post-form-table td:first-child { display: none; }
        .post-form-table td + td { padding: 0; }
        .post-form-table tr:first-child td + td { display: flex; align-items: center; gap: 6px; }
        .post-form-table tr:first-child input[type=text] { flex: 1; width: auto; min-width: 0; }
        .post-form-table input[type=text], .post-form-table textarea { display: block; width: 100%; max-width: none; }
        .post-form-table textarea { min-height: 100px; resize: vertical; }
        .post-form-table input[type=submit] { display: block; flex: none; margin-top: 0; }
        .post-form-table input[type=file] { display: block; width: 100%; max-width: 100%; }
        .post-form-table small { display: block; margin-top: 4px; }
        .post-form p { padding: 0 8px; line-height: 1.4; }
        .admin-post-controls { align-items: flex-start; flex-direction: column }
        .admin-post-actions { width: 100% }
    }
    CSS;
}

/**
 * Genera el script cliente compartido por todas las páginas. No hay manejadores
 * en línea ni bloques <script> incrustados: así la CSP puede usar
 * script-src 'self' sin 'unsafe-inline'.
 */
function generateScript(): string {
    return <<<'JS'
    (function () {
        'use strict';

        var threadBaseUrl = document.body ? (document.body.getAttribute('data-thread-base') || '') : '';

        function eachNode(selector, callback) {
            var nodes = document.querySelectorAll(selector);
            for (var i = 0; i < nodes.length; i++) {
                callback(nodes[i]);
            }
        }

        var sidebar = document.getElementById('site-sidebar');
        if (sidebar) {
            var sidebarToggle = document.querySelector('[data-sidebar-toggle]');
            var sidebarBackdrop = document.querySelector('.sidebar-backdrop');
            var sidebarCloseButtons = document.querySelectorAll('[data-sidebar-close]');

            function setSidebarOpen(open) {
                document.body.classList.toggle('sidebar-open', open);
                sidebarBackdrop.hidden = !open;
                sidebarToggle.setAttribute('aria-expanded', String(open));
                if (open) {
                    sidebar.querySelector('.site-sidebar-close').focus();
                } else {
                    sidebarToggle.focus();
                }
            }

            sidebarToggle.addEventListener('click', function () {
                setSidebarOpen(sidebarToggle.getAttribute('aria-expanded') !== 'true');
            });
            for (var closeIndex = 0; closeIndex < sidebarCloseButtons.length; closeIndex++) {
                sidebarCloseButtons[closeIndex].addEventListener('click', function () {
                    setSidebarOpen(false);
                });
            }
            eachNode('#site-sidebar a', function (link) {
                link.addEventListener('click', function () {
                    setSidebarOpen(false);
                });
            });
            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && document.body.classList.contains('sidebar-open')) {
                    setSidebarOpen(false);
                }
            });
        }

        var themeSelect = document.querySelector('[data-theme-select]');
        var themes = { classic: true, sakura: true, ocean: true, midnight: true };
        var savedTheme = 'classic';
        try {
            var storedTheme = localStorage.getItem('tenma-theme');
            if (storedTheme && Object.prototype.hasOwnProperty.call(themes, storedTheme)) {
                savedTheme = storedTheme;
            }
        } catch (error) {
            console.warn('No se pudo leer el tema guardado.', error);
        }

        function applyTheme(theme) {
            if (!Object.prototype.hasOwnProperty.call(themes, theme)) {
                theme = 'classic';
            }
            document.body.setAttribute('data-theme', theme);
            if (themeSelect) {
                themeSelect.value = theme;
            }
        }

        applyTheme(savedTheme);
        if (themeSelect) {
            themeSelect.addEventListener('change', function () {
                applyTheme(themeSelect.value);
                try {
                    localStorage.setItem('tenma-theme', themeSelect.value);
                } catch (error) {
                    console.warn('No se pudo guardar el tema seleccionado.', error);
                }
            });
        }

        var adultWarning = document.querySelector('[data-adult-warning]');
        if (adultWarning) {
            var adultConsentKey = 'tenma-nsfw-accepted';
            var adultWarningAccept = adultWarning.querySelector('[data-adult-warning-accept]');
            var adultWarningReadError = adultWarning.querySelector('[data-adult-warning-read-error]');
            var adultWarningStorageStatus = document.querySelector('[data-adult-warning-storage-status]');
            var adultConsentSaved = false;

            try {
                adultConsentSaved = localStorage.getItem(adultConsentKey) === '1';
            } catch (error) {
                console.warn('No se pudo consultar la aceptación del aviso para adultos.', error);
                adultWarningReadError.hidden = false;
            }

            adultWarning.addEventListener('cancel', function (event) {
                event.preventDefault();
            });

            function closeAdultWarning() {
                document.body.classList.remove('adult-content');
                adultWarning.close();
            }

            if (adultConsentSaved) {
                closeAdultWarning();
            } else {
                adultWarning.removeAttribute('open');
                adultWarning.showModal();
                adultWarningAccept.focus();
            }

            adultWarningAccept.addEventListener('click', function () {
                try {
                    localStorage.setItem(adultConsentKey, '1');
                } catch (error) {
                    console.warn('No se pudo guardar la aceptación del aviso para adultos.', error);
                    adultWarningStorageStatus.hidden = false;
                }
                closeAdultWarning();
            });
        }

        var homeWelcome = document.getElementById('home-welcome');
        if (homeWelcome) {
            var dismissWelcome = homeWelcome.querySelector('[data-dismiss-home-welcome]');
            try {
                homeWelcome.hidden = localStorage.getItem('tenma-home-welcome-dismissed') === '1';
            } catch (error) {
                console.warn('No se pudo leer el estado del aviso desde el almacenamiento local.', error);
            }
            if (dismissWelcome) {
                dismissWelcome.addEventListener('click', function () {
                    homeWelcome.hidden = true;
                    try {
                        localStorage.setItem('tenma-home-welcome-dismissed', '1');
                    } catch (error) {
                        console.warn('No se pudo guardar el cierre del aviso en el almacenamiento local.', error);
                    }
                });
            }
        }

        function quotePost(num) {
            var allTextareas = document.querySelectorAll('textarea[name="com"]');

            // Sin formulario en la página: ir al hilo para responder.
            if (allTextareas.length === 0) {
                window.location.href = threadBaseUrl + encodeURIComponent(num) + '?quote=' + num;
                return;
            }

            // En el tablón solo existe el formulario de creación: ir al hilo.
            if (allTextareas.length === 1) {
                var form = allTextareas[0].closest('form');
                var isCreateForm = form && form.querySelector('input[name="subject"]');
                if (isCreateForm) {
                    window.location.href = threadBaseUrl + encodeURIComponent(num) + '?quote=' + num;
                    return;
                }
            }

            var textarea = allTextareas[allTextareas.length - 1];
            textarea.focus();
            textarea.value += '>>' + num + '\n';
            textarea.scrollIntoView({ behavior: 'smooth', block: 'end' });
        }

        // Mostrar/ocultar el formulario de creación.
        document.addEventListener('click', function (event) {
            var toggle = event.target.closest && event.target.closest('.post-form-toggle');
            if (!toggle) {
                return;
            }
            var formContainer = document.getElementById(toggle.getAttribute('aria-controls'));
            if (!formContainer) {
                return;
            }
            var isExpanded = toggle.getAttribute('aria-expanded') === 'true';
            toggle.setAttribute('aria-expanded', String(!isExpanded));
            formContainer.hidden = isExpanded;
            var heading = toggle.closest('h3');
            if (heading) {
                heading.hidden = !isExpanded;
            }
        });

        // Botones de formato del comentario.
        document.addEventListener('click', function (event) {
            var button = event.target.closest && event.target.closest('.comment-format-button');
            if (!button) {
                return;
            }
            var cell = button.closest('td');
            var textarea = cell ? cell.querySelector('textarea[name="com"]') : null;
            if (!textarea) {
                return;
            }

            var start = textarea.selectionStart;
            var end = textarea.selectionEnd;
            var selectedText = textarea.value.slice(start, end) || 'texto';
            var open = button.getAttribute('data-format-open');
            var close = button.getAttribute('data-format-close');
            textarea.value = textarea.value.slice(0, start) + open + selectedText + close + textarea.value.slice(end);
            textarea.focus();
            textarea.setSelectionRange(start + open.length, start + open.length + selectedText.length);
        });

        // Citar una publicación (clic o teclado).
        function handleQuoteElement(element) {
            var num = element.getAttribute('data-quote');
            if (num) {
                quotePost(num);
            }
        }

        document.addEventListener('click', function (event) {
            if (!event.target.closest) {
                return;
            }
            var quoteElement = event.target.closest('[data-quote]');
            if (!quoteElement) {
                return;
            }
            event.preventDefault();
            handleQuoteElement(quoteElement);
        });

        document.addEventListener('keydown', function (event) {
            if (event.key !== 'Enter' && event.key !== ' ') {
                return;
            }
            if (!event.target.closest) {
                return;
            }
            var quoteElement = event.target.closest('[data-quote]');
            if (!quoteElement) {
                return;
            }
            event.preventDefault();
            handleQuoteElement(quoteElement);
        });

        // Ocultar publicaciones (solo en este navegador).
        function tenmaHiddenPosts() {
            try {
                var hidden = JSON.parse(localStorage.getItem('tenma-hidden-posts') || '[]');
                return Array.isArray(hidden) ? hidden : [];
            } catch (error) {
                return [];
            }
        }

        function createHiddenPlaceholder(postId) {
            var placeholder = document.createElement('div');
            placeholder.className = 'hidden-post-placeholder';
            placeholder.setAttribute('data-hidden-post-id', postId);
            placeholder.appendChild(document.createTextNode('Publicación oculta - '));

            var link = document.createElement('a');
            link.href = '#';
            link.setAttribute('data-show-post', postId);
            link.textContent = 'Mostrar';
            placeholder.appendChild(link);

            return placeholder;
        }

        function tenmaApplyHiddenPosts() {
            var hidden = tenmaHiddenPosts();
            eachNode('[data-post-id]', function (node) {
                var postId = node.getAttribute('data-post-id');
                var threadId = node.getAttribute('data-thread-id');
                var isPostHidden = hidden.indexOf(postId) !== -1;
                var isThreadHidden = threadId !== postId && hidden.indexOf(threadId) !== -1;
                var isHidden = isPostHidden || isThreadHidden;
                var placeholder = node.previousElementSibling;

                if (isHidden) {
                    node.style.display = 'none';
                    if (isPostHidden && !isThreadHidden) {
                        if (!placeholder || placeholder.getAttribute('data-hidden-post-id') !== postId) {
                            node.parentNode.insertBefore(createHiddenPlaceholder(postId), node);
                        }
                    } else if (placeholder && placeholder.getAttribute('data-hidden-post-id') === postId) {
                        placeholder.remove();
                    }
                } else {
                    node.style.display = '';
                    if (placeholder && placeholder.getAttribute('data-hidden-post-id') === postId) {
                        placeholder.remove();
                    }
                }
            });
        }

        function tenmaHidePost(postId) {
            var hidden = tenmaHiddenPosts();
            postId = String(postId);
            if (hidden.indexOf(postId) === -1) {
                hidden.push(postId);
            }
            try {
                localStorage.setItem('tenma-hidden-posts', JSON.stringify(hidden));
            } catch (error) {
                return;
            }
            window.location.reload();
        }

        function tenmaShowHiddenPost(postId) {
            var hidden = tenmaHiddenPosts().filter(function (id) {
                return id !== String(postId);
            });
            try {
                localStorage.setItem('tenma-hidden-posts', JSON.stringify(hidden));
            } catch (error) {
                // Sin almacenamiento local: solo se vuelve a pintar la lista.
            }
            tenmaApplyHiddenPosts();
        }

        document.addEventListener('click', function (event) {
            if (!event.target.closest) {
                return;
            }

            var hideElement = event.target.closest('[data-hide-post]');
            if (hideElement) {
                tenmaHidePost(hideElement.getAttribute('data-hide-post'));
                return;
            }

            var showElement = event.target.closest('[data-show-post]');
            if (showElement) {
                event.preventDefault();
                tenmaShowHiddenPost(showElement.getAttribute('data-show-post'));
            }
        });

        // Confirmación para acciones destructivas (atributo data-confirm).
        document.addEventListener('submit', function (event) {
            var form = event.target;
            if (!form || !form.getAttribute) {
                return;
            }
            var submitter = event.submitter || document.activeElement;
            var message = submitter && submitter.getAttribute
                ? submitter.getAttribute('data-confirm')
                : '';
            message = message || form.getAttribute('data-confirm');
            if (message && !window.confirm(message)) {
                event.preventDefault();
            }
        });

        // Resaltar la publicación apuntada por el hash (#p123).
        function tenmaHighlightPostFromHash() {
            var match = window.location.hash.match(/^#p(\d+)$/);
            if (!match) {
                return;
            }
            var post = document.getElementById('p' + match[1]);
            if (!post) {
                return;
            }
            post.classList.remove('post-highlight');
            void post.offsetWidth;
            post.classList.add('post-highlight');
        }

        window.addEventListener('load', tenmaHighlightPostFromHash);
        window.addEventListener('hashchange', tenmaHighlightPostFromHash);

        document.addEventListener('click', function (event) {
            var link = event.target.closest && event.target.closest('a.quotelink');
            if (link && link.pathname === window.location.pathname && link.hash === window.location.hash) {
                tenmaHighlightPostFromHash();
            }
        });

        // Abrir los archivos multimedia en una ventana flotante y redimensionable.
        function closeMediaViewer(backdrop, returnFocus) {
            backdrop.remove();
            if (returnFocus && returnFocus.focus) {
                returnFocus.focus();
            }
        }

        function openMediaViewer(media, returnFocus) {
            var source = media.currentSrc || media.src;
            if (!source && media.querySelector) {
                var sourceElement = media.querySelector('source[src]');
                source = sourceElement ? sourceElement.src : '';
            }
            if (!source) {
                return;
            }

            var backdrop = document.createElement('div');
            backdrop.className = 'media-viewer-backdrop';
            var viewer = document.createElement('div');
            viewer.className = 'media-viewer-window';
            viewer.setAttribute('role', 'dialog');
            viewer.setAttribute('aria-modal', 'true');
            viewer.setAttribute('aria-label', 'Vista previa del archivo multimedia');

            var titlebar = document.createElement('div');
            titlebar.className = 'media-viewer-titlebar';
            var title = document.createElement('span');
            title.className = 'media-viewer-title';
            title.textContent = source.split('/').pop().split('?')[0] || 'Vista previa';
            var close = document.createElement('button');
            close.className = 'media-viewer-close';
            close.type = 'button';
            close.setAttribute('aria-label', 'Cerrar vista previa');
            close.textContent = '×';
            titlebar.appendChild(title);
            titlebar.appendChild(close);

            var content = document.createElement('div');
            content.className = 'media-viewer-content';
            var preview;
            if (media.tagName.toLowerCase() === 'video') {
                preview = document.createElement('video');
                preview.controls = true;
                preview.src = source;
            } else {
                preview = document.createElement('img');
                preview.src = source;
                preview.alt = media.alt || 'Imagen adjunta';
            }
            content.appendChild(preview);

            var resizeHandle = document.createElement('div');
            resizeHandle.className = 'media-viewer-resize';
            resizeHandle.setAttribute('role', 'button');
            resizeHandle.setAttribute('tabindex', '0');
            resizeHandle.setAttribute('aria-label', 'Redimensionar ventana');
            viewer.appendChild(titlebar);
            viewer.appendChild(content);
            viewer.appendChild(resizeHandle);
            backdrop.appendChild(viewer);
            document.body.appendChild(backdrop);

            viewer.style.width = Math.min(400, window.innerWidth - 24) + 'px';
            viewer.style.height = Math.min(400, window.innerHeight - 24) + 'px';
            close.focus();

            close.addEventListener('click', function () {
                closeMediaViewer(backdrop, returnFocus);
            });
            backdrop.addEventListener('keydown', function (event) {
                if (event.key === 'Tab') {
                    var focusable = viewer.querySelectorAll('button, [tabindex="0"], video[controls]');
                    var first = focusable[0];
                    var last = focusable[focusable.length - 1];
                    if (event.shiftKey && document.activeElement === first) {
                        event.preventDefault();
                        last.focus();
                    } else if (!event.shiftKey && document.activeElement === last) {
                        event.preventDefault();
                        first.focus();
                    }
                } else if (event.target === resizeHandle && (event.key === 'ArrowUp' || event.key === 'ArrowDown' || event.key === 'ArrowLeft' || event.key === 'ArrowRight')) {
                    event.preventDefault();
                    var width = viewer.getBoundingClientRect().width;
                    var height = viewer.getBoundingClientRect().height;
                    var change = event.shiftKey ? 40 : 10;
                    if (event.key === 'ArrowUp') {
                        height += change;
                    } else if (event.key === 'ArrowDown') {
                        height -= change;
                    } else if (event.key === 'ArrowRight') {
                        width += change;
                    } else {
                        width -= change;
                    }
                    viewer.style.width = Math.max(180, Math.min(width, window.innerWidth - 16)) + 'px';
                    viewer.style.height = Math.max(160, Math.min(height, window.innerHeight - 16)) + 'px';
                }
            });

            titlebar.addEventListener('pointerdown', function (event) {
                if (event.target === close) {
                    return;
                }
                var bounds = viewer.getBoundingClientRect();
                var offsetX = event.clientX - bounds.left;
                var offsetY = event.clientY - bounds.top;
                titlebar.setPointerCapture(event.pointerId);
                titlebar.onpointermove = function (moveEvent) {
                    viewer.style.left = Math.max(0, Math.min(moveEvent.clientX - offsetX, window.innerWidth - viewer.offsetWidth)) + 'px';
                    viewer.style.top = Math.max(0, Math.min(moveEvent.clientY - offsetY, window.innerHeight - viewer.offsetHeight)) + 'px';
                    viewer.style.transform = 'none';
                };
                titlebar.onpointerup = titlebar.onpointercancel = function () {
                    titlebar.onpointermove = null;
                    titlebar.onpointerup = null;
                    titlebar.onpointercancel = null;
                };
            });

            resizeHandle.addEventListener('pointerdown', function (event) {
                event.preventDefault();
                var bounds = viewer.getBoundingClientRect();
                var startX = event.clientX;
                var startY = event.clientY;
                var startWidth = bounds.width;
                var startHeight = bounds.height;
                viewer.style.left = bounds.left + 'px';
                viewer.style.top = bounds.top + 'px';
                viewer.style.transform = 'none';
                resizeHandle.setPointerCapture(event.pointerId);
                resizeHandle.onpointermove = function (moveEvent) {
                    viewer.style.width = Math.max(180, Math.min(startWidth + moveEvent.clientX - startX, window.innerWidth - bounds.left - 8)) + 'px';
                    viewer.style.height = Math.max(160, Math.min(startHeight + moveEvent.clientY - startY, window.innerHeight - bounds.top - 8)) + 'px';
                };
                resizeHandle.onpointerup = resizeHandle.onpointercancel = function () {
                    resizeHandle.onpointermove = null;
                    resizeHandle.onpointerup = null;
                    resizeHandle.onpointercancel = null;
                };
            });
        }

        document.addEventListener('click', function (event) {
            var image = event.target.closest && event.target.closest('.post-image-link img');
            var video = event.target.closest && event.target.closest('.post-video-link video');
            var media = image || video;
            if (!media) {
                return;
            }
            event.preventDefault();
            openMediaViewer(media, media.closest('a') || media);
        });

        // Añadir la cita indicada en la URL (?quote=123).
        window.addEventListener('load', function () {
            var match = window.location.href.match(/[?&]quote=(\d+)/);
            if (!match) {
                return;
            }
            var quoteNum = match[1];
            eachNode('textarea[name="com"]', function (textarea) {
                if (textarea.value.indexOf('>>' + quoteNum) === -1) {
                    textarea.value = '>>' + quoteNum + '\n' + textarea.value;
                    textarea.focus();
                }
            });
        });

        // Actualizar los tiempos relativos sin recargar.
        function tenmaUpdateTimes() {
            var now = Math.floor(Date.now() / 1000);
            eachNode('[data-ts]', function (node) {
                var timestamp = parseInt(node.getAttribute('data-ts'), 10);
                if (!timestamp) {
                    return;
                }
                var diff = Math.max(0, now - timestamp);
                var text;
                if (diff < 60) {
                    text = 'Ahora';
                } else if (diff < 3600) {
                    text = 'Hace ' + Math.floor(diff / 60) + 'min';
                } else if (diff < 86400) {
                    text = 'Hace ' + Math.floor(diff / 3600) + 'h';
                } else if (diff < 2592000) {
                    text = 'Hace ' + Math.floor(diff / 86400) + 'd';
                } else if (diff < 31536000) {
                    text = 'Hace ' + Math.floor(diff / 2592000) + 'mes';
                } else {
                    text = 'Hace ' + Math.floor(diff / 31536000) + 'a';
                }
                node.textContent = text;
            });
        }

        // Evitar que el submenú de búsqueda de imagen se salga de la pantalla.
        eachNode('.post-menu-label', function (label) {
            label.addEventListener('mouseenter', function () {
                var submenu = label.querySelector('.post-menu-submenu');
                if (!submenu) {
                    return;
                }
                submenu.classList.remove('flip');
                window.setTimeout(function () {
                    var labelBox = label.getBoundingClientRect();
                    var submenuWidth = submenu.getBoundingClientRect().width;
                    if (labelBox.right + submenuWidth > window.innerWidth) {
                        submenu.classList.add('flip');
                    }
                }, 0);
            });
        });

        tenmaApplyHiddenPosts();
        tenmaUpdateTimes();
        window.setInterval(tenmaUpdateTimes, 30000);
    })();
    JS;
}

