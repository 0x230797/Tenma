<?php
/**
 * =============================================================================
 *  TENMA — configuración del tablón
 * =============================================================================
 */
const DEFAULT_ADMIN_PASSWORD_HASH = '$2y$10$zySRVu7lckJtryP6KgXkeufif94bcBvhbvecQLmhNAFLauqbI/jDy';

/** Intentos de acceso al panel antes de bloquear temporalmente la IP. */
const LOGIN_MAX_ATTEMPTS = 5;
const LOGIN_LOCKOUT_SECS = 900; // 15 minutos

/** Longitud del hash de IP que se almacena en la base de datos. */
const IP_HASH_LENGTH = 16;
const NEWS_TITLE_MAX_LENGTH = 120;
const NEWS_CONTENT_MAX_LENGTH = 20000;

$config = [
    // Nombre, descripción y zona horaria del sitio (zona válida de PHP).
    'title'                     => 'Tenma',
    'subtitle'                  => 'Tablón anónimo para discusión, imágenes y debates breves',
    'timezone'                  => 'America/Mexico_City',
    // Colores en formato hexadecimal CSS (#RRGGBB); fonts acepta una lista CSS.
    'gradient'                  => '#FED6AF',
    'background'                => '#FFFFEE',
    'section'                   => '#FCA',
    'textcolor'                 => '#800',
    'linkcolor'                 => '#0000EE',
    'linkhover'                 => '#FF0000',
    'fonts'                     => 'arial, helvetica, sans-serif',
    'formsidecolor'             => '#EA8',
    'border'                    => '#800',
    'postbackground'            => '#EAD6CA',
    'postborder'                => '#D9BFB7',
    'posternamecolor'           => '#117743',
    'postsubjectcolor'          => '#CC1105',
    'errortextcolor'            => '#B00020',
    'menubackground'            => '#F0E0D6',
    'menuborder'                => '#C9A79D',
    'menuhoverbackground'       => '#E4C8BD',
    'placeholderbackground'     => '#EEAA88',
    'reportcardbackground'      => '#FFF8F2',
    'reportcardborder'          => '#E09060',
    'mutedtextcolor'            => '#888888',
    'helpbordercolor'           => '#DDDDDD',
    'helpdesccolor'             => '#666666',
    'mobilelinkbackground'      => '#EAD6CA',
    'mobilebuttonbordercolor'   => '#C0A69D',

    // Cambia el usuario y reemplaza el hash por uno generado con password_hash(); no uses la contraseña en texto plano.
    'adminusername'      => 'admin',
    'adminpasswordhash'  => DEFAULT_ADMIN_PASSWORD_HASH,
    // Cambia a true solo si necesitas iniciar sesión temporalmente con la contraseña de ejemplo.
    'allowdefaultadminpassword' => true,
    'managecookie'       => 'tenma_manage',
    'adminsessionttl'    => 12 * 3600, // validez de la cookie de administración

    // Rutas relativas a la carpeta del proyecto; conserva / al final de las carpetas.
    'lockfile'           => 'tenma.lock',
    'tenmafile'          => 'index.php',
    'databasefolder'     => 'database/',
    'databasefile'       => 'database/tenma.sqlite',
    'uploadfolder'       => 'uploads/',

    // Hilos por página y páginas máximas por tablón.
    'postsperpage'       => 10,
    'maxpages'           => 10,
    // true fuerza el nombre predeterminado; cooldown está en segundos.
    'forcedanonymity'    => false,
    'cooldown'           => 5,
    // Longitudes máximas en caracteres; maxreplieshown limita las respuestas visibles por hilo.
    'namelimit'          => 20,
    'subjectlimit'       => 100,
    'commentlimit'       => 2000,
    'maxreplieshown'     => 5,

    // Tamaño en bytes (3 * 1024 * 1024 = 3 MB); dimensiones y píxeles máximos.
    'maximagesize'       => 3 * 1024 * 1024,
    'maximagewidth'      => 12000,
    'maximageheight'     => 12000,
    'maximagepixels'     => 40000000, // ~40 megapíxeles
    // Lista de tipos MIME permitidos para imágenes.
    'allowedtypes'       => ['image/jpeg', 'image/png', 'image/gif', 'image/webp'],

    // Frases literales bloqueadas si aparecen en nombre, asunto o comentario.
    'badstrings'         => [],
    // Deja vacío salvo que uses un proxy inverso; agrega solo sus IP o rangos CIDR de confianza.
    'trustedproxies'     => [],
    // Límites por IP hash: publicaciones y reportes en una ventana de una hora.
    'postsperhour'       => 40,
    'reportspershour'    => 12,

    // Textos del tablón
    'defaultname'        => 'Anónimo',
    'deletionphrase'     => 'Eliminado',
    // Cada tablón define una ruta única (slug), nombre, descripción y categoría; adult marca tablones +18.
    'boards' => [
        ['slug'  => 'b',    'name' => 'General',            'description' => 'Conversación y publicaciones variadas',     'category' => 'General'],
        ['slug'  => 's',    'name' => 'Sexy',               'description' => 'Fotografías de mujeres adultas',            'category' => 'NSFW', 'adult' => true],
        ['slug'  => 'h',    'name' => 'Hentai',             'description' => 'Ilustración y animación para adultos',      'category' => 'NSFW', 'adult' => true],
        ['slug'  => 'e',    'name' => 'Ecchi',              'description' => 'Anime y manga para adultos',                'category' => 'NSFW', 'adult' => true],
        ['slug'  => 'lgbt', 'name' => 'LGBT+',              'description' => 'Tablón relacionado con la comunidad LGBT+', 'category' => 'NSFW', 'adult' => true],
        ['slug'  => 'a',    'name' => 'Anime y manga',      'description' => 'Debates sobre anime y manga',               'category' => 'Intereses'],
        ['slug'  => 'v',    'name' => 'Videojuegos',        'description' => 'Debates sobre videojuegos',                 'category' => 'Intereses'],
        ['slug'  => 't',    'name' => 'Tecnología',         'description' => 'Informática, tecnología y dispositivos',    'category' => 'Intereses'],
        ['slug'  => 'co',   'name' => 'Cómics y animación', 'description' => 'Cómics, dibujos animados y animación',      'category' => 'Intereses'],
        ['slug'  => 'sp',   'name' => 'Deportes',           'description' => 'Deportes y competiciones',                  'category' => 'Intereses'],
        ['slug'  => 'x',    'name' => 'Paranormal',         'description' => 'Misterios y temas paranormales',            'category' => 'Intereses'],
    ],
    // Reglas públicas: cada entrada muestra su title y desc. group organiza reglas adicionales.
    'rules' => [
        [
            'title' => 'Respeto y convivencia',
            'desc'  => 'Debate las ideas sin atacar a las personas. No se permiten insultos dirigidos, acoso, amenazas ni incitación a la violencia.',
        ],
        [
            'title' => 'Contenido legal',
            'desc'  => 'No publiques material cuya creación, posesión o distribución infrinja las leyes aplicables.',
        ],
        [
            'title' => 'Privacidad',
            'desc'  => 'No compartas información privada o que permita identificar o localizar a alguien sin su consentimiento, por ejemplo, domicilio, teléfono, documentos o datos de contacto.',
        ],
        [
            'title' => 'Imágenes y archivos',
            'desc'  => 'Solo se aceptan imágenes JPG, PNG, GIF y WEBP de hasta 3 MB por archivo. No intentes subir archivos ejecutables ni disfrazar otros tipos de archivo como imágenes.',
        ],
        [
            'title' => 'Spam y publicidad',
            'desc'  => 'Evita publicar repetidamente, inundar los hilos o enviar publicidad, enlaces comerciales y propaganda no solicitada.',
        ],
        [
            'title' => 'Enlaces y seguridad',
            'desc'  => 'No publiques enlaces o archivos que distribuyan malware, intenten robar credenciales o datos, suplanten identidades o engañen a otros usuarios.',
        ],
        [
            'title' => 'Protección de menores',
            'desc'  => 'No publiques contenido sexual de menores ni información o imágenes que permitan identificarlos, localizarlos o ponerlos en riesgo.',
        ],
        [
            'title' => 'Uso de reportes',
            'desc'  => 'Reporta publicaciones que incumplan estas reglas e indica el motivo. Los reportes se revisan; no los uses para hostigar a otros usuarios.',
        ],
        [
            'title' => 'Moderación',
            'desc'  => 'El administrador puede retirar contenido o bloquear el acceso al tablón, incluso mediante la dirección IP o su hash. Las medidas pueden aplicarse sin aviso previo ante infracciones claras.',
        ],
        [
            'title' => 'Visibilidad del contenido',
            'desc'  => 'Al publicar, aceptas que el contenido se almacene y sea visible públicamente. No publiques nada que necesites mantener privado; el contenido permanecerá disponible hasta que sea eliminado.',
        ],
        [
            'title' => 'Incursiones y acoso coordinado',
            'desc'  => 'No uses Tenma para organizar ataques, inundar otros sitios o animar a otras personas a acosar a usuarios o comunidades.',
        ],
        [
            'title' => 'Suplantación de identidad',
            'desc'  => 'No te hagas pasar por otra persona, por el equipo de administración ni por un servicio oficial. Los avisos administrativos solo aparecen por los canales del propio sitio.',
        ],
        [
            'title' => 'Enlaces y estafas',
            'desc'  => 'No publiques páginas de phishing, descargas engañosas, enlaces acortados para ocultar su destino ni ofertas diseñadas para robar dinero o credenciales.',
        ],
        [
            'title' => 'Reportes y decisiones de moderación',
            'desc'  => 'Incluye el número de publicación y un motivo concreto al reportar. No envíes reportes falsos o repetidos ni publiques datos privados para discutir una decisión de moderación.',
        ],
        [
            'group' => 'media',
            'title' => 'Límites de imágenes',
            'desc'  => 'Cada publicación admite una imagen JPG, PNG, GIF o WEBP de hasta 3 MB. Si necesitas compartir varias, usa publicaciones separadas solo cuando aporten algo a la conversación.',
        ],
        [
            'group' => 'media',
            'title' => 'Archivos auténticos y seguros',
            'desc'  => 'Sube únicamente imágenes válidas. No cambies la extensión de ejecutables, documentos u otros archivos para intentar que el sitio los acepte.',
        ],
        [
            'group' => 'media',
            'title' => 'Privacidad en imágenes',
            'desc'  => 'Antes de subir una imagen, revisa que no muestre rostros, matrículas, documentos, ubicación u otros datos privados sin permiso. No confíes en que la imagen vaya a quedar oculta.',
        ],
        [
            'group' => 'media',
            'title' => 'Texto y formato',
            'desc'  => 'Los comentarios se muestran como texto con formato limitado; el HTML no se ejecuta. No publiques código malicioso, scripts ni instrucciones para engañar a otros usuarios.',
        ],
        [
            'group' => 'general',
            'title' => 'Contenido apropiado para /b/',
            'desc'  => '/b/ es para conversaciones variadas, pero sigue sujeto a todas las reglas globales. El contenido sexual explícito debe permanecer en los tablones marcados +18.',
        ],
        [
            'group' => 'general',
            'title' => 'Hilos claros y pertinentes',
            'desc'  => 'Elige un título que describa el tema, publica en el hilo adecuado y evita crear hilos duplicados para llamar la atención.',
        ],
        [
            'group' => 'interests',
            'title' => 'Publica en el tablón adecuado',
            'desc'  => 'Mantén las conversaciones relacionadas con el tema indicado en cada tablón, por ejemplo anime en /a/, videojuegos en /v/, tecnología en /t/ o deportes en /sp/. Para temas variados, usa /b/.',
        ],
        [
            'group' => 'interests',
            'title' => 'Spoilers y estrenos',
            'desc'  => 'Advierte sobre spoilers al inicio del comentario e indica la obra o el evento. Oculta cada fragmento revelador rodeándolo con doble barra vertical, por ejemplo ||la identidad del personaje||. Solo se ocultarán los fragmentos marcados; el resto del comentario seguirá visible.',
        ],
        [
            'group' => 'interests',
            'title' => 'Debate sobre aficiones',
            'desc'  => 'Puedes criticar obras, equipos, juegos o ideas; no conviertas el desacuerdo en ataques a otros usuarios ni en campañas de hostigamiento.',
        ],
        [
            'group' => 'adult',
            'title' => 'Acceso exclusivo para adultos',
            'desc'  => 'Los tablones marcados +18 son exclusivamente para personas adultas. Tenma muestra un aviso, pero no verifica la edad: si eres menor de edad, no entres ni publiques allí.',
        ],
        [
            'group' => 'adult',
            'title' => 'Personas representadas',
            'desc'  => 'Todo contenido sexual debe representar únicamente a personas adultas cuya edad sea inequívoca. No publiques contenido sexual de menores, de edad ambigua o que los presente como adultos.',
        ],
        [
            'group' => 'adult',
            'title' => 'Consentimiento y privacidad',
            'desc'  => 'No publiques imágenes íntimas de personas reales sin su consentimiento ni datos que permitan identificarlas o localizarlas. Que una imagen esté disponible en otro sitio no significa que tengas permiso para republicarla.',
        ],
        [
            'group' => 'adult',
            'title' => 'Contenido permitido por tablón',
            'desc'  => 'Respeta la descripción de cada tablón +18 y mantén ese contenido dentro de ellos. El aviso de edad no exime de cumplir las reglas globales ni las leyes aplicables.',
        ],
    ],
    // Ejemplos de formato que aparecen en la página de ayuda.
    'helps' => [
        [
            'title'  => 'Citar / responder',
            'syntax' => '>>123',
            'desc'   => 'Cita y enlaza a la publicación No.123.',
            'html'   => '<a class="help-quote-link" href="#">&gt;&gt;123</a>',
        ],
        [
            'title'  => 'Greentext',
            'syntax' => '>texto verde',
            'desc'   => 'Líneas que empiezan con &gt; se muestran en verde.',
            'html'   => '<span class="comment-greentext">&gt;texto verde</span>',
        ],
        [
            'title'  => 'Pinktext',
            'syntax' => '<texto rosa',
            'desc'   => 'Líneas que empiezan con &lt; se muestran en rosa.',
            'html'   => '<span class="comment-pinktext">&lt;texto rosa</span>',
        ],
        [
            'title'  => 'Negrita',
            'syntax' => '**Negrita**',
            'desc'   => 'Rodea el texto con doble asterisco.',
            'html'   => '<strong>Negrita</strong>',
        ],
        [
            'title'  => 'Cursiva',
            'syntax' => '~Cursiva~',
            'desc'   => 'Rodea el texto con tilde.',
            'html'   => '<em>Cursiva</em>',
        ],
        [
            'title'  => 'Subrayado',
            'syntax' => '_Subrayado_',
            'desc'   => 'Rodea el texto con guiones bajos.',
            'html'   => '<u>Subrayado</u>',
        ],
        [
            'title'  => 'Tachado',
            'syntax' => '-Tachado-',
            'desc'   => 'Rodea el texto con guiones.',
            'html'   => '<s>Tachado</s>',
        ],
        [
            'title'  => 'Spoiler',
            'syntax' => '||spoiler||',
            'desc'   => 'Oculta el texto hasta que el lector pase el cursor o lo enfoque.',
            'html'   => '<span class="comment-spoiler" tabindex="0">spoiler</span>',
        ],
    ],
    // Datos públicos de contacto; usa un correo y enlaces HTTPS válidos.
    'contact' => [
        'email' => '',
        'x' => '',
    ],
    // PayPal acepta un enlace HTTPS; completa address con cada dirección real de wallet.
    'donations' => [
        'paypal' => '',
        'crypto' => [
            ['name' => 'Bitcoin',  'symbol' => 'BTC', 'protocol' => 'bitcoin', 'address'  => ''],
            ['name' => 'Ethereum', 'symbol' => 'ETH', 'protocol' => 'ethereum', 'address' => ''],
            ['name' => 'Litecoin', 'symbol' => 'LTC', 'protocol' => 'litecoin', 'address' => ''],
            ['name' => 'Monero',   'symbol' => 'XMR', 'protocol' => 'monero', 'address'   => ''],
        ],
    ],
];

