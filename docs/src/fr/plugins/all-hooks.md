---
description: Liste de tous les crochets de portail disponibles
order: 4
---

# Hooks du portail

Implémentez dans la classe du plugin une méthode portant le nom du hook. Déclarez un paramètre `LightPortal\Plugins\Event` pour lire ou modifier `$e->args`. L’appelant utilise les données modifiées, le balisage émis ou les effets tels que l’enregistrement de ressources. Les méthodes retournent `void`.

Les exemples viennent des plugins de Light Portal. `...` signale des lignes omises.

## Crochets basiques

### init

Initialisez le plugin après le chargement du contexte du thème. Enregistrez les hooks SMF via `applyHook()`. Vous pouvez charger des ressources et préparer le contexte de la requête.

```php
use Bugo\Compat\User;
use LightPortal\Enums\ForumHook;

// Dans la classe du plugin BlogMode.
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

Associez dans `$e->args->types` le nom du plugin en snake_case à son libellé. La liste alimente la création de pages et active par défaut le champ de contenu des blocs correspondants. Le sélecteur de blocs propose les plugins actifs qui traduisent `title`. Un plugin de bloc peut aussi définir `content` via [prepareBlockParams](#prepareblockparams).

Par exemple, le plugin Markdown enregistre le type `markdown` sous le libellé `Markdown`.

```php
// Dans la classe du plugin Markdown.
public function contentTypes(Event $e): void
{
    $e->args->types[$this->name] = 'Markdown';
}
```

### parseContent

Traitez le contenu d’une page ou d’un bloc selon son type. Lisez le type dans `$e->args->type` et écrivez le résultat dans `$e->args->content`. `Content::parse()` renvoie la chaîne obtenue, en texte brut ou en balisage. Les gestionnaires peuvent rendre un format personnalisé, transformer le texte ou appeler un analyseur intégré. Markdown rend son propre format. AdsBlock réutilise le décodeur HTML intégré.

`Content::parse()` traite directement BBCode, HTML et PHP. Pour les autres types, le répartiteur appelle les gestionnaires dont le nom de plugin en snake_case correspond au type, ainsi que les écouteurs `BLOCK_OPTIONS` de ce hook. Un plugin de bloc peut traiter son propre type indépendamment des formats de page enregistrés via [contentTypes](#contenttypes).

Le portail traite aussi le contenu pour les aperçus de pages et de blocs, les cartes d’articles, les extraits de recherche et l’extraction d’images. Le hook peut donc s’exécuter plusieurs fois pour le même contenu au cours d’une requête.

```php
use LightPortal\Utils\Content;

// Dans la classe du plugin AdsBlock.
public function parseContent(Event $e): void
{
    $e->args->content = Content::parse($e->args->content, 'html');
}
```

### prepareContent

Émettez le contenu d’un bloc lorsque son champ de contenu est vide. `Content::prepare()` capture la sortie, affichage et aperçu compris. L’événement fournit `id`, `type`, `cacheTime` (zéro en aperçu) et un objet `Params` dans `$e->args->parameters`. Utilisez `$e->args->parameters->get('key', $default)` ou l’accès par tableau. UserInfo utilise [`HasView`](./create-new.md#blade-templates).

```php
use Bugo\Compat\User;

// Dans la classe du plugin UserInfo.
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

Configurez l’éditeur pendant que le portail prépare le formulaire d’un bloc ou d’une page. Les données du formulaire sont disponibles dans `$e->args->object`. Un plugin `Editor` déclare ses types via `getSupportedContentTypes()`. La correspondance porte sur `object['type']` ou `object['options']['content']`. L’éditeur qui prend en charge le moins de types l’emporte, puis le premier enregistré en cas d’égalité. Si aucun écouteur avec `servesContent()` ne correspond, ceux sans cette méthode sont appelés. L’exemple montre comment EasyMarkdownEditor charge ses ressources avant d’initialiser l’éditeur.

```php
use Bugo\Compat\Lang;
use LightPortal\Assets\ExternalCss;
use LightPortal\Assets\ExternalJs;

// Dans la classe du plugin EasyMarkdownEditor.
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

Light Portal appelle ce hook depuis `PreCssOutput` avant que SMF émette les liens vers ses feuilles de style. Ajoutez les URL au tableau partagé `$e->args->styles` pour les précharger. Après l’exécution des gestionnaires, le portail émet un `<link rel="preload" as="style">` par URL et convertit le lien en feuille de style une fois le chargement terminé. L’exemple est tiré de LineAwesomeIcons.

```php
// Dans la classe du plugin LineAwesomeIcons.
public function preloadStyles(Event $e): void
{
    $e->args->styles[] = 'https://cdn.jsdelivr.net/npm/line-awesome@1/dist/line-awesome/css/line-awesome.min.css';
}
```

Les gestionnaires peuvent aussi émettre du balisage comme `<link>`, `<style>` ou `<script>` directement dans l’en-tête de la page.

### addLayerAbove

Émettez du balisage dans la première moitié de `lp_custom` pour les plugins actifs. Utilisez `addLayerAbove(): void` ou appelez le moteur de rendu. AdsBlock choisit l’emplacement selon la page, la section ou le sujet.

### addLayerBelow

Émettez du balisage dans la seconde moitié de `lp_custom`. Un plugin actif qui utilise [`HasView`](./create-new.md#blade-templates) peut y afficher sa vue par défaut.

```php
// Dans la classe du plugin Dragula.
public function addLayerBelow(): void
{
    if (! $this->canDrag())
        return;

    echo $this->view();
}
```

## Travailler avec des blocs

### prepareBlockParams

Définissez les options par défaut dans `$e->args->params`, comme ArticleList. Le type est dans `$e->args->type`. Le plugin correspondant et les écouteurs `BLOCK_OPTIONS` sont appelés. Les options communes, par exemple HidingBlocks, passent par `$e->args->baseParams`. `params` prime à la fusion.

```php
// Dans la classe du plugin ArticleList.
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

Dans un plugin de bloc, placez les filtres PHP des options soumises dans `$e->args->params`. Utilisez les clés correspondantes de [prepareBlockParams](#prepareblockparams). Un plugin `BLOCK_OPTIONS` peut enregistrer les filtres des options communes dans `$e->args->baseParams`, où le validateur conserve ses filtres intégrés. Le validateur fusionne les deux tableaux en donnant la priorité à `params` et applique les filtres à l’enregistrement et à l’aperçu.

```php
// Dans la classe du plugin ArticleList.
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

Vérifiez les données filtrées dans `$e->args->data`, dont `data['options']`, à l’enregistrement et à l’aperçu. Vérifiez d’abord le type ou les champs, car le hook concerne tous les blocs. Enregistrez les clés dans `$e->args->errors` et les messages dans `$e->args->errorMessages`. À défaut, `lp_post_error_<key>` est utilisé.

```php
// Dans la classe du plugin AdsBlock.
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

Ajoutez des contrôles avec les classes de champs. Le type et les valeurs sont dans `$e->args->type` et `$e->args->options`.

```php
use LightPortal\Enums\Tab;
use LightPortal\UI\Fields\CheckboxField;
use LightPortal\UI\Fields\RadioField;
use LightPortal\Utils\Str;

// Dans la classe du plugin ArticleList.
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

Le hook s’exécute après l’insertion ou la mise à jour de la ligne du bloc et avant l’enregistrement de ses traductions et options. `$e->args->item` contient l’ID du bloc. Les modifications de `$e->args->data` peuvent affecter les écritures restantes. Le dépôt a déjà écrit la ligne principale du bloc à ce stade.

### onBlockRemoving

Nettoyez les données du plugin avant la suppression des blocs. Les ID sont dans `$e->args->items`. SimpleChat s’en sert pour supprimer les messages associés.

```php
// Dans la classe du plugin SimpleChat.
public function onBlockRemoving(Event $e): void
{
    $delete = $this->sql->delete('lp_simple_chat_messages')
        ->where(['block_id' => $e->args->items]);

    $this->sql->execute($delete);
}
```

## Travailler avec les pages

### preparePageParams

Ajoutez les options par défaut dans `$e->args->params` lors de la préparation du formulaire de page. Utilisez vos propres clés dans le tableau partagé pour que les autres plugins de page puissent aussi enregistrer leurs valeurs par défaut. Si ces valeurs dépendent du type de contenu de la page, utilisez `$e->args->type`.

```php
// Dans la classe du plugin ExtendedMetaTags.
public function preparePageParams(Event $e): void
{
    $e->args->params['meta_robots'] = '';
    $e->args->params['meta_rating'] = '';
}
```

### validatePageParams

Enregistrez des filtres PHP pour vos propres clés dans le tableau partagé `$e->args->params`. Lisez le type de contenu dans `$e->args->type` si les filtres en dépendent. Le validateur applique les filtres aux options soumises lors de l’enregistrement et de l’aperçu.

```php
// Dans la classe du plugin ExtendedMetaTags.
public function validatePageParams(Event $e): void
{
    $e->args->params['meta_robots'] = FILTER_DEFAULT;
    $e->args->params['meta_rating'] = FILTER_DEFAULT;
}
```

### findPageErrors

Vérifiez `$e->args->data` après filtrage à l’enregistrement et à l’aperçu. Vous pouvez aussi vérifier les fichiers envoyés, comme ImageUpload. Indiquez les erreurs via `$e->args->errors` et `$e->args->errorMessages`, comme dans [findBlockErrors](#findblockerrors).

### preparePageFields

Ajoutez des contrôles au formulaire et associez-les à un `Tab`. Type et valeurs se lisent dans `$e->args->type` et `$e->args->options`. Le contexte de page permet un balisage personnalisé. ExtendedMetaTags ajoute `meta_robots` et `meta_rating` à l’onglet SEO.

```php
use LightPortal\Enums\Tab;
use LightPortal\UI\Fields\VirtualSelectField;

// Dans la classe du plugin ExtendedMetaTags.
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

Le hook s’exécute après l’insertion ou la mise à jour de la ligne de la page, avant l’enregistrement des traductions, des options et des étiquettes. `$e->args->item` contient l’ID de la page dès le premier enregistrement. `$e->args->data` est modifiable. ImageUpload utilise le nouvel ID pour enregistrer les pièces jointes et met à jour les options de la page. IndexNow utilise ce hook pour signaler les pages admissibles aux moteurs de recherche.

### onCustomPageImport

Ajustez les pages avant leur import lors d’une migration depuis la base de données. Modifiez `$e->args->items` ou transmettez les options et commentaires associés via `$e->args->params` et `$e->args->comments`. Ce hook s’exécute à l’import de pages depuis la base. Vérifiez la sous-action d’import active avant de traiter des données propres à une migration. TinyPortalMigration vérifie `import_from_tp` et restaure les options et commentaires des pages.

```php
// Dans la classe du plugin TinyPortalMigration.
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

Nettoyez les données avant la suppression définitive. `$e->args->items` contient les ID que l’utilisateur est autorisé à supprimer. ImageUpload retire les pièces jointes correspondantes.

```php
use Bugo\Compat\Attachment;
use Laminas\Db\Sql\Predicate\Expression;

// Dans la classe du plugin ImageUpload.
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

Préparez les données de la page pour l’affichage public ou le formulaire d’édition de l’administration. `PageRepository::prepareData()` a déjà renseigné `can_view` et `can_edit` lorsque le hook s’exécute. Pour les requêtes publiques, l’action de la page vérifie l’accès après ce hook. Modifiez `$e->args->data` ou utilisez ces données pour traiter les requêtes propres à la page. FavoritePages lit l’ID de la page pour l’ajouter aux favoris ou l’en retirer. `$e->args->isAuthor` indique si l’utilisateur actuel a rédigé la page.

```php
// Dans la classe du plugin FavoritePages.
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

Émettez du balisage dans l’article avant le contenu. Le hook n’a pas d’argument de page. Consultez `Utils::$context['lp_page']`.

### afterPageContent

Émettez du balisage dans l’article après le contenu. Le hook n’a pas d’argument de page. FavoritePages et Reactions déterminent leurs contrôles via `Utils::$context['lp_page']`.

### commentProviders

Enregistrez le fournisseur dans `$e->args->providers` pour **Afficher les commentaires de la page**. La clé enregistrée peut différer du nom du plugin. La valeur est le libellé. TelegramComments utilise `telegram` dans [comments](#comments).

```php
// Dans la classe du plugin TelegramComments.
public function commentProviders(Event $e): void
{
    $e->args->providers['telegram'] = 'Telegram';
}
```

### comments

Le portail exécute ce hook sur les pages qui autorisent les commentaires lorsqu’un système de commentaires est activé. Comparez la valeur choisie à la clé enregistrée dans [commentProviders](#commentproviders), puis attribuez le HTML du fournisseur sélectionné à `$e->args->html`. La page transmet ce HTML au composant de commentaires pour l’afficher. Si la valeur reste `null`, la page poursuit le traitement avec son API de commentaires intégrée. TelegramComments vérifie aussi que l’identifiant du site est configuré avant de fournir le balisage du widget.

```php
use LightPortal\Utils\Setting;

// Dans la classe du plugin TelegramComments.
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

Ajoutez les boutons rendus à `$e->args->buttons` au moment où l’API de commentaires intégrée prépare un commentaire pour sa réponse. Les données du commentaire sont dans le tableau en lecture seule `$e->args->comment`. Le client reçoit le HTML dans le champ `extra_buttons` du commentaire.

```php
use Bugo\Compat\User;
use Bugo\Compat\Utils;

// Dans la classe du plugin Reactions.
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

## Travailler avec les plugins

### addSettings

Déclarez des champs dans `$e->args->settings[$this->name]`. L’écran charge les plugins installés, même inactifs. Préparez au besoin l’interface ou le stockage.

Par exemple, TelegramComments utilise `SettingsFactory` pour définir des champs de texte, d’entier et de couleur, des cases à cocher ainsi que des listes à choix simple et multiple.

```php
use LightPortal\Plugins\SettingsFactory;
use LightPortal\Utils\Str;

// Dans la classe du plugin TelegramComments.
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

Modifiez les réglages filtrés du plugin en cours d’enregistrement. `$e->args->settings` est un tableau à plat de clés et de valeurs soumises que le portail enregistre après ce hook. L’écran des plugins appelle le hook pour les plugins installés. Vérifiez `plugin_name` dans la requête ou un réglage propre à votre plugin avant de modifier des valeurs ou d’effectuer d’autres actions. DiceBear vide son cache et MainMenu crée des réglages supplémentaires à partir de la requête.

```php
// Dans la classe du plugin DiceBear.
public function saveSettings(Event $e): void
{
    if (isset($e->args->settings['replace_missing_avatars'])) {
        $this->cache()->flush();
    }
}
```

### prepareAssets

Enregistrez les fichiers que le chargeur de plugins doit publier dans le thème par défaut. Chaque écouteur reçoit un `AssetBuilder` propre dans `$e->args->builder`. `add()` et `addMultiple()` enregistrent les téléchargements, `addBundled()` les fichiers fournis. Le chargeur actualise les copies si leur date ou taille change. Les dossiers du thème par défaut sont `scripts/light_portal/<plugin_name>`, `css/light_portal/<plugin_name>` et `images/light_portal/<plugin_name>` en snake_case.

ChessBoard enregistre des scripts, une feuille de style et des images. Chargez les fichiers dans le hook concerné, comme Chart via `Theme::loadJavaScriptFile()` dans `prepareContent()`. `style.css` et `script.js` à la racine des plugins actifs sont traités séparément.

```php
// Dans la classe du plugin ChessBoard.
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

## Travailler avec des articles

### frontModes

Enregistrez le service d’articles dans `$e->args->modes` et le conteneur avant sa résolution par `FrontPage`. Définissez `$e->args->currentMode` pour la requête. La liste des paramètres est construite séparément à partir des modes intégrés. L’exemple suit SiteList. BlogMode choisit son mode seulement pour son action.

```php
use function LightPortal\app;

// Dans la classe du plugin SiteList.
public function frontModes(Event $e): void
{
    $e->args->modes[$this->mode] = SiteArticle::class;

    app()->add(SiteArticle::class);

    $e->args->currentMode = $this->mode;
}
```

### frontLayouts

Préparez la page d’accueil juste avant que `FrontPage` affiche la disposition choisie. Les gestionnaires peuvent remplacer `$e->args->renderer`, modifier `$e->args->layout` ou mettre à jour `$e->args->params`. Ils peuvent aussi modifier l’état de la page sans passer par l’événement. MainMenu change le libellé du fil d’Ariane avant le rendu, tandis que LatteLayouts et TwigLayouts choisissent un moteur de rendu.

```php
// Dans la classe du plugin LatteLayouts.
public function frontLayouts(Event $e): void
{
    if (! str_contains($e->args->layout, $this->extension))
        return;

    $e->args->renderer = new LatteRenderer();
}
```

### layoutExtensions

Enregistrez les extensions des fichiers de `portal_layouts`. Associez le moteur via [frontLayouts](#frontlayouts). LatteLayouts utilise `$this->extension` avec `'.latte'` dans les deux hooks.

```php
// Dans la classe du plugin LatteLayouts.
public function layoutExtensions(Event $e): void
{
    $e->args->extensions[] = $this->extension;
}
```

### frontAssets

Préparez les ressources de la page d’accueil et les détails de ses cartes après que `FrontPage::prepareArticles()` a rempli `Utils::$context['lp_frontpage_articles']`. Ce hook ne reçoit aucun argument lié aux articles. Utilisez le contexte pour mettre à jour les cartes ou charger les ressources de la page. Par exemple, Dragula charge Datastar pour permettre de déplacer les cartes par glisser-déposer.

```php
use LightPortal\Assets\ExternalJs;

// Dans la classe du plugin Dragula.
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

Pour modifier une carte, réécrivez-la dans `Utils::$context['lp_frontpage_articles'][$id]`. Disqus charge ses ressources et met à jour les cartes. FacebookComments ajoute le balisage du nombre de commentaires et TopicRatingBar reprend les notes présentes dans les données de l’article. Le pied standard de la carte affiche le HTML ajouté à `['replies']['after']` lorsque les détails des vues et des commentaires sont activés.

### frontTopics

Ajustez `$e->args->columns`, `joins`, `params`, `wheres` et `orders` pour les cartes de sujets. Les jointures sont des fonctions qui reçoivent l’objet de sélection. Jointures et filtres s’appliquent aussi au total. L’alias est `t`. TopicRatingBar ajoute une jointure et lit la ligne dans [frontTopicsRow](#fronttopicsrow).

```php
use Laminas\Db\Sql\Select;

// Dans la classe du plugin TopicRatingBar.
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

Ajustez la carte du sujet avant que le portail l’ajoute à la liste des articles. `$e->args->articles` contient uniquement la carte actuelle sous la clé `id_topic` et `$e->args->row` contient la ligne source. Modifiez la carte sous sa clé existante. Pour traiter la liste entière, utilisez [frontAssets](#frontassets).

```php
// Dans la classe du plugin TopicRatingBar.
public function frontTopicsRow(Event $e): void
{
    $e->args->articles[$e->args->row['id_topic']]['rating'] = empty($e->args->row['total_votes'])
        ? 0 : (number_format($e->args->row['total_value'] / $e->args->row['total_votes']));
}
```

### frontPages

Personnalisez la requête pour les cartes des pages. L’événement expose les mêmes tableaux de requête que [frontTopics](#fronttopics). Utilisez l’alias `p` pour la table des pages du portail.

### frontPagesRow

Ajustez la carte de page avant que le portail l’ajoute à la liste des articles. Comme dans [frontTopicsRow](#fronttopicsrow), l’événement expose une seule carte sous sa clé existante, `page_id`, et la ligne source dans `$e->args->row`.

### frontBoards

Personnalisez la requête pour les cartes des sections du forum. L’événement expose les mêmes tableaux de requête que [frontTopics](#fronttopics). Utilisez l’alias `b` pour la table des sections du forum.

```php
// Dans la classe du plugin FaBoardIcons.
public function frontBoards(Event $e): void
{
    if (! $this->isBaseModInstalled())
        return;

    $e->args->columns[] = 'b.fabi_icon, b.fabi_color';
}
```

### frontBoardsRow

Ajustez la carte de section du forum avant que le portail l’ajoute à la liste des articles. Comme dans [frontTopicsRow](#fronttopicsrow), l’événement expose une seule carte sous sa clé existante, `id_board`, et la ligne source dans `$e->args->row`. FaBoardIcons utilise ce hook avec les données sélectionnées dans [frontBoards](#frontboards).

```php
use Bugo\Compat\Config;
use LightPortal\Utils\Str;

// Dans la classe du plugin FaBoardIcons.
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

## Travailler avec les icônes

### prepareIconList

Personnalisez la liste du sélecteur d’icônes avant son filtrage selon le terme recherché. Ajoutez des icônes à `$e->args->icons` ou remplacez la liste. Vous pouvez aussi modifier `$e->args->template`, le modèle `sprintf()` servant à afficher chaque option. L’exemple est tiré de LineAwesomeIcons, qui met sa liste en cache dans `getIconList()`.

```php
// Dans la classe du plugin LineAwesomeIcons.
public function prepareIconList(Event $e): void
{
    $laIcons = $this->cache()->remember('all_la_icons', $this->getIconList(...), 30 * 24 * 60 * 60);

    $e->args->icons = array_merge($e->args->icons, $laIcons);
}
```

### prepareIconTemplate

Ajustez le balisage de `Icon::parse()` pour une icône non vide. Lisez `$e->args->icon` et modifiez `$e->args->template`. Pour `Icon::get()` et `Icon::all()`, utilisez [changeIconSet](#changeiconset).

### changeIconSet

Associez les clés aux classes CSS dans `$e->args->set`. Récupérez le balisage avec `Icon::get()` ou `Icon::all()` de `LightPortal\Utils\Icon`.

```php
// Dans la classe du plugin Events.
public function changeIconSet(Event $e): void
{
    $e->args->set['cake']  = 'fas fa-cake-candles';
    $e->args->set['event'] = 'fas fa-calendar-days';
}
```

## Paramètres du portail

### extendBasicConfig

Ajoutez les définitions des paramètres SMF à `$e->args->configVars` avant l’affichage ou l’enregistrement du formulaire des paramètres de base. Utilisez `tab` pour placer un champ dans un des onglets du formulaire. BlogMode utilise ce hook pour ajouter une permission de publication dans l’onglet des permissions.

```php
use Bugo\Compat\Lang;
use LightPortal\Areas\Configs\BasicConfig;

// Dans la classe du plugin BlogMode.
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

Déclarez les rubriques et sous-rubriques de Light Portal dans le centre d’administration. `$e->args->areas` contient les définitions de menu du portail. Pour une nouvelle sous-rubrique, utilisez ici la même clé que dans le hook de section qui enregistre la fonction appelée pour la valeur demandée de `sa`. Les exemples d’import ci-dessous utilisent `import_from_ep`.

```php
use Bugo\Compat\User;
use LightPortal\Utils\Icon;

// Dans la classe du plugin EhPortalMigration.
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

Préparez la section des blocs avant qu’elle appelle la sous-action choisie. Ajoutez une fonction appelable à `$e->args->areas` pour gérer une nouvelle sous-action, ou préparez le balisage de la section existante. AdsBlock ajoute son formulaire masqué à `Utils::$context['insert_after_template']` sans enregistrer de sous-action. L’exemple enregistre le gestionnaire d’import depuis EhPortal.

```php
use LightPortal\Database\PortalSqlInterface;
use LightPortal\Utils\ErrorHandlerInterface;

use function LightPortal\app;

// Dans la classe du plugin EhPortalMigration.
public function extendBlockAreas(Event $e): void
{
    app()->add(BlockImport::class)
        ->addArguments([PortalSqlInterface::class, ErrorHandlerInterface::class]);

    $e->args->areas[self::AREA] = [app(BlockImport::class), 'main'];
}
```

### extendPageAreas

Enregistrez le gestionnaire d’une sous-rubrique des pages.

```php
use LightPortal\Database\PortalSqlInterface;
use LightPortal\Utils\ErrorHandlerInterface;

use function LightPortal\app;

// Dans la classe du plugin EhPortalMigration.
public function extendPageAreas(Event $e): void
{
    app()->add(PageImport::class)
        ->addArguments([PortalSqlInterface::class, ErrorHandlerInterface::class]);

    $e->args->areas[self::AREA] = [app(PageImport::class), 'main'];
}
```

### extendCategoryAreas

Enregistrez le gestionnaire d’une sous-rubrique des catégories.

```php
use LightPortal\Database\PortalSqlInterface;
use LightPortal\Utils\ErrorHandlerInterface;

use function LightPortal\app;

// Dans la classe du plugin EhPortalMigration.
public function extendCategoryAreas(Event $e): void
{
    app()->add(CategoryImport::class)
        ->addArguments([PortalSqlInterface::class, ErrorHandlerInterface::class]);

    $e->args->areas[self::AREA] = [app(CategoryImport::class), 'main'];
}
```

### extendTagAreas

Enregistrez les fonctions des sous-rubriques d’étiquettes dans `$e->args->areas`. Affichez-les dans le menu avec [extendAdminAreas](#extendadminareas).

### extendPluginAreas

Enregistrez une fonction dans `$e->args->areas` avant l’exécution de la sous-action. PluginMaker fournit le gestionnaire `add` déclaré dans [extendAdminAreas](#extendadminareas).

```php
use LightPortal\Events\EventDispatcherInterface;

use function LightPortal\app;

// Dans la classe du plugin PluginMaker.
public function extendPluginAreas(Event $e): void
{
    app()->add(Handler::class)->addArgument(EventDispatcherInterface::class);

    $e->args->areas['add'] = [app(Handler::class), 'add'];
}
```

## Divers

### credits

Créditez l’auteur d’un composant utilisé par votre plugin sur la page des crédits du portail. Ajoutez l’entrée à `$e->args->links` avec le nom du plugin comme clé.

```php
use LightPortal\Enums\License;
use LightPortal\Plugins\CreditsFactory;

// Dans la classe du plugin BootstrapIcons.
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

Complétez la recherche des pièces jointes SMF pour un téléchargement. `$e->args->attachRequest` est transmis par référence. Préservez le résultat existant et fournissez un résultat uniquement pour les pièces jointes gérées par le plugin.

```php
public function downloadRequest(Event $e): void
{
    if ($e->args->attachRequest['id'] === (int) $this->request()->get('attach')) {
        // Traitez la pièce jointe.
    }
}
```
