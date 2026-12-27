<?php
/* =============================================================================
 * 7. BASE DE DATOS
 * ========================================================================== */

/**
 * Devuelve una conexión PDO reutilizable a la base de datos SQLite del tablón.
 */
function getPDO(array $config): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    ensureDir(dirname($config['databasefile']), 0700);

    $pdo = new PDO('sqlite:' . $config['databasefile']);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA journal_mode = WAL');
    $pdo->exec('PRAGMA busy_timeout = 5000');
    $pdo->exec('PRAGMA synchronous = NORMAL');

    $pdo->exec("CREATE TABLE IF NOT EXISTS posts (
        num         INTEGER PRIMARY KEY AUTOINCREMENT,
        name        TEXT    NOT NULL,
        subject     TEXT    NOT NULL DEFAULT '',
        comment     TEXT    NOT NULL DEFAULT '',
        time        TEXT    NOT NULL,
        now         INTEGER NOT NULL,
        postiphash  TEXT    NOT NULL,
        deleted     INTEGER NOT NULL DEFAULT 0,
        image       TEXT    NOT NULL DEFAULT '',
        parent      INTEGER NOT NULL DEFAULT 0,
        filesize    INTEGER NOT NULL DEFAULT 0,
        locked      INTEGER NOT NULL DEFAULT 0,
        pinned      INTEGER NOT NULL DEFAULT 0,
        archived    INTEGER NOT NULL DEFAULT 0,
        archived_at INTEGER NOT NULL DEFAULT 0,
        author_admin INTEGER NOT NULL DEFAULT 0,
        board       TEXT    NOT NULL DEFAULT 'hc',
        approved    INTEGER NOT NULL DEFAULT 1
    )");

    // Migraciones incrementales para instalaciones anteriores.
    $postColumns = $pdo->query('PRAGMA table_info(posts)')->fetchAll(PDO::FETCH_COLUMN, 1);
    foreach ([
        'locked'       => 'ALTER TABLE posts ADD COLUMN locked INTEGER NOT NULL DEFAULT 0',
        'pinned'       => 'ALTER TABLE posts ADD COLUMN pinned INTEGER NOT NULL DEFAULT 0',
        'archived'     => 'ALTER TABLE posts ADD COLUMN archived INTEGER NOT NULL DEFAULT 0',
        'archived_at'  => 'ALTER TABLE posts ADD COLUMN archived_at INTEGER NOT NULL DEFAULT 0',
        'author_admin' => 'ALTER TABLE posts ADD COLUMN author_admin INTEGER NOT NULL DEFAULT 0',
        'board'        => "ALTER TABLE posts ADD COLUMN board TEXT NOT NULL DEFAULT 'hc'",
        'approved'     => 'ALTER TABLE posts ADD COLUMN approved INTEGER NOT NULL DEFAULT 1',
    ] as $column => $migration) {
        if (!in_array($column, $postColumns, true)) {
            $pdo->exec($migration);
        }
    }

    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_posts_parent ON posts(parent)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_posts_ip_time ON posts(postiphash, now)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_posts_visible ON posts(deleted, parent, now)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_posts_board_parent ON posts(board, parent)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_posts_moderation ON posts(approved, deleted, num)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_posts_archive ON posts(board, archived, archived_at, parent)');

    $pdo->exec("CREATE TABLE IF NOT EXISTS bans (
        hash       TEXT    PRIMARY KEY,
        expires_at INTEGER NOT NULL DEFAULT 0,
        reason     TEXT    NOT NULL DEFAULT '',
        created_at INTEGER NOT NULL DEFAULT 0
    )");
    $banColumns = $pdo->query('PRAGMA table_info(bans)')->fetchAll(PDO::FETCH_COLUMN, 1);
    foreach ([
        'expires_at' => 'ALTER TABLE bans ADD COLUMN expires_at INTEGER NOT NULL DEFAULT 0',
        'reason'     => "ALTER TABLE bans ADD COLUMN reason TEXT NOT NULL DEFAULT ''",
        'created_at' => 'ALTER TABLE bans ADD COLUMN created_at INTEGER NOT NULL DEFAULT 0',
    ] as $column => $migration) {
        if (!in_array($column, $banColumns, true)) {
            $pdo->exec($migration);
        }
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS reports (
        id         INTEGER PRIMARY KEY AUTOINCREMENT,
        num        INTEGER NOT NULL,
        reason     TEXT    NOT NULL DEFAULT '',
        time       TEXT    NOT NULL,
        status     TEXT    NOT NULL DEFAULT 'open',
        created_at INTEGER NOT NULL DEFAULT 0
    )");
    $reportColumns = $pdo->query('PRAGMA table_info(reports)')->fetchAll(PDO::FETCH_COLUMN, 1);
    if (!in_array('status', $reportColumns, true)) {
        $pdo->exec("ALTER TABLE reports ADD COLUMN status TEXT NOT NULL DEFAULT 'open'");
    }
    $migrateReportTimestamps = !in_array('created_at', $reportColumns, true);
    if ($migrateReportTimestamps) {
        $pdo->exec('ALTER TABLE reports ADD COLUMN created_at INTEGER NOT NULL DEFAULT 0');
        // Los reportes antiguos solo guardaban la fecha local con formato de texto.
        $legacyReports = $pdo->query('SELECT id, time FROM reports WHERE created_at = 0')->fetchAll(PDO::FETCH_ASSOC);
        $updateReportTime = $pdo->prepare('UPDATE reports SET created_at = :created_at WHERE id = :id');
        foreach ($legacyReports as $legacyReport) {
            if (preg_match('/\A(\d{2}\/\d{2}\/\d{2})\([^)]*\)(\d{2}:\d{2}:\d{2})\z/u', (string)$legacyReport['time'], $matches) === 1) {
                $date = DateTimeImmutable::createFromFormat('!d/m/y H:i:s', $matches[1] . ' ' . $matches[2]);
                if ($date !== false) {
                    $updateReportTime->execute([
                        'created_at' => $date->getTimestamp(),
                        'id'         => (int)$legacyReport['id'],
                    ]);
                }
            }
        }
    }
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_reports_num ON reports(num)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_reports_status_created ON reports(status, created_at)');

    $pdo->exec("CREATE TABLE IF NOT EXISTS login_attempts (
        hash        TEXT    PRIMARY KEY,
        attempts    INTEGER NOT NULL DEFAULT 0,
        lastattempt INTEGER NOT NULL DEFAULT 0
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS site_settings (
        setting_key   TEXT PRIMARY KEY,
        setting_value TEXT NOT NULL DEFAULT ''
    )");

    // Ventanas de limitación de peticiones (reportes, publicaciones, etc.).
    $pdo->exec("CREATE TABLE IF NOT EXISTS rate_limits (
        bucket       TEXT    PRIMARY KEY,
        hits         INTEGER NOT NULL DEFAULT 0,
        window_start INTEGER NOT NULL DEFAULT 0
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS news_posts (
        id         INTEGER PRIMARY KEY AUTOINCREMENT,
        title      TEXT    NOT NULL,
        content    TEXT    NOT NULL,
        created_at INTEGER NOT NULL,
        updated_at INTEGER NOT NULL DEFAULT 0
    )");
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_news_posts_created ON news_posts(created_at, id)');

    return $pdo;
}

/**
 * Lee un ajuste del sitio y devuelve un valor vacío si todavía no está guardado.
 */
function getSiteSetting(array $config, string $key): string {
    $stmt = getPDO($config)->prepare('SELECT setting_value FROM site_settings WHERE setting_key = :key');
    $stmt->execute(['key' => $key]);
    $value = $stmt->fetchColumn();
    return $value !== false ? (string)$value : '';
}

/**
 * Guarda un ajuste editable desde el panel de administración.
 */
function setSiteSetting(array $config, string $key, string $value): void {
    getPDO($config)->prepare(
        'INSERT INTO site_settings (setting_key, setting_value) VALUES (:key, :value)
         ON CONFLICT(setting_key) DO UPDATE SET setting_value = excluded.setting_value'
    )->execute(['key' => $key, 'value' => $value]);
}

function getNewsPosts(array $config): array {
    return getPDO($config)->query(
        'SELECT id, title, content, created_at, updated_at FROM news_posts ORDER BY created_at DESC, id DESC'
    )->fetchAll(PDO::FETCH_ASSOC);
}

function getNewsPostById(array $config, int $id): ?array {
    $stmt = getPDO($config)->prepare(
        'SELECT id, title, content, created_at, updated_at FROM news_posts WHERE id = :id'
    );
    $stmt->execute(['id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row !== false ? $row : null;
}

function createNewsPost(array $config, string $title, string $content, int $createdAt): int {
    $stmt = getPDO($config)->prepare(
        'INSERT INTO news_posts (title, content, created_at) VALUES (:title, :content, :created_at)'
    );
    $stmt->execute(['title' => $title, 'content' => $content, 'created_at' => $createdAt]);
    return (int)getPDO($config)->lastInsertId();
}

function updateNewsPost(array $config, int $id, string $title, string $content, int $updatedAt): void {
    getPDO($config)->prepare(
        'UPDATE news_posts SET title = :title, content = :content, updated_at = :updated_at WHERE id = :id'
    )->execute(['id' => $id, 'title' => $title, 'content' => $content, 'updated_at' => $updatedAt]);
}

function deleteNewsPost(array $config, int $id): bool {
    $stmt = getPDO($config)->prepare('DELETE FROM news_posts WHERE id = :id');
    $stmt->execute(['id' => $id]);
    return $stmt->rowCount() > 0;
}

/* =============================================================================
 * 8. PUBLICACIONES, BANEOS, REPORTES Y LÍMITES
 * ========================================================================== */

function threadActionIcons(): array {
    $icons = [
        'admin.gif'       => 'R0lGODlhEAAQAJECAAAAAPAAAP///wAAACH5BAEAAAIALAAAAAAQABAAAAIvlI+pq+D9DAgUoFkPDlbs7lFZKIJOJJ3MyraoB14jFpOcVMpzrnF3OKlZYsMWowAAOw==',
        'thread-lock.gif' => 'R0lGODlhEAAQANUhAKGhoWqp6Qh1uYWs5hZl0Jq56HSk42Oc4TCG1lOW3UGO2aqqqoO16cHS6t7e3tDb6sXFxezs7Le3twxyvhBuxRVpzBpnzLm5uQlzusrY6rjM6RJqyA1wwKrC6Obm5tvg6sHBwQAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAACH5BAEAACEALAAAAAAQABAAAAZywJBwSCwaAcikcQiIQJ4XCWDZdCSRl2kRYCUCpMcuE0wkLDwLC4FgWYAWlXLk88g0GppOgUEpPwoDAwYHCQoIDBN+gIKEhgwYZRmLg4UIAQJlDZONlphDBJqBlIaXRBUMAamqqp5CGxQcExgCtLWtS7hBADs=',
        'thread-pin.gif'  => 'R0lGODlhEAAQAOZhADNVoDhbplWQ1jt4yDJvwZW036fE6KPC50JkrFuT1StKl2if3VuR1Ehxtxw2h0mCzVeR1iBBkzBUoW+e2tzc3CVGlXR0dCpVpqG+5DRxxSVXqyI+jS5Qnpq75WJvl16T1FuU13un3IaGhjhzxHFxcZKw3FV+wGxsbGx5n6ioqJ+fny9Pm9TU1FuP05G25TFSnS5Pm4Sx5C5qv6/J7F6X2SxJlo+Pjz98yoOn2VyW2ZW136fE6Udts7LN7kVrsYSt30lrsHim3Gyc2VN6vEOAzIWv4UNorz1qs5SUlDNvwXyq4aTC52ae3Zy44T15x0tyt0RstE6J0Hd3d8jIyDhkr1R9wEtsr6LB50uFzkBkrlKN04uy4mGV1Hir4oKCgo+46BkyhAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAACH5BAEAAGEALAAAAAAQABAAAAeFgGGCg4RVJoSIhA1XM0OJiVBdXwZPj4Q8C0wxGD6WYUY6RTQ5Sk1ZhAGpCAVbIBACAhNAg1YlO0sHPwlaRwC+gy84QT0dIR9RVDCPEk4MLlxYRAqeHCMPQjcDNZ4oKwQDLUkblioUHhUyGReWNixIghEaDo9eUyKEYI8WKVKehCQn/BEKBAA7',
        'thread-archive.gif' => 'iVBORw0KGgoAAAANSUhEUgAAABAAAAAQCAMAAAAoLQ9TAAAAIGNIUk0AAHomAACAhAAA+gAAAIDoAAB1MAAA6mAAADqYAAAXcJy6UTwAAADGUExURQAAAE+LxkGAuiNvrS1dpbzP6bzP6L7Q6b3P6b3Q6bXK6cDR6kCDwTh6tDx+uTh5tDV9vjF5t5q75nml4nil4n2o5Hyn5Hmm43ym40V0uTJfp3Wh3nel43un43Wj32+f3Hej4Xum43qm4z+CwD6Bvzd9vDh+vTR9ujBxsythqC10sS53tTF6uDh9uzt/vDp9uzh7t3ek4Xil4XWj4SVTm0BvtThlrXWi4HSj4Xak4jd9uTN7uCt0sihysid0tC9ysi9coStVnY144yIAAAABdFJOUwBA5thmAAAAAWJLR0QAiAUdSAAAAAlwSFlzAAAD2AAAA9gBbkdjNQAAAAd0SU1FB+oMGxUpAolGMIcAAAAldEVYdGRhdGU6Y3JlYXRlADIwMjYtMTItMjdUMjE6NDE6MDArMDA6MDAlmGzjAAAAJXRFWHRkYXRlOm1vZGlmeQAyMDI2LTEyLTI3VDIxOjQxOjAwKzAwOjAwVMXUXwAAACh0RVh0ZGF0ZTp0aW1lc3RhbXAAMjAyNi0xMi0yN1QyMTo0MTowMiswMDowMJRP5KkAAAGMaVRYdFhNTDpjb20uYWRvYmUueG1wAAAAAAA8P3hwYWNrZXQgYmVnaW49J++7vycgaWQ9J1c1TTBNcENlaGlIenJlU3pOVGN6a2M5ZCc/Pgo8eDp4bXBtZXRhIHhtbG5zOng9J2Fkb2JlOm5zOm1ldGEvJyB4OnhtcHRrPSdJbWFnZTo6RXhpZlRvb2wgMTIuOTgnPgo8cmRmOlJERiB4bWxuczpyZGY9J2h0dHA6Ly93d3cudzMub3JnLzE5OTkvMDIvMjItcmRmLXN5bnRheC1ucyMnPgoKIDxyZGY6RGVzY3JpcHRpb24gcmRmOmFib3V0PScnCiAgeG1sbnM6cGRmPSdodHRwOi8vbnMuYWRvYmUuY29tL3BkZi8xLjMvJz4KICA8cGRmOlByb2R1Y2VyPk9ubGluZS1Db252ZXJ0PC9wZGY6UHJvZHVjZXI+CiA8L3JkZjpEZXNjcmlwdGlvbj4KPC9yZGY6UkRGPgo8L3g6eG1wbWV0YT4KPD94cGFja2V0IGVuZD0ncic/PrmhSzAAAACUSURBVBjTY2DABIyMjEwgwMzMzALms7Kxs3NwcrCysnJxg0QYuYFKeHj5+AUEWWACQkJCwiKiYuJIAhKSUtIycAEeWVk5eQVFJVm4gDKPiqqauoYmRICJWwgOoAJAW7S0dXT19A1gAkA5cUNDI2MThICoqZmimBhMAGiLrKG5iIUlXMDK2sbWzt7BESLAzIIMMP0OAAYeDd6PXb4rAAAAAElFTkSuQmCC',
    ];

    $decodedIcons = [];
    foreach ($icons as $filename => $encoded) {
        $image = base64_decode($encoded, true);
        if ($image === false) {
            throw new RuntimeException('No se pudo decodificar el icono ' . $filename . '.');
        }
        $decodedIcons[$filename] = $image;
    }
    return $decodedIcons;
}

/**
 * Lee todas las publicaciones almacenadas y las devuelve como un array asociativo.
 */
function readPosts(array $config): array {
    return getPDO($config)->query('SELECT * FROM posts ORDER BY num ASC')->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Lee solo las publicaciones aprobadas que pueden aparecer en el sitio público.
 */
function readPublicPosts(array $config): array {
    $boardSlugs = array_keys(boardDefinitions($config));
    if ($boardSlugs === []) {
        return [];
    }
    // Conserva publicaciones históricas sin tablón, cuyo slug predeterminado es "hc".
    $boardSlugs[] = 'hc';

    $placeholders = [];
    $parameters = [];
    foreach ($boardSlugs as $index => $slug) {
        $placeholder = 'board_' . $index;
        $placeholders[] = ':' . $placeholder;
        $parameters[$placeholder] = $slug;
    }

    $stmt = getPDO($config)->prepare(
        'SELECT * FROM posts WHERE approved = 1 AND board IN (' . implode(', ', $placeholders) . ') ORDER BY num ASC'
    );
    $stmt->execute($parameters);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Busca una publicación concreta por su identificador numérico.
 */
function getPostByNum(array $config, int $num): ?array {
    $stmt = getPDO($config)->prepare('SELECT * FROM posts WHERE num = :num');
    $stmt->execute(['num' => $num]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row !== false ? $row : null;
}

/**
 * Busca una publicación aprobada y no eliminada para una ruta pública.
 */
function getPublicPostByNum(array $config, int $num): ?array {
    $stmt = getPDO($config)->prepare(
        'SELECT * FROM posts WHERE num = :num AND approved = 1 AND deleted = 0'
    );
    $stmt->execute(['num' => $num]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row !== false ? $row : null;
}

/**
 * Aprueba una publicación pendiente.
 */
function approvePost(array $config, int $num): void {
    getPDO($config)->prepare(
        'UPDATE posts SET approved = 1 WHERE num = :num AND approved = 0 AND deleted = 0'
    )->execute(['num' => $num]);
}

/**
 * Cambia el estado de bloqueo o fijado de un hilo.
 */
function setThreadFlag(array $config, int $num, string $flag, bool $enabled): void {
    if (!in_array($flag, ['locked', 'pinned'], true)) {
        throw new InvalidArgumentException('El estado del hilo no es válido.');
    }
    getPDO($config)->prepare("UPDATE posts SET $flag = :enabled WHERE num = :num AND parent = 0")
        ->execute(['enabled' => $enabled ? 1 : 0, 'num' => $num]);
}

/**
 * Archiva un hilo aprobado y activo, cerrándolo para nuevas respuestas.
 */
function archiveThread(array $config, int $num, int $archivedAt): bool {
    $stmt = getPDO($config)->prepare(
        'UPDATE posts SET archived = 1, archived_at = :archived_at, locked = 1
         WHERE num = :num AND parent = 0 AND approved = 1 AND deleted = 0 AND archived = 0'
    );
    $stmt->execute(['archived_at' => $archivedAt, 'num' => $num]);
    return $stmt->rowCount() === 1;
}

/**
 * Recupera todas las respuestas asociadas a un hilo.
 */
function getRepliesOf(array $config, int $parent): array {
    $stmt = getPDO($config)->prepare('SELECT * FROM posts WHERE parent = :parent');
    $stmt->execute(['parent' => $parent]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Inserta una nueva publicación y devuelve su ID asignado.
 */
function insertPost(array $config, array $data): int {
    $pdo  = getPDO($config);
    $stmt = $pdo->prepare('INSERT INTO posts
        (name, subject, comment, time, now, postiphash, deleted, image, parent, filesize, author_admin, board, approved)
        VALUES (:name, :subject, :comment, :time, :now, :postiphash, 0, :image, :parent, :filesize, :author_admin, :board, :approved)');
    $stmt->execute($data);
    return (int)$pdo->lastInsertId();
}

/**
 * Marca una publicación como eliminada sin borrar su registro.
 */
function markPostDeleted(array $config, int $num): void {
    getPDO($config)->prepare('UPDATE posts SET deleted = 1 WHERE num = :num')->execute(['num' => $num]);
}

/**
 * Comprueba que un nombre de archivo de subida sea simple (sin rutas ni
 * caracteres raros). Se aplica al leerlo de la base de datos para que un
 * registro manipulado no pueda apuntar fuera de uploads/.
 */
function isSafeUploadName(string $name): bool {
    return $name !== ''
        && basename($name) === $name
        && preg_match('/\A[A-Za-z0-9._-]+\z/', $name) === 1;
}

/**
 * Elimina el archivo de imagen asociado a una publicación, si existe.
 * Valida el nombre para descartar rutas manipuladas almacenadas en la BD.
 */
function deletePostImageFile(array $config, array $post): void {
    $image = (string)($post['image'] ?? '');
    if ($image === '') {
        return;
    }

    if (!isSafeUploadName($image)) {
        throw new RuntimeException('No se puede eliminar una imagen con un nombre de archivo no válido.');
    }

    $path = rtrim($config['uploadfolder'], '/') . '/' . $image;
    if ((is_file($path) || is_link($path)) && !@unlink($path)) {
        throw new RuntimeException('No se pudo eliminar una imagen de uploads: ' . $image);
    }
}

/**
 * Elimina la imagen de una publicación y la marca como eliminada. Si es el
 * primer mensaje de un hilo, marca también todas sus respuestas para no
 * dejar registros huérfanos ni imágenes accesibles.
 */
function deletePostCompletely(array $config, int $num): void {
    $post = getPostByNum($config, $num);
    if ($post === null) {
        return;
    }

    $replies = (int)$post['parent'] === 0 ? getRepliesOf($config, $num) : [];
    deletePostImageFile($config, $post);
    foreach ($replies as $reply) {
        deletePostImageFile($config, $reply);
    }

    markPostDeleted($config, $num);
    deleteReportsForPost($config, $num);
    foreach ($replies as $reply) {
        markPostDeleted($config, (int)$reply['num']);
        deleteReportsForPost($config, (int)$reply['num']);
    }
}

/**
 * Borra un hilo completo y sus imágenes y reportes asociados.
 */
function deleteThreadCompletely(array $config, int $threadnum): void {
    $op = getPostByNum($config, $threadnum);
    if ($op !== null) {
        deletePostImageFile($config, $op);
    }
    foreach (getRepliesOf($config, $threadnum) as $reply) {
        deletePostImageFile($config, $reply);
    }

    $pdo = getPDO($config);
    $pdo->prepare('DELETE FROM reports WHERE num = :num OR num IN (SELECT num FROM posts WHERE parent = :parent)')
        ->execute(['num' => $threadnum, 'parent' => $threadnum]);
    $pdo->prepare('DELETE FROM posts WHERE num = :num OR parent = :parent')
        ->execute(['num' => $threadnum, 'parent' => $threadnum]);

}

/**
 * Mantiene el límite de hilos activos y archivados en cada tablón.
 */
function enforceThreadLimits(array $config): void {
    $activeLimit  = (int)$config['postsperpage'] * (int)$config['maxpages'];
    $archiveLimit = 50;
    $posts        = readPublicPosts($config);

    foreach (boardDefinitions($config) as $slug => $_board) {
        $boardPosts = array_values(array_filter(
            $posts,
            static fn(array $post): bool => (string)($post['board'] ?? 'hc') === $slug
        ));
        $activeThreads = array_values(array_filter(
            getThreads($boardPosts),
            static fn(array $thread): bool => empty($thread['op']['archived'])
        ));

        while (count($activeThreads) > $activeLimit) {
            $leastActive = array_pop($activeThreads);
            if ($leastActive !== null) {
                archiveThread($config, (int)$leastActive['op']['num'], time());
            }
        }

        $stmt = getPDO($config)->prepare(
            'SELECT num FROM posts
             WHERE board = :board AND parent = 0 AND approved = 1 AND deleted = 0 AND archived = 1
             ORDER BY archived_at ASC, num ASC'
        );
        $stmt->execute(['board' => $slug]);
        $archivedThreadNums = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

        while (count($archivedThreadNums) > $archiveLimit) {
            $oldestArchived = array_shift($archivedThreadNums);
            deleteThreadCompletely($config, $oldestArchived);
        }
    }
}

/**
 * Comprueba si una IP o hash de IP está baneado. Devuelve la marca de tiempo
 * de expiración (0 = permanente) o null si no hay baneo activo.
 */
function getActiveBanExpiration(array $config, string $hash, string $legacyHash = ''): ?int {
    if ($legacyHash !== '') {
        $stmt = getPDO($config)->prepare('SELECT expires_at FROM bans
            WHERE (hash = :hash OR hash = :legacy) AND (expires_at = 0 OR expires_at > :now)
            ORDER BY CASE WHEN expires_at = 0 THEN 0 ELSE 1 END, expires_at DESC LIMIT 1');
        $stmt->execute(['hash' => $hash, 'legacy' => $legacyHash, 'now' => time()]);
    } else {
        $stmt = getPDO($config)->prepare('SELECT expires_at FROM bans
            WHERE hash = :hash AND (expires_at = 0 OR expires_at > :now)');
        $stmt->execute(['hash' => $hash, 'now' => time()]);
    }
    $expiresAt = $stmt->fetchColumn();
    return $expiresAt === false ? null : (int)$expiresAt;
}

function formatBanTimeRemaining(int $seconds): string {
    if ($seconds < 60) {
        return 'menos de un minuto';
    }

    $units = [
        'día'    => 86400,
        'hora'   => 3600,
        'minuto' => 60,
    ];
    $parts = [];
    foreach ($units as $unit => $unitSeconds) {
        $amount = intdiv($seconds, $unitSeconds);
        if ($amount > 0) {
            $parts[] = $amount . ' ' . $unit . ($amount === 1 ? '' : 's');
            $seconds %= $unitSeconds;
        }
        if (count($parts) === 2) {
            break;
        }
    }

    return implode(' y ', $parts);
}

/**
 * Añade o actualiza un baneo. expiresAt = 0 representa un baneo permanente.
 */
function addBan(array $config, string $hash, int $expiresAt = 0, string $reason = ''): void {
    getPDO($config)->prepare('INSERT INTO bans (hash, expires_at, reason, created_at)
        VALUES (:hash, :expires_at, :reason, :created_at)
        ON CONFLICT(hash) DO UPDATE SET expires_at = excluded.expires_at,
            reason = excluded.reason, created_at = excluded.created_at')
        ->execute([
            'hash'       => $hash,
            'expires_at' => $expiresAt,
            'reason'     => mb_substr(trim($reason), 0, 500),
            'created_at' => time(),
        ]);
}

/**
 * Devuelve todos los baneos registrados.
 */
function getBans(array $config, string $status = 'all'): array {
    if (!in_array($status, ['all', 'active', 'expired'], true)) {
        throw new InvalidArgumentException('El filtro de baneos no es válido.');
    }

    $query = 'SELECT hash, expires_at, reason, created_at FROM bans';
    if ($status === 'active') {
        $query .= ' WHERE expires_at = 0 OR expires_at > :now';
    } elseif ($status === 'expired') {
        $query .= ' WHERE expires_at > 0 AND expires_at <= :now';
    }
    $query .= ' ORDER BY expires_at DESC, hash ASC';

    $stmt = getPDO($config)->prepare($query);
    if ($status === 'all') {
        $stmt->execute();
    } else {
        $stmt->execute(['now' => time()]);
    }
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function removeBan(array $config, string $hash): void {
    getPDO($config)->prepare('DELETE FROM bans WHERE hash = :hash')->execute(['hash' => $hash]);
}

/**
 * Registra un reporte de moderación para una publicación concreta.
 */
function insertReport(array $config, int $num, string $reason): void {
    getPDO($config)->prepare('INSERT INTO reports (num, reason, time, status, created_at)
        VALUES (:num, :reason, :time, \'open\', :created_at)')
        ->execute([
            'num'        => $num,
            'reason'     => $reason,
            'time'       => spanishDate(),
            'created_at' => time(),
        ]);
}

function getReports(array $config, string $status = 'open', string $reason = '', ?int $from = null, ?int $until = null): array {
    if (!in_array($status, ['all', 'open', 'reviewed', 'resolved'], true)) {
        throw new InvalidArgumentException('El filtro de reportes no es válido.');
    }

    $conditions = [];
    $parameters = [];
    if ($status !== 'all') {
        $conditions[] = 'status = :status';
        $parameters['status'] = $status;
    }
    if ($reason !== '') {
        $conditions[] = "reason LIKE :reason ESCAPE '!'";
        $parameters['reason'] = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $reason) . '%';
    }
    if ($from !== null) {
        $conditions[] = 'created_at >= :from';
        $parameters['from'] = $from;
    }
    if ($until !== null) {
        $conditions[] = 'created_at < :until';
        $parameters['until'] = $until;
    }

    $query = 'SELECT * FROM reports'
        . ($conditions !== [] ? ' WHERE ' . implode(' AND ', $conditions) : '')
        . ' ORDER BY created_at DESC, id DESC';
    $stmt = getPDO($config)->prepare($query);
    $stmt->execute($parameters);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getReportStatusCounts(array $config): array {
    $counts = ['open' => 0, 'reviewed' => 0, 'resolved' => 0];
    $rows = getPDO($config)->query('SELECT status, COUNT(*) AS total FROM reports GROUP BY status')
        ->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $row) {
        if (isset($counts[$row['status']])) {
            $counts[$row['status']] = (int)$row['total'];
        }
    }
    return $counts;
}

function updateReportsStatus(array $config, array $ids, string $status): void {
    if (!in_array($status, ['open', 'reviewed', 'resolved'], true) || $ids === []) {
        throw new InvalidArgumentException('La acción sobre los reportes no es válida.');
    }

    foreach (array_chunk(array_values($ids), 500) as $batch) {
        $placeholders = [];
        $parameters = ['status' => $status];
        foreach ($batch as $index => $id) {
            $placeholder = 'id' . $index;
            $placeholders[] = ':' . $placeholder;
            $parameters[$placeholder] = (int)$id;
        }

        getPDO($config)->prepare('UPDATE reports SET status = :status WHERE id IN ('
            . implode(', ', $placeholders) . ')')->execute($parameters);
    }
}

function deleteReport(array $config, int $id): void {
    getPDO($config)->prepare('DELETE FROM reports WHERE id = :id')->execute(['id' => $id]);
}

function deleteReportsForPost(array $config, int $num): void {
    getPDO($config)->prepare('DELETE FROM reports WHERE num = :num')->execute(['num' => $num]);
}

/**
 * Lanza un error si el hash de IP indicado ha superado el número máximo de
 * intentos fallidos de acceso al panel en la ventana de tiempo configurada.
 */
function checkLoginRateLimit(array $config, string $hash): void {
    $stmt = getPDO($config)->prepare('SELECT attempts, lastattempt FROM login_attempts WHERE hash = :hash');
    $stmt->execute(['hash' => $hash]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row && (int)$row['attempts'] >= LOGIN_MAX_ATTEMPTS
        && (time() - (int)$row['lastattempt']) < LOGIN_LOCKOUT_SECS) {
        $wait = (int)ceil((LOGIN_LOCKOUT_SECS - (time() - (int)$row['lastattempt'])) / 60);
        header('Retry-After: ' . max(60, $wait * 60));
        showError($config, 'Demasiados intentos fallidos. Espera unos ' . max(1, $wait) . ' minuto(s) antes de volver a intentarlo.', 429);
    }
}

/**
 * Registra un intento fallido de acceso al panel de administración.
 */
function registerFailedLogin(array $config, string $hash): void {
    $now = time();
    getPDO($config)->prepare('INSERT INTO login_attempts (hash, attempts, lastattempt)
        VALUES (:hash, 1, :now)
        ON CONFLICT(hash) DO UPDATE SET
            attempts = CASE
                WHEN excluded.lastattempt - login_attempts.lastattempt > ' . LOGIN_LOCKOUT_SECS . ' THEN 1
                ELSE login_attempts.attempts + 1
            END,
            lastattempt = excluded.lastattempt')
        ->execute(['hash' => $hash, 'now' => $now]);
}

/**
 * Limpia el contador de intentos fallidos tras un inicio de sesión correcto.
 */
function clearLoginAttempts(array $config, string $hash): void {
    getPDO($config)->prepare('DELETE FROM login_attempts WHERE hash = :hash')->execute(['hash' => $hash]);
}

/**
 * Última publicación de una IP (para el tiempo de espera y la detección de
 * duplicados). El límite se aplica por IP, no de forma global.
 */
function getLastPostByHash(array $config, string $hash): ?array {
    $stmt = getPDO($config)->prepare('SELECT * FROM posts WHERE postiphash = :hash ORDER BY num DESC LIMIT 1');
    $stmt->execute(['hash' => $hash]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row !== false ? $row : null;
}

/**
 * Cuenta las publicaciones de una IP desde un instante dado.
 */
function countPostsByHashSince(array $config, string $hash, int $since): int {
    $stmt = getPDO($config)->prepare('SELECT COUNT(*) FROM posts WHERE postiphash = :hash AND now >= :since');
    $stmt->execute(['hash' => $hash, 'since' => $since]);
    return (int)$stmt->fetchColumn();
}

/* =============================================================================
 * 9. LIMITADOR DE PETICIONES
 * ========================================================================== */

/**
 * Limitador de ventana fija por "bucket" (por ejemplo "report:<hash>").
 * Devuelve true si la petición se permite y false si se superó el límite.
 */
function rateLimitAllow(array $config, string $bucket, int $max, int $window): bool {
    $pdo = getPDO($config);
    $now = time();

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT hits, window_start FROM rate_limits WHERE bucket = :bucket');
        $stmt->execute(['bucket' => $bucket]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row === false || ($now - (int)$row['window_start']) >= $window) {
            $pdo->prepare('INSERT INTO rate_limits (bucket, hits, window_start) VALUES (:bucket, 1, :now)
                ON CONFLICT(bucket) DO UPDATE SET hits = 1, window_start = excluded.window_start')
                ->execute(['bucket' => $bucket, 'now' => $now]);
            $pdo->commit();
            return true;
        }

        if ((int)$row['hits'] >= $max) {
            $pdo->commit();
            return false;
        }

        $pdo->prepare('UPDATE rate_limits SET hits = hits + 1 WHERE bucket = :bucket')
            ->execute(['bucket' => $bucket]);
        $pdo->commit();
        return true;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

/**
 * Elimina ventanas caducadas para que la tabla no crezca sin control.
 */
function pruneRateLimits(array $config): void {
    getPDO($config)->prepare('DELETE FROM rate_limits WHERE window_start < :limit')
        ->execute(['limit' => time() - 86400]);
}

/**
 * Muestra el error de baneo activo y termina la petición.
 */
function enforceBan(array $config, string $hash, string $legacyHash): void {
    // El administrador autenticado nunca queda fuera del panel: de lo
    // contrario un baneo por error de su propia IP sería irreversible.
    if (isAdminAuthenticated($config)) {
        return;
    }

    $expiresAt = getActiveBanExpiration($config, $hash, $legacyHash);
    if ($expiresAt === null) {
        return;
    }

    $message = $expiresAt === 0
        ? '<h3>Estás baneado de este tablón.</h3><br><h4>Tu baneo es permanente.</h4>'
        : '<h3>Estás baneado temporalmente de este tablón.</h3><br><h4>Tiempo restante: '
            . e(formatBanTimeRemaining(max(0, $expiresAt - time()))) . '.</h4>';

    showError($config, $message, 403, true);
}

