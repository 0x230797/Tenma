# Tenma

Tenma es un tablón anónimo de discusión inspirado en los *imageboards*. Usa PHP y SQLite, no requiere Composer ni un proceso de compilación.

## Documentación

La guía completa de instalación, configuración, uso y moderación está en [`docs/index.html`](docs/index.html). Se puede abrir directamente en el navegador y no necesita servidor ni recursos externos.

## Inicio rápido

1. Instala una versión de PHP mantenida y corregida: como mínimo PHP 8.3.38, 8.4.29, 8.5.14 o 8.6.1, según la rama. Activa `pdo_sqlite` y `mbstring`, y usa Apache con `mod_rewrite` y `AllowOverride`.
2. Copia el proyecto en la carpeta pública del servidor, por ejemplo `C:\xampp\htdocs\Tenma`.
3. Edita `config.php`: cambia la contraseña administrativa de ejemplo y pon `allowdefaultadminpassword` en `false` antes de publicar el sitio.
4. Concede a PHP permisos de escritura en el proyecto y abre `http://localhost/Tenma/`.