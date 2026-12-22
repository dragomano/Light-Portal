---
description: Lista de todos los ganchos de portal disponibles
order: 4
---

# Hooks del portal

Implementa un método con el nombre del hook. Declara un parámetro `LightPortal\Plugins\Event` para usar `$e->args`. El portal usa los cambios en el evento, el HTML emitido o efectos como registrar recursos. Los métodos devuelven `void`.

Los ejemplos proceden de complementos incluidos y `...` indica líneas omitidas.

## Hooks básicos

### init

Inicializa el complemento tras cargar el contexto del tema. Registra hooks de SMF con `applyHook()` y prepara los recursos o datos de la petición.

```php
use Bugo\Compat\User;
use LightPortal\Enums\ForumHook;

// Dentro de la clase del complemento BlogMode.
public function init(): void
{
    if (empty(User::$me->allowedTo('light_portal_view')))
        return;

    $this->applyHook(ForumHook::actions);
    $this->applyHook(ForumHook::menuButtons);
    $this->applyHook(ForumHook::currentAction);
    $this->applyHook(ForumHook::loadIllegalGuestPermissions);

    // ...
}

public function actions(array &$actions): void
{
    if ($this->blogAction === '')
        return;

    $actions[$this->blogAction] = [false, [new BlogIndex(), 'show']];
}
```

### contentTypes

Asocia el nombre en snake_case con su etiqueta en `$e->args->types`. El menú de creación de páginas usa esta lista y el editor de bloques activa de forma predeterminada el campo de contenido para los tipos de la lista. El selector de bloques muestra complementos activos con traducción `title`. Un bloque también puede activar `content` con [prepareBlockParams](#prepareblockparams).

Por ejemplo, el complemento Markdown registra el tipo `markdown` con la etiqueta `Markdown`.

```php
// Dentro de la clase del complemento Markdown.
public function contentTypes(Event $e): void
{
    $e->args->types[$this->name] = 'Markdown';
}
```

### parseContent

Procesa el contenido de una página o un bloque según su tipo. Lee el tipo en `$e->args->type` y escribe el resultado en `$e->args->content`. `Content::parse()` devuelve la cadena resultante, en texto plano o marcado. Los manejadores pueden renderizar un formato propio, transformar el texto o delegar en un analizador integrado. Markdown renderiza su propio formato. AdsBlock reutiliza el decodificador HTML integrado.

`Content::parse()` procesa BBCode, HTML y PHP directamente. Para otros tipos, el despachador llama a los manejadores cuyo nombre de complemento en snake_case coincide con el tipo, además de los escuchas `BLOCK_OPTIONS` de este hook. Un complemento de bloque puede procesar su propio tipo con independencia de los formatos de página registrados mediante [contentTypes](#contenttypes).

El portal también procesa contenido para las vistas previas de páginas y bloques, las tarjetas de artículos, los fragmentos de búsqueda y la extracción de imágenes. Por eso, el hook puede ejecutarse varias veces para el mismo contenido durante una petición.

```php
use LightPortal\Utils\Content;

// Dentro de la clase del complemento AdsBlock.
public function parseContent(Event $e): void
{
    $e->args->content = Content::parse($e->args->content, 'html');
}
```

### prepareContent

Emite el contenido de un bloque con campo vacío. `Content::prepare()` captura la salida tanto en la vista pública como en la previa. El evento aporta `id`, `type`, `cacheTime` (cero en vista previa) y `Params` en `$e->args->parameters`. Lee con `$e->args->parameters->get('key', $default)` o como array. UserInfo usa [`HasView`](./create-new.md#blade-templates).

```php
use Bugo\Compat\User;

// Dentro de la clase del complemento UserInfo.
public function prepareContent(Event $e): void
{
    if (User::$me->is_guest) {
        echo $this->view('guest');

        return;
    }

    $userData = $this->userCache($this->name . '_addon')
        ->setLifeTime($e->args->cacheTime)
        ->setFallback($this->getData(...));

    echo $this->view(params: [
        'user'        => $userData,
        'pluginTxt'   => $this->txt,
        'zodiac'      => $this->getZodiac($userData['birth_date']),
        'show_zodiac' => $e->args->parameters['show_zodiac'] ?? 1,
    ]);
}
```

### prepareEditor

Configura el editor mientras el portal prepara el formulario del bloque o de la página. Los datos del formulario están en `$e->args->object`. `Editor` declara formatos con `getSupportedContentTypes()` y puede comprobar `object['type']` u `object['options']['content']`. Gana el editor compatible con menos formatos, y en empate el primero registrado. Si ninguno con `servesContent()` coincide, se llaman los escuchas sin ese método. El ejemplo muestra cómo EasyMarkdownEditor carga sus recursos antes de inicializar el editor.

```php
use Bugo\Compat\Lang;
use LightPortal\Assets\ExternalCss;
use LightPortal\Assets\ExternalJs;

// Dentro de la clase del complemento EasyMarkdownEditor.
public function prepareEditor(Event $e): void
{
    if (! $this->isContentSupported($e->args->object))
        return;

    Lang::load('Editor');

    $this->loadExternalResources(
        new ExternalCss('https://cdn.jsdelivr.net/npm/easymde@2/dist/easymde.min.css'),
        new ExternalJs('https://cdn.jsdelivr.net/npm/easymde@2/dist/easymde.min.js'),
    );

    // ...
}
```

### preloadStyles

Light Portal ejecuta este hook desde `PreCssOutput` antes de que SMF emita los enlaces a sus hojas de estilo. Añade sus URL al array compartido `$e->args->styles` para precargarlas. Tras ejecutar los manejadores, el portal emite un `<link rel="preload" as="style">` por URL y activa el enlace como hoja de estilo cuando termina la carga. El ejemplo está basado en LineAwesomeIcons.

```php
// Dentro de la clase del complemento LineAwesomeIcons.
public function preloadStyles(Event $e): void
{
    $e->args->styles[] = 'https://cdn.jsdelivr.net/npm/line-awesome@1/dist/line-awesome/css/line-awesome.min.css';
}
```

Los manejadores también pueden emitir marcado como `<link>`, `<style>` o `<script>` directamente en la cabecera de la página.

### addLayerAbove

Emite marcado al renderizar la parte superior de `lp_custom` para complementos activos, desde `addLayerAbove(): void` o un motor de renderizado. AdsBlock elige el espacio según la página, la sección o el tema.

### addLayerBelow

Emite marcado al renderizar la parte inferior de `lp_custom`. Un complemento activo con [`HasView`](./create-new.md#blade-templates) puede emitir su vista por defecto.

```php
// Dentro de la clase del complemento Dragula.
public function addLayerBelow(): void
{
    if (! $this->canDrag())
        return;

    echo $this->view();
}
```

## Trabajar con bloques

### prepareBlockParams

Pon los valores predeterminados en `$e->args->params` como ArticleList. El tipo está en `$e->args->type`. Se llama al bloque correspondiente y a `BLOCK_OPTIONS`. Opciones comunes como las de HidingBlocks van en `$e->args->baseParams`. `params` tiene prioridad.

```php
// Dentro de la clase del complemento ArticleList.
public function prepareBlockParams(Event $e): void
{
    $e->args->params = [
        'body_class'     => 'descbox',
        'display_type'   => 0,
        'include_topics' => '',
        'include_pages'  => '',
        'seek_images'    => false,
    ];
}
```

### validateBlockParams

En un complemento de bloque, asigna los filtros PHP para las opciones enviadas a `$e->args->params`. Usa las claves correspondientes de [prepareBlockParams](#prepareblockparams). Un complemento `BLOCK_OPTIONS` puede registrar filtros para opciones compartidas en `$e->args->baseParams`, donde están los filtros integrados. El validador combina ambos arrays dando prioridad a `params` y aplica los filtros al guardar y al previsualizar.

```php
// Dentro de la clase del complemento ArticleList.
public function validateBlockParams(Event $e): void
{
    $e->args->params = [
        'body_class'     => FILTER_DEFAULT,
        'display_type'   => FILTER_VALIDATE_INT,
        'include_topics' => FILTER_DEFAULT,
        'include_pages'  => FILTER_DEFAULT,
        'seek_images'    => FILTER_VALIDATE_BOOLEAN,
    ];
}
```

### findBlockErrors

Valida `$e->args->data` ya filtrados, incluido `data['options']`, al guardar y previsualizar. Comprueba el tipo o los campos, pues se ejecuta para todos los bloques. Añade claves a `$e->args->errors` y mensajes a `$e->args->errorMessages`. Se usa `lp_post_error_<key>` si no hay mensaje propio.

```php
// Dentro de la clase del complemento AdsBlock.
public function findBlockErrors(Event $e): void
{
    if ($e->args->data['placement'] !== 'ads')
        return;

    $e->args->errorMessages['no_ads_placement'] = $this->txt['no_ads_placement'];

    if (empty($e->args->data['options']['ads_placement'])) {
        $e->args->errors[] = 'no_ads_placement';
    }
}
```

### prepareBlockFields

Añade controles con las clases de campos. Tipo y valores se leen de `$e->args->type` y `$e->args->options`.

```php
use LightPortal\Enums\Tab;
use LightPortal\UI\Fields\CheckboxField;
use LightPortal\UI\Fields\RadioField;
use LightPortal\Utils\Str;

// Dentro de la clase del complemento ArticleList.
public function prepareBlockFields(Event $e): void
{
    $options = $e->args->options;

    // ...

    RadioField::make('display_type', $this->txt['display_type'])
        ->setTab(Tab::CONTENT)
        ->setOptions($this->txt['display_type_set'])
        ->setValue(Str::typed('int', $options['display_type']));

    // ...

    CheckboxField::make('seek_images', $this->txt['seek_images'])
        ->setValue($options['seek_images']);
}
```

### onBlockSaving

El hook se ejecuta tras insertar o actualizar la fila del bloque y antes de guardar sus traducciones y opciones. `$e->args->item` contiene el ID del bloque. Los cambios en `$e->args->data` pueden afectar a las escrituras pendientes. El repositorio ya ha guardado la fila base del bloque en ese momento.

### onBlockRemoving

Limpia datos antes de eliminar bloques. Los ID están en `$e->args->items`. SimpleChat borra así sus mensajes.

```php
// Dentro de la clase del complemento SimpleChat.
public function onBlockRemoving(Event $e): void
{
    $delete = $this->sql->delete('lp_simple_chat_messages')
        ->where(['block_id' => $e->args->items]);

    $this->sql->execute($delete);
}
```

## Trabajar con páginas

### preparePageParams

Añade las opciones predeterminadas a `$e->args->params` mientras se prepara el formulario de la página. Usa tus propias claves en el array compartido para que otros complementos de página también puedan registrar sus valores. Usa `$e->args->type` si los valores predeterminados dependen del tipo de contenido de la página.

```php
// Dentro de la clase del complemento ExtendedMetaTags.
public function preparePageParams(Event $e): void
{
    $e->args->params['meta_robots'] = '';
    $e->args->params['meta_rating'] = '';
}
```

### validatePageParams

Registra filtros PHP para tus propias claves en el array compartido `$e->args->params`. Si los filtros dependen del tipo de contenido actual, léelo de `$e->args->type`. El validador aplica los filtros a las opciones enviadas al guardar y previsualizar.

```php
// Dentro de la clase del complemento ExtendedMetaTags.
public function validatePageParams(Event $e): void
{
    $e->args->params['meta_robots'] = FILTER_DEFAULT;
    $e->args->params['meta_rating'] = FILTER_DEFAULT;
}
```

### findPageErrors

Valida `$e->args->data` filtrados al guardar o previsualizar, y datos relacionados como las subidas de ImageUpload. Usa `$e->args->errors` y `$e->args->errorMessages` como en [findBlockErrors](#findblockerrors).

### preparePageFields

Añade controles con clases de campos y asígnalos a un `Tab`. Lee tipo y valores en `$e->args->type` y `$e->args->options`. Puedes crear HTML con el contexto de página. ExtendedMetaTags añade `meta_robots` y `meta_rating` a SEO.

```php
use LightPortal\Enums\Tab;
use LightPortal\UI\Fields\VirtualSelectField;

// Dentro de la clase del complemento ExtendedMetaTags.
public function preparePageFields(Event $e): void
{
    VirtualSelectField::make('meta_robots', $this->txt['meta_robots'])
        ->setTab(Tab::SEO)
        ->setOptions(array_combine($this->meta_robots, $this->txt['meta_robots_set']))
        ->setValue($e->args->options['meta_robots']);

    VirtualSelectField::make('meta_rating', $this->txt['meta_rating'])
        ->setTab(Tab::SEO)
        ->setOptions(array_combine($this->meta_rating, $this->txt['meta_rating_set']))
        ->setValue($e->args->options['meta_rating']);
}
```

### onPageSaving

El hook se ejecuta tras insertar o actualizar la fila de la página y antes de guardar sus traducciones, opciones y etiquetas. `$e->args->item` contiene el ID de la página, incluso en el primer guardado. Puedes modificar `$e->args->data`. ImageUpload utiliza el nuevo ID para guardar los adjuntos y actualiza las opciones de la página. IndexNow usa el hook para avisar a los buscadores de las páginas que cumplen los requisitos.

### onCustomPageImport

Ajusta las páginas antes de importarlas en una migración desde la base de datos. Modifica `$e->args->items` o proporciona opciones y comentarios relacionados mediante `$e->args->params` y `$e->args->comments`. El hook se ejecuta al importar páginas desde una base de datos, así que comprueba la subacción de importación activa antes de procesar datos específicos de una migración. TinyPortalMigration comprueba `import_from_tp` y restaura las opciones y los comentarios de las páginas.

```php
// Dentro de la clase del complemento TinyPortalMigration.
public function onCustomPageImport(Event $e): void
{
    if ($this->request()->get('sa') !== self::AREA)
        return;

    $items = &$e->args->items;
    $params = &$e->args->params;

    foreach ($items as $pageId => $item) {
        if (in_array('author', $item['options']) || in_array('date', $item['options']))
            $params[] = [
                'item_id' => $pageId,
                'type'    => 'page',
                'name'    => 'show_author_and_date',
                'value'   => 1,
            ];

        if (in_array('commentallow', $item['options'])) {
            $params[] = [
                'item_id' => $pageId,
                'type'    => 'page',
                'name'    => 'allow_comments',
                'value'   => 1,
            ];
        }

        unset($items[$pageId]['options']);
    }

    $e->args->comments = $this->getComments(array_keys($items));
}
```

### onPageRemoving

Limpia datos antes del borrado permanente. `$e->args->items` contiene los ID que el usuario puede borrar. ImageUpload usa esos ID para quitar adjuntos.

```php
use Bugo\Compat\Attachment;
use Laminas\Db\Sql\Predicate\Expression;

// Dentro de la clase del complemento ImageUpload.
public function onPageRemoving(Event $e): void
{
    $select = $this->sql->select()
        ->from(['a' => 'attachments'])
        ->columns(['id_attach'])
        ->join(
            ['lp' => 'lp_params'],
            new Expression(
                'FIND_IN_SET(a.id_attach, lp.value) > 0 AND lp.type = ? AND lp.name = ?',
                ['page', 'uploads']
            ),
            []
        )
        ->where(['lp.item_id' => $e->args->items]);

    $result = $this->sql->execute($select);

    $attachments = [];
    foreach ($result as $row) {
        $attachments[] = $row['id_attach'];
    }

    if (empty($attachments))
        return;

    Attachment::remove(['id_attach' => $attachments]);
}
```

### preparePageData

Prepara los datos para mostrar la página al público o editarla desde la administración. Cuando se ejecuta el hook, `PageRepository::prepareData()` ya ha rellenado `can_view` y `can_edit`. Para las solicitudes públicas, la acción de página comprueba el acceso después del hook. Ajusta `$e->args->data` o usa esos datos para gestionar solicitudes específicas de la página. FavoritePages lee el ID para añadir o quitar la página de los favoritos. `$e->args->isAuthor` indica si el usuario actual escribió la página.

```php
// Dentro de la clase del complemento FavoritePages.
public function preparePageData(Event $e): void
{
    if (! $this->request()->has('lp_favorite'))
        return;

    $pageId = (int) $e->args->data['id'];

    if ($pageId < 1)
        return;

    $this->toggleFavoritePage($pageId);
}
```

### beforePageContent

Emite HTML en el artículo antes del cuerpo. No recibe argumentos de página. Consulta `Utils::$context['lp_page']`.

### afterPageContent

Emite HTML en el artículo justo después del cuerpo. No recibe argumentos de página. FavoritePages y Reactions usan `Utils::$context['lp_page']` para elegir controles.

### commentProviders

Registra el proveedor en `$e->args->providers` para **Mostrar comentarios de la página**. La clave es el identificador guardado, que puede diferir del nombre del complemento, y el valor es la etiqueta. TelegramComments usa `telegram` también en [comments](#comments).

```php
// Dentro de la clase del complemento TelegramComments.
public function commentProviders(Event $e): void
{
    $e->args->providers['telegram'] = 'Telegram';
}
```

### comments

El portal ejecuta este hook en las páginas que permiten comentarios cuando hay un sistema de comentarios activo. Compara el valor elegido con la clave registrada en [commentProviders](#commentproviders) y guarda el HTML del proveedor seleccionado en `$e->args->html`. La página pasa ese HTML a la plantilla parcial de comentarios para mostrarlo. Si el valor sigue siendo `null`, la página continúa con su API de comentarios integrada. TelegramComments también comprueba que se haya configurado el ID del sitio antes de proporcionar el marcado del widget.

```php
use LightPortal\Utils\Setting;

// Dentro de la clase del complemento TelegramComments.
public function comments(Event $e): void
{
    if (Setting::getCommentBlock() !== 'telegram')
        return;

    if (empty($this->context['site_id']))
        return;

    $e->args->html = /** @lang text */ '
        <div class="telegram_comments windowbg"></div>
        <script src="https://comments.app/js/widget.js?3"
            data-comments-app-website="' . $this->context['site_id'] . '"
            data-limit="' . $this->context['comments_per_page'] . '"
            data-color="' . str_replace('#', '', $this->context['widget_color']) . '"
            ' . ($this->context['use_different_colors_for_names'] === '1' ? 'data-colorful="1"' : '') . '
            ' . ($this->context['feedback'] === '1' ? 'data-dislikes="1"' : '') . '
            ' . ($this->context['icons'] === '1' ? 'data-outlined="1"' : '') . '
            data-dark="' . ($this->isDarkTheme($this->context['dark_themes']) ? '1' : '0') . '"
            async
        >
        </script>';
}
```

### commentButtons

Añade los botones renderizados a `$e->args->buttons` cuando la API de comentarios integrada prepara un comentario para su respuesta. Los datos del comentario están en el array de solo lectura `$e->args->comment`. El cliente recibe el HTML en el campo `extra_buttons` del comentario.

```php
use Bugo\Compat\User;
use Bugo\Compat\Utils;

// Dentro de la clase del complemento Reactions.
public function commentButtons(Event $e): void
{
    if (empty(Utils::$context['lp_page']['options'][self::PARAM]))
        return;

    $comment = $e->args->comment;

    $comment['can_react'] = $comment['poster']['id'] !== User::$me->id;
    $reactions = json_decode($comment['params'][$this->name] ?? '', true) ?? [];

    $e->args->buttons[] = $this->view('comments_reactions', [
        'comment'   => $comment,
        'buttons'   => $this->getButtons(),
        'reactions' => array_count_values($reactions),
    ]);
}
```

## Trabajar con plugins

### addSettings

Declara campos en `$e->args->settings[$this->name]`. La pantalla carga todos los complementos instalados, incluidos los desactivados. Puedes preparar la interfaz o el almacenamiento.

Por ejemplo, TelegramComments usa `SettingsFactory` para definir campos de texto, enteros, color, casillas y listas de selección simple o múltiple.

```php
use LightPortal\Plugins\SettingsFactory;
use LightPortal\Utils\Str;

// Dentro de la clase del complemento TelegramComments.
public function addSettings(Event $e): void
{
    $this->addDefaultValues(['comments_per_page' => 10]);

    $link = Str::html('a')
        ->class('bbc_link')
        ->target('_blank')
        ->rel('noopener')
        ->href($this->url)
        ->addText($this->txt['site_id_subtext'])
        ->toHtml();

    $e->args->settings[$this->name] = SettingsFactory::make()
        ->text('site_id', [
            'subtext'  => $link,
            'required' => true,
        ])
        ->int('comments_per_page')
        ->color('widget_color')
        ->check('use_different_colors_for_names')
        ->select('feedback', $this->txt['feedback_set'])
        ->select('icons', $this->txt['icons_set'])
        ->multiselect('dark_themes', $this->getForumThemes())
        ->toArray();
}
```

### saveSettings

Ajusta la configuración filtrada del complemento que se está guardando. `$e->args->settings` es un array plano de claves y valores enviados que el portal guarda después del hook. La pantalla ejecuta el hook para los complementos instalados. Comprueba `plugin_name` en la petición o una opción exclusiva de tu complemento antes de cambiar valores o ejecutar otras acciones. DiceBear vacía su caché y MainMenu construye opciones adicionales a partir de la petición.

```php
// Dentro de la clase del complemento DiceBear.
public function saveSettings(Event $e): void
{
    if (isset($e->args->settings['replace_missing_avatars'])) {
        $this->cache()->flush();
    }
}
```

### prepareAssets

Registra los archivos que el cargador de complementos debe publicar en el tema predeterminado. Cada escucha recibe su `AssetBuilder` en `$e->args->builder`. `add()` y `addMultiple()` registran descargas y `addBundled()` publica archivos incluidos. La copia se refresca si cambia la fecha o el tamaño en `scripts/light_portal/<plugin_name>`, `css/light_portal/<plugin_name>` o `images/light_portal/<plugin_name>` del tema predeterminado. Usa snake_case.

ChessBoard registra scripts, una hoja de estilo e imágenes. Carga los recursos donde se usen, como Chart con `Theme::loadJavaScriptFile()` en `prepareContent()`. `style.css` y `script.js` raíz se empaquetan por separado para complementos activos.

```php
// Dentro de la clase del complemento ChessBoard.
public function prepareAssets(Event $e): void
{
    $e->args->builder->scripts()->addBundled(
        'chessboard.js',
        'stockfish/' . self::ENGINE . '.js',
        'stockfish/' . self::ENGINE . '.wasm',
    );

    $e->args->builder->css()->addBundled('chessboard.css');

    $e->args->builder->images()->addBundled(
        'images/standard.svg',
        'images/staunty.svg',
        'images/markers.svg',
    );
}
```

## Trabajar con artículos

### frontModes

Registra el servicio de artículos en `$e->args->modes` y el contenedor antes de que `FrontPage` lo resuelva. Usa `$e->args->currentMode` para elegirlo en la petición. La lista de ajustes se construye aparte con modos integrados. El ejemplo sigue SiteList. BlogMode selecciona su modo solo para su acción.

```php
use function LightPortal\app;

// Dentro de la clase del complemento SiteList.
public function frontModes(Event $e): void
{
    $e->args->modes[$this->mode] = SiteArticle::class;

    app()->add(SiteArticle::class);

    $e->args->currentMode = $this->mode;
}
```

### frontLayouts

Prepara la página principal justo antes de que `FrontPage` renderice el diseño elegido. Los manejadores pueden reemplazar `$e->args->renderer`, cambiar `$e->args->layout` o actualizar `$e->args->params`. También pueden actualizar el estado de la página sin usar el evento. MainMenu cambia el texto de la ruta de navegación antes del renderizado, mientras que LatteLayouts y TwigLayouts eligen un motor de renderizado.

```php
// Dentro de la clase del complemento LatteLayouts.
public function frontLayouts(Event $e): void
{
    if (! str_contains($e->args->layout, $this->extension))
        return;

    $e->args->renderer = new LatteRenderer();
}
```

### layoutExtensions

Registra extensiones de `portal_layouts` y enlaza un motor mediante [frontLayouts](#frontlayouts). LatteLayouts usa `$this->extension` con `'.latte'` en ambos hooks.

```php
// Dentro de la clase del complemento LatteLayouts.
public function layoutExtensions(Event $e): void
{
    $e->args->extensions[] = $this->extension;
}
```

### frontAssets

Prepara los recursos de la portada y los detalles de las tarjetas después de que `FrontPage::prepareArticles()` rellene `Utils::$context['lp_frontpage_articles']`. El hook no recibe argumentos de artículos. Usa el contexto para actualizar las tarjetas preparadas o cargar recursos de la página. Por ejemplo, Dragula carga Datastar para permitir arrastrar las tarjetas.

```php
use LightPortal\Assets\ExternalJs;

// Dentro de la clase del complemento Dragula.
public function frontAssets(): void
{
    if (! $this->canDrag())
        return;

    $this->loadExternalResources(
        new ExternalJs(
            'https://cdn.jsdelivr.net/gh/starfederation/datastar@v1/bundles/datastar.js',
            attributes: ['type' => 'module']
        ),
    );
}
```

Para modificar una tarjeta, vuelve a escribirla en `Utils::$context['lp_frontpage_articles'][$id]`. Disqus carga recursos y actualiza tarjetas. FacebookComments añade el marcado del recuento de comentarios y TopicRatingBar añade valoraciones ya presentes en los datos del artículo. El pie estándar de la tarjeta muestra el HTML añadido a `['replies']['after']` si están habilitados los detalles de vistas y comentarios.

### frontTopics

Cambia la consulta de temas mediante `$e->args->columns`, `joins`, `params`, `wheres` y `orders`. Las uniones son funciones que reciben el objeto de selección. Uniones y filtros afectan también al total. El alias es `t`. TopicRatingBar añade una unión aquí y lee la fila resultante en [frontTopicsRow](#fronttopicsrow).

```php
use Laminas\Db\Sql\Select;

// Dentro de la clase del complemento TopicRatingBar.
public function frontTopics(Event $e): void
{
    if (! class_exists('TopicRatingBar'))
        return;

    $e->args->joins[] = fn(Select $select) => $select->join(
        ['tr' => 'topic_ratings'],
        't.id_topic = tr.id',
        ['total_votes', 'total_value'],
        Select::JOIN_LEFT
    );
}
```

### frontTopicsRow

Ajusta la tarjeta del tema antes de que el portal la añada a la lista de artículos. `$e->args->articles` contiene solo la tarjeta actual, con la clave `id_topic`, mientras que `$e->args->row` contiene la fila de origen. Edita la tarjeta bajo su clave existente. Para trabajar con toda la lista, usa [frontAssets](#frontassets).

```php
// Dentro de la clase del complemento TopicRatingBar.
public function frontTopicsRow(Event $e): void
{
    $e->args->articles[$e->args->row['id_topic']]['rating'] = empty($e->args->row['total_votes'])
        ? 0 : (number_format($e->args->row['total_value'] / $e->args->row['total_votes']));
}
```

### frontPages

Personaliza la consulta de las tarjetas de páginas. El evento expone los mismos arrays de consulta que [frontTopics](#fronttopics). Usa el alias `p` para la tabla de páginas del portal.

### frontPagesRow

Ajusta la tarjeta de página antes de que el portal la añada a la lista de artículos. Como en [frontTopicsRow](#fronttopicsrow), el evento expone una sola tarjeta con su clave existente, `page_id`, y la fila de origen en `$e->args->row`.

### frontBoards

Personaliza la consulta de las tarjetas de secciones del foro. El evento expone los mismos arrays de consulta que [frontTopics](#fronttopics). Usa el alias `b` para la tabla de secciones del foro.

```php
// Dentro de la clase del complemento FaBoardIcons.
public function frontBoards(Event $e): void
{
    if (! $this->isBaseModInstalled())
        return;

    $e->args->columns[] = 'b.fabi_icon, b.fabi_color';
}
```

### frontBoardsRow

Ajusta la tarjeta de sección del foro antes de que el portal la añada a la lista de artículos. Como en [frontTopicsRow](#fronttopicsrow), el evento expone una sola tarjeta con su clave existente, `id_board`, y la fila de origen en `$e->args->row`. FaBoardIcons usa este hook con datos que selecciona en [frontBoards](#frontboards).

```php
use Bugo\Compat\Config;
use LightPortal\Utils\Str;

// Dentro de la clase del complemento FaBoardIcons.
public function frontBoardsRow(Event $e): void
{
    if (! $this->isBaseModInstalled())
        return;

    $boards = &$e->args->articles;
    $row = $e->args->row;

    $icon = ! empty($row['fabi_icon']) && empty(Config::$modSettings['fabi_force_default_icon'])
        ? $row['fabi_icon']
        : (empty(Config::$modSettings['fabi_default_icon']) ? 'fas fa-comments' : Config::$modSettings['fabi_default_icon']);

    $color = ! empty($row['fabi_color']) && empty(Config::$modSettings['fabi_force_default_color'])
        ? $row['fabi_color']
        : (empty(Config::$modSettings['fabi_default_color']) ? '' : Config::$modSettings['fabi_default_color']);

    $boards[$row['id_board']]['title'] = Str::html('i')->class($icon . ' fa')
        ->style(empty($color) ? null : 'color: ' . $color) . ' ' . $boards[$row['id_board']]['title'];
}
```

## Trabajar con iconos

### prepareIconList

Personaliza la lista del selector de iconos antes de que filtre por el término de búsqueda. Añade iconos a `$e->args->icons` o reemplaza la lista. También puedes cambiar `$e->args->template`, la plantilla `sprintf()` que renderiza cada opción. El ejemplo se basa en LineAwesomeIcons, que guarda su lista en caché en `getIconList()`.

```php
// Dentro de la clase del complemento LineAwesomeIcons.
public function prepareIconList(Event $e): void
{
    $laIcons = $this->cache()->remember('all_la_icons', $this->getIconList(...), 30 * 24 * 60 * 60);

    $e->args->icons = array_merge($e->args->icons, $laIcons);
}
```

### prepareIconTemplate

Ajusta lo que genera `Icon::parse()` para un icono no vacío. Lee `$e->args->icon` y escribe `$e->args->template`. Para `Icon::get()` o `Icon::all()` usa [changeIconSet](#changeiconset).

### changeIconSet

Asocia claves a clases CSS en `$e->args->set`. Obtén el resultado con `Icon::get()` o `Icon::all()` de `LightPortal\Utils\Icon`.

```php
// Dentro de la clase del complemento Events.
public function changeIconSet(Event $e): void
{
    $e->args->set['cake']  = 'fas fa-cake-candles';
    $e->args->set['event'] = 'fas fa-calendar-days';
}
```

## Configuración del portal

### extendBasicConfig

Añade las definiciones de los ajustes de SMF a `$e->args->configVars` antes de mostrar o guardar el formulario de ajustes básicos. Usa `tab` para colocar un campo en una de sus pestañas. BlogMode usa este hook para añadir un permiso de publicación a la pestaña de permisos.

```php
use Bugo\Compat\Lang;
use LightPortal\Areas\Configs\BasicConfig;

// Dentro de la clase del complemento BlogMode.
public function extendBasicConfig(Event $e): void
{
    Lang::setTxt('groups_light_portal_post_blog_entries', $this->txt['group_permission']);
    Lang::setTxt('permissionname_light_portal_post_blog_entries', $this->txt['permission']);

    $configVars = &$e->args->configVars;

    $key = array_search('light_portal_approve_pages', array_column($configVars, 1)) + 1;

    $configVars = array_merge(
        array_slice($configVars, 0, $key, true),
        [
            [
                'permissions',
                'light_portal_post_blog_entries',
                'tab' => BasicConfig::TAB_PERMISSIONS,
            ],
        ],
        array_slice($configVars, $key, count($configVars), true)
    );
}
```

### extendAdminAreas

Declara secciones y subsecciones bajo Light Portal en el centro de administración. `$e->args->areas` contiene las definiciones del menú del portal. Para una subsección nueva, usa la misma clave aquí y en el hook de la sección que registra la función para el valor solicitado de `sa`. Los ejemplos de importación usan `import_from_ep`.

```php
use Bugo\Compat\User;
use LightPortal\Utils\Icon;

// Dentro de la clase del complemento EhPortalMigration.
public function extendAdminAreas(Event $e): void
{
    $areas = &$e->args->areas;

    if (User::$me->is_admin) {
        $areas['lp_blocks']['subsections'][self::AREA] = [
            Icon::get('import') . $this->txt['label_name']
        ];

        $areas['lp_pages']['subsections'][self::AREA] = [
            Icon::get('import') . $this->txt['label_name']
        ];

        $areas['lp_categories']['subsections'][self::AREA] = [
            Icon::get('import') . $this->txt['label_name']
        ];
    }
}
```

### extendBlockAreas

Prepara la sección de bloques antes de que ejecute la subacción elegida. Añade una función invocable a `$e->args->areas` para gestionar una subacción nueva o prepara el marcado para la sección existente. AdsBlock añade su formulario oculto a `Utils::$context['insert_after_template']` sin registrar una subacción. El siguiente ejemplo registra el manejador de importación de EhPortal.

```php
use LightPortal\Database\PortalSqlInterface;
use LightPortal\Utils\ErrorHandlerInterface;

use function LightPortal\app;

// Dentro de la clase del complemento EhPortalMigration.
public function extendBlockAreas(Event $e): void
{
    app()->add(BlockImport::class)
        ->addArguments([PortalSqlInterface::class, ErrorHandlerInterface::class]);

    $e->args->areas[self::AREA] = [app(BlockImport::class), 'main'];
}
```

### extendPageAreas

Registra una función para una subsección de Páginas.

```php
use LightPortal\Database\PortalSqlInterface;
use LightPortal\Utils\ErrorHandlerInterface;

use function LightPortal\app;

// Dentro de la clase del complemento EhPortalMigration.
public function extendPageAreas(Event $e): void
{
    app()->add(PageImport::class)
        ->addArguments([PortalSqlInterface::class, ErrorHandlerInterface::class]);

    $e->args->areas[self::AREA] = [app(PageImport::class), 'main'];
}
```

### extendCategoryAreas

Registra una función para una subsección de Categorías.

```php
use LightPortal\Database\PortalSqlInterface;
use LightPortal\Utils\ErrorHandlerInterface;

use function LightPortal\app;

// Dentro de la clase del complemento EhPortalMigration.
public function extendCategoryAreas(Event $e): void
{
    app()->add(CategoryImport::class)
        ->addArguments([PortalSqlInterface::class, ErrorHandlerInterface::class]);

    $e->args->areas[self::AREA] = [app(CategoryImport::class), 'main'];
}
```

### extendTagAreas

Registra funciones de subsecciones de etiquetas en `$e->args->areas` y usa [extendAdminAreas](#extendadminareas) para mostrarlas en el menú.

### extendPluginAreas

Registra una función para una subacción de Complementos en `$e->args->areas` antes de que se ejecute. PluginMaker registra `add` de [extendAdminAreas](#extendadminareas).

```php
use LightPortal\Events\EventDispatcherInterface;

use function LightPortal\app;

// Dentro de la clase del complemento PluginMaker.
public function extendPluginAreas(Event $e): void
{
    app()->add(Handler::class)->addArgument(EventDispatcherInterface::class);

    $e->args->areas['add'] = [app(Handler::class), 'add'];
}
```

## Varios

### credits

Reconoce en la página de créditos del portal la autoría de un componente que use tu complemento. Guarda la entrada en `$e->args->links` usando como clave el nombre del complemento.

```php
use LightPortal\Enums\License;
use LightPortal\Plugins\CreditsFactory;

// Dentro de la clase del complemento BootstrapIcons.
public function credits(Event $e): void
{
    $e->args->links[$this->name] = CreditsFactory::make()
        ->title('Bootstrap Icons')
        ->link('https://github.com/twbs/icons')
        ->author('The Bootstrap Authors')
        ->license(License::Mit, 'https://github.com/twbs/icons/blob/main/LICENSE.md')
        ->toArray();
}
```

### downloadRequest

Amplía la búsqueda de adjuntos de SMF para una descarga. `$e->args->attachRequest` se pasa por referencia. Conserva los resultados existentes y aporta resultados solo para adjuntos gestionados por tu complemento.

```php
public function downloadRequest(Event $e): void
{
    if ($e->args->attachRequest['id'] === (int) $this->request()->get('attach')) {
        // Procesa el archivo adjunto.
    }
}
```
