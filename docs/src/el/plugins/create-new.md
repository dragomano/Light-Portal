---
description: Σύντομη περιγραφή της διεπαφής δημιουργίας πρόσθετων
order: 2
---

# Προσθήκη πρόσθετου

Τα πρόσθετα είναι οι επεκτάσεις που επεκτείνουν τις δυνατότητες του Light Portal. Για να δημιουργήσετε το δικό σας πρόσθετο, απλώς ακολουθήστε τις παρακάτω οδηγίες.

## Απαρίθμηση PluginType

Χρησιμοποιήστε τιμές του `PluginType` στο `PluginAttribute`. Δώστε μία τιμή ή πίνακα τιμών στο `type`. Χωρίς δηλωμένο ή κληρονομημένο τύπο ισχύει το `PluginType::OTHER`.

```php
use LightPortal\Enums\PluginType;
use LightPortal\Plugins\Plugin;
use LightPortal\Plugins\PluginAttribute;

#[PluginAttribute(type: PluginType::PARSER)]
class MyFormat extends Plugin
{
    // Υλοποιήστε εδώ τα hooks contentTypes και parseContent.
}
```

Διαθέσιμες τιμές του PluginType

- `PluginType::ARTICLE` — Επεξεργασία περιεχομένου άρθρων
- `PluginType::BLOCK` — Μπλοκ
- `PluginType::BLOCK_OPTIONS` — Επιλογές μπλοκ
- `PluginType::COMMENT` — Συστήματα σχολίων
- `PluginType::EDITOR` — Επεξεργαστές
- `PluginType::FRONTPAGE` — Τροποποιήσεις αρχικής σελίδας
- `PluginType::GAMES` — Παιχνίδια
- `PluginType::ICONS` — Βιβλιοθήκες εικονιδίων
- `PluginType::IMPEX` — Εισαγωγή και εξαγωγή
- `PluginType::OTHER` — Προεπιλεγμένος τύπος, μπορεί να παραλειφθεί
- `PluginType::PAGE_OPTIONS` — Επιλογές σελίδων
- `PluginType::PARSER` — Αναλυτές περιεχομένου
- `PluginType::SEO` — Βελτιστοποίηση για μηχανές αναζήτησης
- `PluginType::SSI` — Μπλοκ με συναρτήσεις SSI

Τα πρόσθετα που επεκτείνουν `Block`, `Editor`, `GameBlock` ή `SSIBlock` κληρονομούν αυτόματα τον τύπο. Δεν χρειάζεται να δηλώσετε ρητά τον τύπο.

## Κατασκευή των μπλοκ παιχνιδιών

Το Light Portal εγκαθιστά τα δημοσιευμένα πακέτα `@dragomano/memory-game` και `@dragomano/chess-board` στις εκδόσεις του `pnpm-lock.yaml`. Οι διεπαφές συντηρούνται στα αποθετήρια [Memory](https://github.com/dragomano/memory-game) και [ChessBoard](https://github.com/dragomano/chess-board).

Εκτελέστε τις εντολές από τη ρίζα του αποθετηρίου Light Portal για εγκατάσταση εξαρτήσεων και κατασκευή των αρχείων του φόρουμ.

```sh
pnpm install --frozen-lockfile
pnpm run build:apps
```

Η κατασκευή συνδυάζει τους προσαρμογείς της πύλης με τα παιχνίδια στα `src/Sources/LightPortal/Plugins/Memory` και `src/Sources/LightPortal/Plugins/ChessBoard`. Το ChessBoard περιλαμβάνει φύλλο στυλ, γραφικά SVG, τον worker Stockfish και το αρχείο WASM.

Σε χειροκίνητη ενημέρωση αντιγράψτε τα αρχεία και τις αλλαγές PHP στις αντίστοιχες διαδρομές του `Sources/LightPortal` του φόρουμ. Το [`addBundled()`](./all-hooks.md#prepareassets) δηλώνει τα ενσωματωμένα αρχεία και ανανεώνει τα αντίγραφα στο προεπιλεγμένο θέμα κατά τη φόρτωση των ενεργών προσθέτων.

Αλλάξτε τα κείμενα παιχνιδιού στα JSON του `locales/` κάθε αποθετηρίου και τα ονόματα, τις περιγραφές και τις ετικέτες ρυθμίσεων στα `langs/` των προσθέτων PHP. Η πύλη δίνει τη γλώσσα και τις ρυθμίσεις μπλοκ στη διεπαφή κατά την αρχικοποίηση.

:::info Σημειώσεις

Εγκαταστήστε και ενεργοποιήστε το **PluginMaker**. Από **Πύλη → Πρόσθετα → Προσθήκη προσθέτου** δημιουργήστε τον σκελετό του νέου προσθέτου.

![Δημιουργία προσθέτου με το PluginMaker](create_plugin.png)

Σφάλματα μορφής, όπως κενό ή ήδη χρησιμοποιημένο όνομα, εμφανίζονται ακριβώς πάνω από τη φόρμα χωρίς επαναφόρτωση.

:::

## Επιλογή του τύπου προσθήκης

Επί του παρόντος, είναι διαθέσιμοι οι ακόλουθοι τύποι προσθηκών:

| Τύπος                           |                                                                                                                                      Περιγραφή |
| ------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------: |
| `block`                         |                                                                     Προσθήκες που προσθέτουν έναν νέο τύπο μπλοκ για την πύλη. |
| `ssi`                           |                     Προσθήκες (συνήθως μπλοκ) που χρησιμοποιούν συναρτήσεις SSI για την ανάκτηση δεδομένων. |
| `editor`                        |                       Προσθήκες που προσθέτουν ένα πρόγραμμα επεξεργασίας τρίτου μέρους για διαφορετικούς τύπους περιεχομένου. |
| `comment`                       |                                  Προσθήκες που προσθέτουν ένα γραφικό στοιχείο σχολίων τρίτου μέρους αντί για το ενσωματωμένο. |
| `parser`                        |                                                      Προσθήκες που υλοποιούν τον αναλυτή για το περιεχόμενο σελίδων και μπλοκ. |
| `article`                       |                                              Πρόσθετα για την επεξεργασία του περιεχομένου καρτών άρθρων στην κεντρική σελίδα. |
| `frontpage`                     |                                                                          Πρόσθετα για την αλλαγή της κύριας σελίδας της πύλης. |
| `impex`                         |                                                                    Πρόσθετα για εισαγωγή και εξαγωγή διαφόρων στοιχείων πύλης. |
| `block_options`, `page_options` | Προσθήκες που προσθέτουν πρόσθετες παραμέτρους για την αντίστοιχη οντότητα (μπλοκ ή σελίδα). |
| `icons`                         |                   Προσθήκες που προσθέτουν νέες βιβλιοθήκες εικονιδίων για να αντικαταστήσουν στοιχεία διεπαφής ή για χρήση σε κεφαλίδες μπλοκ |
| `seo`                           |                                                 Πρόσθετα που επηρεάζουν κατά κάποιο τρόπο την ορατότητα του φόρουμ στο δίκτυο. |
| `other`                         |                                                            Προσθήκες που δεν σχετίζονται με καμία από τις παραπάνω κατηγορίες. |
| `games` | Πρόσθετα που συνήθως προσθέτουν ένα μπλοκ παιχνιδιού. |

## Δημιουργία καταλόγου προσθηκών

Δημιουργήστε έναν ξεχωριστό φάκελο για τα αρχεία των προσθηκών σας, μέσα στο `/Sources/LightPortal/Plugins`. Για παράδειγμα, εάν η προσθήκη σας ονομάζεται `HelloWorld`, η δομή του φακέλου θα πρέπει να μοιάζει με αυτό:

```
...(Plugins)
└── HelloWorld/
    ├── langs/
    │   ├── english.php
    │   └── index.php
    ├── index.php
    └── HelloWorld.php
```

Το αρχείο `index.php` μπορεί να αντιγραφεί από φακέλους άλλων προσθηκών. Το αρχείο `HelloWorld.php` περιέχει τη λογική της προσθήκης:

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

    // Άλλα hooks και προσαρμοσμένες μέθοδοι
}

```

## Ρυθμίσεις και μεταφράσεις προσθέτου

Διαβάστε τις ρυθμίσεις από το `$this->context`. Δηλώστε πεδία στο [addSettings](./all-hooks.md#addsettings) και αποθηκεύστε προεπιλογές με `$this->addDefaultValues()`.

Κάθε αρχείο στο `langs/` επιστρέφει πίνακα μεταφράσεων. Η πύλη φορτώνει το `langs/english.php` και αντικαθιστά τις διαθέσιμες τιμές με τη γλώσσα του χρήστη. Ο κατάλογος είναι διαθέσιμος στο `$this->txt`.

Για μορφοποίηση ετικετών ή σημειώσεων υπερκαλύψτε το `getDisplayTexts()`, ξεκινώντας από το `parent::getDisplayTexts()`, και επιστρέψτε τον τροποποιημένο πίνακα. Ένας ξεχωριστός χειριστής χρησιμοποιεί `app(ConfigHandler::class)->get($pluginName)` για τις ρυθμίσεις και `app(LangHandler::class)->get($pluginName)` για τις μεταφράσεις. Οι υπηρεσίες ανήκουν στο `LightPortal\Plugins` και το `$pluginName` είναι το όνομα σε snake_case.

Περάστε τις ρυθμίσεις ή μεταφράσεις ως παραμέτρους της προβολής. Το παράδειγμα Blade χρησιμοποιεί `$pluginTxt` για τις μεταφράσεις.

Δηλώστε αναλυτές περιεχομένου μέσω του [contentTypes](./all-hooks.md#contenttypes) και παρόχους σχολίων μέσω του [commentProviders](./all-hooks.md#commentproviders).

## SSI

Εάν το πρόσθετο χρειάζεται να ανακτήσει δεδομένα χρησιμοποιώντας συναρτήσεις SSI, χρησιμοποιήστε την ενσωματωμένη μέθοδο `getFromSsi(string $function, ...$params)`. Ως παράμετρος `$function` πρέπει να μεταβιβάσετε το όνομα μιας από τις συναρτήσεις που περιέχονται στο αρχείο **SSI.php**, χωρίς πρόθεμα `ssi_`. Για παράδειγμα:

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

## Πρότυπα Blade {#blade-templates}

Το πρόσθετο μπορεί να χρησιμοποιήσει ένα πρότυπο σε σύνταξη Blade. Ακολουθεί ένα παράδειγμα.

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

**Οδηγίες**

1. Δημιουργήστε τον υποκατάλογο `views` στον κατάλογο του προσθέτου αν δεν υπάρχει.
2. Ορίστε τη μετάφραση `title` στο `langs/english.php`.
3. Δημιουργήστε το `views/default.blade.php` με το παρακάτω περιεχόμενο.

```blade
<div class="some-class-{{ $id }}">
    {{ $pluginTxt['title'] }}
</div>

<style>
/* Ο δικός σας κώδικας CSS */
</style>

<script>
// Ο δικός σας κώδικας JavaScript
</script>
```

## Composer

Η προσθήκη σας μπορεί να χρησιμοποιεί βιβλιοθήκες τρίτων που έχουν εγκατασταθεί μέσω του Composer. Βεβαιωθείτε ότι το αρχείο `composer.json`, το οποίο περιέχει τις απαραίτητες εξαρτήσεις, βρίσκεται στον κατάλογο των προσθηκών. Πριν δημοσιεύσετε την προσθήκη, ανοίξτε τον κατάλογο της προσθήκης στη γραμμή εντολών και εκτελέστε την εντολή: `composer install --no-dev -o`. Μετά από αυτό, ολόκληρο το περιεχόμενο του καταλόγου πρόσθετων μπορεί να συσκευαστεί ως ξεχωριστή τροποποίηση για SMF (για παράδειγμα, δείτε το πακέτο **PluginMaker**).

Για παράδειγμα:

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
