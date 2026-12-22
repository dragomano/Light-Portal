---
description: Breve descripción de la interfaz de creación de plugins
order: 2
---

# Añadir complemento

Los complementos amplían las funciones de Light Portal. Sigue estas instrucciones para crear el tuyo.

## Enumeración PluginType

Usa valores de `PluginType` en `PluginAttribute`. Pasa un valor o un array a `type`. Si falta un tipo declarado o heredado, se usa `PluginType::OTHER`.

```php
use LightPortal\Enums\PluginType;
use LightPortal\Plugins\Plugin;
use LightPortal\Plugins\PluginAttribute;

#[PluginAttribute(type: PluginType::PARSER)]
class MyFormat extends Plugin
{
    // Implementa aquí los hooks contentTypes y parseContent.
}
```

Valores disponibles de PluginType

- `PluginType::ARTICLE` — Procesar el contenido de artículos
- `PluginType::BLOCK` — Bloques
- `PluginType::BLOCK_OPTIONS` — Opciones de bloque
- `PluginType::COMMENT` — Sistemas de comentarios
- `PluginType::EDITOR` — Editores
- `PluginType::FRONTPAGE` — Cambios en la página principal
- `PluginType::GAMES` — Juegos
- `PluginType::ICONS` — Bibliotecas de iconos
- `PluginType::IMPEX` — Importación y exportación
- `PluginType::OTHER` — Tipo predeterminado, se puede omitir
- `PluginType::PAGE_OPTIONS` — Opciones de página
- `PluginType::PARSER` — Analizadores de contenido
- `PluginType::SEO` — Optimización para buscadores
- `PluginType::SSI` — Bloques con funciones SSI

Los complementos que extienden `Block`, `Editor`, `GameBlock` o `SSIBlock` heredan el tipo automáticamente. No hace falta declarar el tipo de forma explícita.

## Compilar los bloques de juegos

Light Portal instala los paquetes publicados `@dragomano/memory-game` y `@dragomano/chess-board` en las versiones de `pnpm-lock.yaml`. Las interfaces se mantienen en los repositorios de [Memory](https://github.com/dragomano/memory-game) y [ChessBoard](https://github.com/dragomano/chess-board).

Ejecuta los comandos desde la raíz del repositorio de Light Portal para instalar las dependencias y compilar los archivos del foro.

```sh
pnpm install --frozen-lockfile
pnpm run build:apps
```

La compilación combina adaptadores y juegos en `src/Sources/LightPortal/Plugins/Memory` y `src/Sources/LightPortal/Plugins/ChessBoard`. ChessBoard incluye hoja de estilos, sprites SVG, worker de Stockfish y archivo WASM.

Para una actualización manual, copia los archivos generados y los cambios de PHP a las rutas correspondientes en `Sources/LightPortal` del foro. Los complementos registran los archivos incluidos con [`addBundled()`](./all-hooks.md#prepareassets), que actualiza las copias del tema predeterminado al cargar los complementos activos.

Edita los textos del juego en los JSON de `locales/` de cada repositorio. Edita nombres, descripciones y etiquetas de ajustes de bloque en `langs/` de los complementos PHP. El portal pasa el idioma actual y los ajustes al montar la interfaz.

:::info Nota

Instala y activa **PluginMaker**. Abre **Portal → Complementos → Añadir complemento** para generar una estructura inicial.

![Crear un complemento con PluginMaker](create_plugin.png)

Los errores de validación, como un nombre vacío o repetido, aparecen encima del formulario sin recargar la página.

:::

## Elegir el tipo de plugin

Actualmente, los siguientes tipos de plugins están disponibles:

| Tipo                            |                                                                                                                                    Descripción |
| ------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------: |
| `block`                         |                                                                    Plugins que añaden un nuevo tipo de bloques para el portal. |
| `ssi`                           |                              Plugins (normalmente bloques) que utilizan funciones SSI para recuperar datos. |
| `editor`                        |                                                   Plugins que añaden un editor de terceros para diferentes tipos de contenido. |
| `comment`                       |                                          Plugins que añaden un widget de comentarios de terceros en lugar de los incorporados. |
| `parser`                        |                                                  Plugins que implementan el analizador para el contenido de páginas y bloques. |
| `article`                       |                                        Plugins para procesar el contenido de las tarjetas de artículos en la página principal. |
| `frontpage`                     |                                                                           Plugins para cambiar la página principal del portal. |
| `impex`                         |                                                                  Plugins para importar y exportar varios elementos del portal. |
| `block_options`, `page_options` | Plugins que añaden parámetros adicionales para la entidad correspondiente (bloque o página). |
| `icons`                         |                    Plugins que añaden nuevas librerías de iconos para reemplazar elementos de interfaz o para usar en las cabeceras de bloques |
| `seo`                           |                                                      Plugins que de alguna manera afectan a la visibilidad del foro en la red. |
| `other`                         |                                                    Plugins que no están relacionados con ninguna de las categorías anteriores. |
| `games` | Complementos que suelen añadir un bloque de juego. |

## Creando un directorio de plugins

Crea una carpeta separada para tus archivos de plugin, dentro de `/Sources/LightPortal/Plugins`. Por ejemplo, si tu plugin se llama `HelloWorld`, la estructura de la carpeta debería verse así:

```
...(Plugins)
└── HelloWorld/
    ├── langs/
    │   ├── english.php
    │   └── index.php
    ├── index.php
    └── HelloWorld.php
```

El archivo `index.php` puede ser copiado de carpetas de otros plugins. El archivo `HelloWorld.php` contiene la lógica del plugin:

```php:line-numbers {16}
<?php declare(strict_types=1);

namespace LightPortal\Plugins\HelloWorld;

use LightPortal\Plugins\Plugin;
use LightPortal\Plugins\PluginAttribute;

if (! defined('LP_NAME'))
    die('No direct access...');

#[PluginAttribute(icon: 'fas fa-globe')]
class HelloWorld extends Plugin
{
    public function init(): void
    {
        echo 'Hello world!';
    }

    // Otros hooks y métodos personalizados
}

```

## Ajustes y traducciones del complemento

Lee los ajustes guardados en `$this->context`. Registra los campos en [addSettings](./all-hooks.md#addsettings) y guarda valores predeterminados para los ajustes que falten con `$this->addDefaultValues()`.

Cada archivo de `langs/` devuelve un array de traducciones. El portal carga `langs/english.php` como base y superpone el idioma del usuario. Lee el catálogo resultante en `$this->txt`.

Para dar formato a etiquetas o notas, sobrescribe `getDisplayTexts()`. Parte de `parent::getDisplayTexts()` y devuelve el array actualizado. Un controlador independiente puede leer ajustes con `app(ConfigHandler::class)->get($pluginName)` y traducciones con `app(LangHandler::class)->get($pluginName)`. Ambos servicios están en `LightPortal\Plugins` y `$pluginName` es el nombre en snake_case.

Pasa los ajustes o traducciones a las plantillas como parámetros de la vista. El ejemplo de Blade usa `$pluginTxt` para las traducciones.

Registra analizadores de contenido mediante [contentTypes](./all-hooks.md#contenttypes) y proveedores de comentarios mediante [commentProviders](./all-hooks.md#commentproviders).

## SSI

Si el plugin necesita recuperar cualquier dato usando funciones SSI, utilice el método integrado `getFromSsi(string $function, ...$params)`. Como parámetro `$function` debes pasar el nombre de una de las funciones contenidas en el archivo **SSI.php**, sin prefijo `ssi_`. Por ejemplo:

```php:line-numbers {17}
<?php declare(strict_types=1);

namespace LightPortal\Plugins\TopTopics;

use LightPortal\Plugins\Event;
use LightPortal\Plugins\PluginAttribute;
use LightPortal\Plugins\SsiBlock;

if (! defined('LP_NAME'))
    die('No direct access...');

#[PluginAttribute(icon: 'fas fa-star')]
class TopTopics extends SsiBlock
{
    public function prepareContent(Event $e): void
    {
        $data = $this->getFromSSI('topTopics', 'views', 10, 'array');

        if ($data) {
            var_dump($data);
        } else {
            echo '<p>No top topics found.</p>';
        }
    }
}
```

## Plantillas Blade {#blade-templates}

El complemento puede usar una plantilla con sintaxis Blade. El siguiente ejemplo muestra cómo hacerlo.

```php:line-numbers {16,20}
<?php declare(strict_types=1);

namespace LightPortal\Plugins\Calculator;

use LightPortal\Plugins\Event;
use LightPortal\Plugins\PluginAttribute;
use LightPortal\Plugins\Block;
use LightPortal\Utils\Traits\HasView;

if (! defined('LP_NAME'))
    die('No direct access...');

#[PluginAttribute(icon: 'fas fa-calculator')]
class Calculator extends Block
{
    use HasView;

    public function prepareContent(Event $e): void
    {
        echo $this->view(params: ['id' => $e->args->id, 'pluginTxt' => $this->txt]);
    }
}
```

**Instrucciones**

1. Si aún no existe, crea la carpeta `views` dentro del directorio del complemento.
2. Define la traducción `title` en `langs/english.php`.
3. Crea `views/default.blade.php` con el siguiente contenido.

```blade
<div class="some-class-{{ $id }}">
    {{ $pluginTxt['title'] }}
</div>

<style>
/* Tu código CSS */
</style>

<script>
// Tu código JavaScript
</script>
```

## Composer

Su plugin puede utilizar librerías de terceros instaladas a través de Composer. Asegúrese de que el archivo `composer.json` que contiene las dependencias necesarias, se encuentra en el directorio de plugins. Antes de publicar tu plugin, abre el directorio de plugins en la línea de comandos y ejecuta el comando: `composer install --no-dev -o`. Después de eso, todo el contenido del directorio de plugins puede ser empaquetado como una modificación separada para SMF (por ejemplo el paquete **PluginMaker**).

Por ejemplo:

::: code-group

```php:line-numbers {15} [CarbonDate.php]
<?php declare(strict_types=1);

namespace LightPortal\Plugins\CarbonDate;

use Carbon\Carbon;
use LightPortal\Plugins\Plugin;

if (! defined('LP_NAME'))
    die('No direct access...');

class CarbonDate extends Plugin
{
    public function init(): void
    {
        require_once __DIR__ . '/vendor/autoload.php';

        $date = Carbon::now()->format('l, F j, Y \a\t g:i A');

        echo 'Current date and time: ' . $date;
    }
}
```

```json [composer.json]
{
    "require": {
      "nesbot/carbon": "^3.0"
    },
    "config": {
      "optimize-autoloader": true,
      "platform": {
        "php": "8.2"
      }
    }
}
```
:::
