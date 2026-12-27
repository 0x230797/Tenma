# Tenma

Tenma es un tablón anónimo de discusión inspirado en los *imageboards*. Guarda publicaciones, reportes, baneos y ajustes en SQLite; PHP consulta esos datos y renderiza cada página al solicitarla. `index.php` enruta las peticiones, `config.php` contiene la configuración y `app/` separa el arranque, las utilidades, el acceso a datos, las vistas, los recursos y los controladores. Las imágenes subidas continúan almacenándose en `uploads/`.

## Funciones principales

- Crear hilos con imagen y responder con texto, imagen o ambos.
- Abrir las imágenes de las publicaciones en una ventana flotante que se puede mover y redimensionar sin alterar el diseño.
- Citar publicaciones con `>>123`; mostrar enlaces de vuelta a las publicaciones que las citan.
- Dar formato a comentarios: greentext (`>texto`), pinktext (`<texto`), negrita (`**texto**`), cursiva (`~texto~`) y subrayado (`_texto_`).
- Mostrar actividad reciente, un directorio de tablones, imágenes y estadísticas en la página principal.
- Ofrecer una página de donaciones con enlaces configurables para PayPal y wallets de Bitcoin, Ethereum, Litecoin y Monero.
- Publicar, editar y eliminar noticias desde la pestaña **Blog / Noticias** del panel de administración.
- Separar hilos y respuestas por tablón: General, Videojuegos, Anime y manga, Meta / soporte y NSFW (+18). Las publicaciones existentes se conservan en General al actualizar.
- Usar el tablón desde escritorio o móvil, ocultar publicaciones localmente en el navegador y eliminar las propias.
- Reportar contenido desde el menú de una publicación.
- Consultar un resumen de reportes nuevos, publicaciones pendientes, publicaciones visibles y baneos activos.
- Filtrar reportes por estado, motivo y fecha; marcarlos como revisados, resolverlos o reabrirlos sin perder su historial.
- Administrar baneos activos y vencidos, guardando el motivo y la fecha de creación junto con su expiración.
- Eliminar varias publicaciones seleccionadas y saltar al hilo desde el reporte correspondiente.
- Banear por el hash asociado a una publicación durante 1 hora, 1 día, 7 días, 30 días o permanentemente.
- Mostrar un banner aleatorio arriba de cada tablón desde `imgs/banners/` (JPG, JPEG, PNG, GIF o WEBP).
- Mostrar avisos importantes en los tablones, dentro de los hilos y en Overboard.
- Usar el diseño responsive en móvil, con menú lateral, formularios de hilo y respuesta plegables y el tema oscuro **Tomorrow**.
- Servir las páginas, los estilos, JavaScript y los iconos directamente desde PHP.

El tablón no requiere cuentas: el nombre es opcional y, si se deja vacío, se usa `defaultname`. `forcedanonymity` permite ignorar los nombres ingresados. Si se inicia sesión en el panel, las publicaciones realizadas durante esa sesión aparecen identificadas como «Administrador».

El modo seguro de publicaciones se puede activar en **Administración → Ajustes**. Cuando está activo, los hilos y respuestas de los usuarios no son visibles hasta que se aprueban desde **Pendientes**; el administrador puede aprobarlos o rechazarlos. Las publicaciones del administrador se muestran directamente. El modo está desactivado inicialmente para conservar el comportamiento existente.

## Requisitos

- PHP 7.4 o superior.
- Extensiones `pdo_sqlite` y `mbstring`.
- Apache con `mod_rewrite` y `AllowOverride` habilitado para que funcionen las rutas amigables y las reglas `.htaccess`.
- Permisos de lectura y escritura para PHP en el proyecto y sus carpetas de datos.
- Una sesión de PHP funcional para el acceso administrativo.

No se necesita Composer ni un proceso de compilación.
Para recibir imágenes de hasta 3 MB, revisa también `upload_max_filesize` y `post_max_size` en la configuración de PHP: ambos deben permitir el tamaño configurado en Tenma.

## Instalación

1. Copia el proyecto en la carpeta pública del servidor; por ejemplo, en XAMPP:

   ```text
   C:\xampp\htdocs\Tenma
   ```

2. Habilita `mod_rewrite` y permite que Apache lea los archivos `.htaccess` del proyecto.
3. Asegúrate de que PHP pueda escribir en el proyecto. Tenma crea la base SQLite, las carpetas de datos y los archivos `.htaccess` de protección que falten.
4. Edita `$config` al principio de `config.php`. Cambia el hash de la contraseña de administración antes de exponer el sitio y deja `allowdefaultadminpassword` en `false`.
5. Abre el sitio, por ejemplo, en `http://localhost/Tenma/`.

En una instalación nueva, el primer acceso prepara SQLite, crea las carpetas y reglas `.htaccess` necesarias y muestra la portada desde PHP. Las rutas públicas usan formatos como `/b/` para un tablón, `/hilo/123/` para un hilo, `/reglas/`, `/ayuda/` y `/noticias/` para las páginas, y `/overboard/` para la vista general. Las rutas `.html` y `/threads/` anteriores siguen siendo compatibles. Mantén `index.php` en la raíz del sitio.

## Configuración

Los valores configurables están en el arreglo `$config` al inicio de `config.php`.
Los avisos importantes se editan desde **Administración → Ajustes → Avisos importantes**. Cuando están activados y tienen texto, aparecen en las páginas de tablón, de hilo y en Overboard.
Para agregar banners, coloca imágenes JPG, JPEG, PNG, GIF o WEBP en `imgs/banners/`; cada página de tablón elige una al azar al cargar. En pantallas pequeñas el banner se ajusta al ancho disponible.
El tema **Tomorrow** ofrece la paleta oscura y aplica colores compatibles a los campos y controles de formularios. El selector de tema está en el menú lateral.
Los métodos de pago se configuran en `$config['donations']`: define el enlace HTTPS de `paypal` y la dirección `address` de cada wallet. La página `/donaciones/` muestra solo los métodos que tengan una dirección configurada.
Las noticias se crean, editan y eliminan desde **Administración → Blog / Noticias** y se publican directamente en `/noticias/`. El contenido admite texto plano y saltos de línea.
Los tablones se definen en `$config['boards']` con un `slug`, un nombre y una descripción. Cada tablón tiene páginas y límites propios; las respuestas siempre permanecen en el tablón de su hilo. El aviso +18 de NSFW informa sobre el contenido, pero no verifica la edad del visitante.


## Vista previa

Las capturas de pantalla de la aplicación se guardan en `preview/`.

| Captura | Descripción |
| --- | --- |
| ![Página de inicio](preview/01.png) | `Página de inicio de Tenma` |
| ![Página de inicio](preview/02.png) | `Página de las publicaciones de Tenma` |
| ![Página de inicio](preview/03.png) | `Página de las respuestas de Tenma` |
| ![Página de inicio](preview/04.png) | `Página de publicaciones bloqueadas de Tenma` |
| ![Página de inicio](preview/05.png) | `Página de reglas de Tenma` |
| ![Página de inicio](preview/06.png) | `Página de ayuda de Tenma` |
| ![Página de inicio](preview/07.png) | `Página de inicio de sesión de Tenma` |
| ![Página de inicio](preview/08.png) | `Página de la administración de Tenma` |
| ![Página de inicio](preview/09.png) | `Página de ajustes de Tenma` |

## Funciones no incluidas y licencia

El código está separado en módulos PHP bajo `app/`. Los estilos, scripts e iconos se sirven desde endpoints de PHP; no se generan páginas HTML ni archivos de recursos. No hay una suite de pruebas automatizada documentada en este repositorio.