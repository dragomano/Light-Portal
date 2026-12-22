---
description: Lista de requisitos para la instalación del portal, así como soluciones a posibles problemas
order: 1
---

# Instalación

Aquí no hay sutilezas. Light Portal se puede instalar como cualquier otra modificación para SMF, a través del administrador de paquetes.

## Requisitos

- [SMF 2.1.x](https://download.simplemachines.org)
- Navegador moderno con JavaScript activado
- Internet (el portal y muchos plugins cargan scripts y estilos desde CDN)
- PHP 8.2 o posterior
- Extensión PHP `intl` para localizar correctamente algunas cadenas de idioma
- Extensiones PHP `dom` y `simplexml` para exportar/importar páginas y bloques
- Extensión PHP `zip` para exportar/importar plugins
- MySQL 5.7+ / MariaDB 10.5+ / PostgreSQL 12+

:::info Nota

Basta con descargar el paquete con los archivos del portal del [catálogo oficial](https://custom.simplemachines.org/mods/index.php?mod=4244) y subirlo a través del administrador de paquetes en tu foro.

:::

## Testing

Puedes probar los [archivos de Docker](https://github.com/dragomano/Light-Portal/tree/master/_docker) o tu entorno LAMP/WAMP/MAMP preferido.

### Docker

Desde la raíz del repositorio, entra en `_docker` y copia `.env.example` a `.env` antes de la primera ejecución.

```sh
cd _docker
cp .env.example .env
```

En PowerShell, usa `Copy-Item .env.example .env`.

Edita `.env` sin dejar vacías `PHP_VERSION` ni `SMF_VERSION`. Valida la configuración e inicia los contenedores desde `_docker`.

```sh
docker compose --env-file .env config --quiet
docker compose --env-file .env up -d --build
```

Compose no carga `.env.example` automáticamente. Si falta una versión o está vacía, detiene la configuración y muestra un mensaje sobre `.env`. Sin esa comprobación, una `PHP_VERSION` vacía sobrescribiría el valor del Dockerfile y produciría el nombre de imagen inválido `php:-fpm`.

Si la descarga de SMF falla con HTTP 403, por ejemplo, por una comprobación de Cloudflare, descarga con el navegador el ZIP de instalación completo y los ZIP de idioma desde la [página oficial de descargas de SMF](https://download.simplemachines.org). Guárdalos en `_docker/dockerfiles/downloads` con estos nombres para `SMF_VERSION=2.1.8`.

- `smf_2-1-8_install.zip`
- `smf_2-1-8_language-<your_language>.zip` (opcional, por ejemplo, `smf_2-1-8_language-russian.zip` o `smf_2-1-8_language-spanish_es.zip`)

Para otra versión, ajusta los nombres a `.env` sustituyendo los puntos por guiones. Repite el comando de Compose. La compilación usa archivos locales cuando existen, descarga el instalador si falta, sigue las redirecciones e informa de errores HTTP. Comprueba cada ZIP antes de extraerlo. Usa el paquete de instalación completo. El archivo fuente de GitHub tiene otra estructura y requiere configuración adicional.

Los paquetes de idioma se toman solo de `_docker/dockerfiles/downloads`. Se instalan todos los archivos `smf_<version>_language-<language>.zip` que haya allí, así que no hace falta cambiar el Dockerfile para usar otro idioma. Si no hay ningún archivo de idioma, solo se usa el paquete de instalación y SMF conserva sus archivos integrados en inglés.

`_docker/dockerfiles/dump.sql` sirve de plantilla para inicializar la base de datos. La imagen se construye con `_docker/dockerfiles/mariadb/Dockerfile`. Durante la compilación, `_docker/dockerfiles/mariadb/render-smf-dump.sh` toma `SMF_VERSION` de `.env` y actualiza `smfVersion`, los archivos de información del administrador y el registro de instalación. El volcado no se edita y el arranque no necesita escribir en `/docker-entrypoint-initdb.d`. MariaDB solo lo importa al crear el volumen. Tras cambiar `SMF_VERSION`, vuelve a crear el volumen con `docker compose --env-file .env down -v` y luego `up -d --build`. Esto borra los datos de la base.

#### HTTPS sin avisos del navegador

La imagen de nginx incluye un certificado autofirmado. Ejecuta el script de configuración una vez. Usa [mkcert](https://github.com/FiloSottile/mkcert) para añadir una autoridad local al almacén de confianza del sistema y guarda el certificado en `_docker/dockerfiles/nginx/certs`, que Git ignora.

```sh
sh _docker/setup-https.sh
```

En Windows, ejecuta `.\_docker\setup-https.ps1`. Instala primero mkcert si el script indica que falta. Vuelve a construir nginx para incorporar el certificado.

```sh
cd _docker
docker compose --env-file .env up -d --build
```

El certificado es válido para `localhost`, `127.0.0.1` y `::1`. `https://localhost` se abre sin avisos. Cuando caduque, repite el script y la compilación. Firefox usa un almacén separado. Si aún avisa en Windows o macOS, configura `security.enterprise_roots.enabled` como `true` en `about:config`.
