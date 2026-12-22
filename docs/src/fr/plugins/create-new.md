---
description: Brève description de l'interface de création de plugin
order: 2
---

# Ajouter un plugin

Les plugins sont les extensions qui étendent les capacités du portail Lumière. Pour créer votre propre plugin, suivez les instructions ci-dessous.

## Énumération PluginType

Utilisez des valeurs de `PluginType` dans `PluginAttribute`. Passez une valeur ou un tableau à `type`. Sans type déclaré ou hérité, le plugin utilise `PluginType::OTHER`.

```php
use LightPortal\Enums\PluginType;
use LightPortal\Plugins\Plugin;
use LightPortal\Plugins\PluginAttribute;

#[PluginAttribute(type: PluginType::PARSER)]
class MyFormat extends Plugin
{
    // Implémentez ici les hooks contentTypes et parseContent.
}
```

Valeurs disponibles de PluginType

- `PluginType::ARTICLE` — Traitement du contenu des articles
- `PluginType::BLOCK` — Blocs
- `PluginType::BLOCK_OPTIONS` — Options des blocs
- `PluginType::COMMENT` — Systèmes de commentaires
- `PluginType::EDITOR` — Éditeurs
- `PluginType::FRONTPAGE` — Modifications de l’accueil
- `PluginType::GAMES` — Jeux
- `PluginType::ICONS` — Bibliothèques d’icônes
- `PluginType::IMPEX` — Importation et exportation
- `PluginType::OTHER` — Type par défaut, facultatif
- `PluginType::PAGE_OPTIONS` — Options des pages
- `PluginType::PARSER` — Analyseurs de contenu
- `PluginType::SEO` — Référencement
- `PluginType::SSI` — Blocs utilisant des fonctions SSI

Les plugins qui étendent `Block`, `Editor`, `GameBlock` ou `SSIBlock` héritent automatiquement du type. Il est donc inutile de déclarer le type explicitement.

## Compiler les blocs de jeux

Light Portal installe les paquets publiés `@dragomano/memory-game` et `@dragomano/chess-board` aux versions fixées dans `pnpm-lock.yaml`. Leurs interfaces sont maintenues dans les dépôts [Memory](https://github.com/dragomano/memory-game) et [ChessBoard](https://github.com/dragomano/chess-board).

Depuis la racine du dépôt Light Portal, exécutez ces commandes pour installer les dépendances et compiler les fichiers destinés au forum.

```sh
pnpm install --frozen-lockfile
pnpm run build:apps
```

La compilation assemble les adaptateurs et les jeux dans `src/Sources/LightPortal/Plugins/Memory` et `src/Sources/LightPortal/Plugins/ChessBoard`. ChessBoard comprend les styles, les sprites SVG, le worker Stockfish et le fichier WASM.

Pour une mise à jour manuelle, copiez les fichiers générés et les changements PHP aux chemins correspondants sous `Sources/LightPortal` sur le forum. Les plugins enregistrent les fichiers intégrés via [`addBundled()`](./all-hooks.md#prepareassets), qui actualise les copies du thème par défaut au chargement des plugins actifs.

Modifiez les textes en jeu dans les JSON de `locales/` du dépôt de chaque jeu. Les noms, les descriptions et les libellés de réglages des blocs se trouvent dans `langs/` des plugins PHP. Le portail fournit la langue et les réglages des blocs au montage des interfaces.

:::info Note

Installez et activez **PluginMaker**, puis ouvrez **Portail → Plugins → Ajouter un plugin** pour créer un squelette.

![Créer un plugin avec PluginMaker](create_plugin.png)

Les erreurs du formulaire, comme un nom vide ou déjà utilisé, s’affichent juste au-dessus sans recharger la page.

:::

## Choix du type de plugin

Actuellement, les types de plugins suivants sont disponibles :

| Type                            |                                                                                                                                          Description |
| ------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------: |
| `block`                         |                                                                       Plugins qui ajoutent un nouveau type de blocs pour le portail. |
| `ssi`                           |                  Les plugins (généralement les blocs) qui utilisent les fonctions SSI pour récupérer des données. |
| `editor`                        |                                                              Plugins qui ajoutent un éditeur tiers pour différents types de contenu. |
| `comment`                       |                                                   Les plugins qui ajoutent un widget de commentaire tiers au lieu du widget intégré. |
| `parser`                        |                                                         Plugins qui implémentent l'analyseur pour le contenu des pages et des blocs. |
| `article`                       |                                                   Plugins pour le traitement du contenu des cartes d'article sur la page principale. |
| `frontpage`                     |                                                                                  Plugins pour changer la page principale du portail. |
| `impex`                         |                                                                        Plugins pour importer et exporter divers éléments de portail. |
| `block_options`, `page_options` | Plugins qui ajoutent des paramètres supplémentaires pour l'entité correspondante (bloc ou .page). |
| `icons`                         |                    Plugins qui ajoutent de nouvelles bibliothèques d'icônes pour remplacer les éléments de l'interface ou pour les en-têtes de blocs |
| `seo`                           |                                             Plugins qui affectent d'une manière ou d'une autre la visibilité du forum sur le réseau. |
| `other`                         |                                                                      Les plugins qui ne sont liés à aucune des catégories ci-dessus. |
| `games` | Plugins qui ajoutent généralement un bloc de jeu. |

## Création d'un répertoire de plugins

Créez un dossier séparé pour vos fichiers de plugin, à l'intérieur de `/Sources/LightPortal/Plugins`. Par exemple, si votre plugin est appelé `HelloWorld`, la structure des dossiers devrait ressembler à ceci :

```
...(Plugins)
└── HelloWorld/
    ├── langs/
    │   ├── english.php
    │   └── index.php
    ├── index.php
    └── HelloWorld.php
```

Le fichier `index.php` peut être copié à partir de dossiers d'autres plugins. Le fichier `HelloWorld.php` contient la logique du plugin :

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

    // Autres hooks et méthodes personnalisées
}

```

## Paramètres et traductions du plugin

Lisez les paramètres enregistrés dans `$this->context`. Déclarez les champs dans [addSettings](./all-hooks.md#addsettings) et utilisez `$this->addDefaultValues()` pour enregistrer les valeurs par défaut manquantes.

Chaque fichier dans `langs/` renvoie un tableau de traductions. Le portail charge `langs/english.php` comme base et applique les traductions de l’utilisateur par-dessus. Le catalogue obtenu se lit via `$this->txt`.

Redéfinissez `getDisplayTexts()` pour mettre en forme libellés ou notes. Partez de `parent::getDisplayTexts()` et retournez le tableau mis à jour. Un gestionnaire distinct peut lire les paramètres avec `app(ConfigHandler::class)->get($pluginName)` et les traductions avec `app(LangHandler::class)->get($pluginName)`. Ces services appartiennent à `LightPortal\Plugins` et `$pluginName` est le nom en snake_case.

Passez les paramètres et les traductions aux modèles comme paramètres de vue. L’exemple Blade ci-dessous utilise `$pluginTxt` pour les traductions.

Enregistrez un analyseur via [contentTypes](./all-hooks.md#contenttypes) et un fournisseur de commentaires via [commentProviders](./all-hooks.md#commentproviders).

## SSI

Si le plugin a besoin de récupérer des données en utilisant des fonctions SSI, utilisez la méthode intégrée `getFromSsi(string $function, ...$params)`. En tant que paramètre `$function` vous devez passer le nom d'une des fonctions contenues dans le fichier **SSI.php**, sans préfixe `ssi_`. Par exemple :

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

## Modèles Blade {#blade-templates}

Le plugin peut utiliser un modèle écrit en syntaxe Blade. En voici un exemple.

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

**Instructions**

1. Créez le sous-dossier `views` dans le dossier du plugin si nécessaire.
2. Définissez la traduction `title` dans `langs/english.php`.
3. Créez `views/default.blade.php` avec le contenu suivant.

```blade
<div class="some-class-{{ $id }}">
    {{ $pluginTxt['title'] }}
</div>

<style>
/* Votre code CSS */
</style>

<script>
// Votre code JavaScript
</script>
```

## Composer

Votre plugin peut utiliser des bibliothèques tierces installées via Composer. Assurez-vous que le fichier `composer.json` qui contient les dépendances nécessaires, se trouve dans le répertoire des plugins. Avant de publier votre plugin, ouvrez le répertoire des plugins en ligne de commande et exécutez la commande : `composer install --no-dev -o`. Après cela, tout le contenu du répertoire de plugins peut être empaqueté comme une modification séparée pour SMF (par exemple voir **PluginMaker**).

Par exemple :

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
