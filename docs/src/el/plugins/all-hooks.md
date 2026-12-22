---
description: Λίστα με όλα τα διαθέσιμα άγκιστρα πύλης
order: 4
---

# Άγκιστρα πύλης

Υλοποιήστε μέθοδο με το όνομα του hook στην κλάση του προσθέτου. Για πρόσβαση στο `$e->args` δηλώστε παράμετρο `LightPortal\Plugins\Event`. Η πύλη χρησιμοποιεί τροποποιημένα δεδομένα, παραγόμενη σήμανση ή ενέργειες όπως η καταχώριση πόρων. Οι μέθοδοι επιστρέφουν `void`.

Τα παραδείγματα προέρχονται από ενσωματωμένα πρόσθετα. Το `...` δείχνει γραμμές που παραλείφθηκαν.

## Βασικοί άγκιστρα

### init

Αρχικοποιήστε το πρόσθετο μετά τη φόρτωση του θέματος. Καταχωρίστε hooks του SMF με `applyHook()`. Μπορείτε να φορτώσετε πόρους ή να ετοιμάσετε το περιβάλλον του αιτήματος.

```php
use Bugo\Compat\User;
use LightPortal\Enums\ForumHook;

// Μέσα στην κλάση του προσθέτου BlogMode.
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

Αντιστοιχίστε στο `$e->args->types` το όνομα σε snake_case με μια ετικέτα. Η λίστα χρησιμοποιείται στο μενού δημιουργίας σελίδων. Ο επεξεργαστής μπλοκ ενεργοποιεί από προεπιλογή το πεδίο περιεχομένου για τους τύπους της λίστας. Η επιλογή μπλοκ εμφανίζει ενεργά πρόσθετα με μετάφραση `title`. Ένα πρόσθετο μπορεί να ορίσει `content` μέσω [prepareBlockParams](#prepareblockparams).

Για παράδειγμα, το πρόσθετο Markdown δηλώνει τον τύπο `markdown` με την ετικέτα `Markdown`.

```php
// Μέσα στην κλάση του προσθέτου Markdown.
public function contentTypes(Event $e): void
{
    $e->args->types[$this->name] = 'Markdown';
}
```

### parseContent

Επεξεργαστείτε το περιεχόμενο μιας σελίδας ή ενός μπλοκ ανάλογα με τον τύπο του. Διαβάστε τον τύπο από το `$e->args->type` και γράψτε το αποτέλεσμα στο `$e->args->content`. Η `Content::parse()` επιστρέφει απλό κείμενο ή σήμανση. Οι χειριστές μπορούν να αποδώσουν μια προσαρμοσμένη μορφή, να μετασχηματίσουν το κείμενο ή να καλέσουν έναν ενσωματωμένο αναλυτή. Το Markdown αποδίδει τη δική του μορφή και το AdsBlock χρησιμοποιεί τον ενσωματωμένο αποκωδικοποιητή HTML.

Η `Content::parse()` χειρίζεται απευθείας BBCode, HTML και PHP. Για τους άλλους τύπους καλούνται οι χειριστές του προσθέτου με όνομα σε snake_case που αντιστοιχεί στον τύπο, καθώς και οι ακροατές `BLOCK_OPTIONS` για αυτό το hook. Ένα πρόσθετο μπλοκ μπορεί να χειρίζεται τον δικό του τύπο ανεξάρτητα από τις μορφές σελίδας που δηλώνονται μέσω του [contentTypes](#contenttypes).

Η πύλη επεξεργάζεται περιεχόμενο και για την προεπισκόπηση σελίδων και μπλοκ, τις κάρτες άρθρων, τα αποσπάσματα αναζήτησης και την εξαγωγή εικόνων. Έτσι, το hook μπορεί να εκτελεστεί περισσότερες από μία φορές για το ίδιο περιεχόμενο σε ένα αίτημα.

```php
use LightPortal\Utils\Content;

// Μέσα στην κλάση του προσθέτου AdsBlock.
public function parseContent(Event $e): void
{
    $e->args->content = Content::parse($e->args->content, 'html');
}
```

### prepareContent

Παράγετε περιεχόμενο αν το πεδίο του μπλοκ είναι κενό. Το `Content::prepare()` συλλέγει την έξοδο και στην προεπισκόπηση. Η εκδήλωση παρέχει `id`, `type`, `cacheTime` (μηδέν στην προεπισκόπηση) και `Params` στο `$e->args->parameters`. Χρησιμοποιήστε `$e->args->parameters->get('key', $default)` ή πρόσβαση πίνακα. Το UserInfo χρησιμοποιεί [`HasView`](./create-new.md#blade-templates).

```php
use Bugo\Compat\User;

// Μέσα στην κλάση του προσθέτου UserInfo.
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

Ρυθμίστε τον επεξεργαστή καθώς η πύλη προετοιμάζει τη φόρμα του μπλοκ ή της σελίδας. Τα δεδομένα της φόρμας είναι διαθέσιμα στο `$e->args->object`. Ένα `Editor` δηλώνει τύπους με `getSupportedContentTypes()` και αντιστοιχεί σε `object['type']` ή `object['options']['content']`. Προτιμάται ο συμβατός επεξεργαστής με τους λιγότερους τύπους, σε ισοπαλία ο πρώτος καταχωρισμένος. Αν δεν υπάρχει συμβατό `servesContent()`, καλούνται οι ακροατές χωρίς τη μέθοδο. Το παράδειγμα δείχνει πώς το EasyMarkdownEditor φορτώνει τους πόρους του πριν αρχικοποιήσει τον επεξεργαστή.

```php
use Bugo\Compat\Lang;
use LightPortal\Assets\ExternalCss;
use LightPortal\Assets\ExternalJs;

// Μέσα στην κλάση του προσθέτου EasyMarkdownEditor.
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

Το Light Portal καλεί αυτό το hook μέσω του `PreCssOutput` πριν εμφανίσει το SMF τους συνδέσμους των φύλλων στυλ. Προσθέστε τις διευθύνσεις URL στον κοινό πίνακα `$e->args->styles` για προφόρτωση. Αφού εκτελεστούν οι χειριστές, η πύλη εξάγει `<link rel="preload" as="style">` για κάθε διεύθυνση URL και ενεργοποιεί τον σύνδεσμο ως φύλλο στυλ όταν φορτωθεί. Το παράδειγμα προέρχεται από το LineAwesomeIcons.

```php
// Μέσα στην κλάση του προσθέτου LineAwesomeIcons.
public function preloadStyles(Event $e): void
{
    $e->args->styles[] = 'https://cdn.jsdelivr.net/npm/line-awesome@1/dist/line-awesome/css/line-awesome.min.css';
}
```

Οι χειριστές μπορούν επίσης να εξάγουν σήμανση όπως `<link>`, `<style>` ή `<script>` απευθείας στην κεφαλή της σελίδας.

### addLayerAbove

Παράγετε σήμανση στο πάνω μισό του `lp_custom` με `addLayerAbove(): void` ή καλέστε μηχανή απόδοσης. Το hook αφορά ενεργά πρόσθετα. Το AdsBlock επιλέγει θέση βάσει σελίδας, ενότητας ή θέματος.

### addLayerBelow

Παράγετε σήμανση στο κάτω μισό του `lp_custom`. Ενεργό πρόσθετο με [`HasView`](./create-new.md#blade-templates) μπορεί να εμφανίσει την προεπιλεγμένη προβολή.

```php
// Μέσα στην κλάση του προσθέτου Dragula.
public function addLayerBelow(): void
{
    if (! $this->canDrag())
        return;

    echo $this->view();
}
```

## Εργαστείτε με μπλοκ

### prepareBlockParams

Ορίστε προεπιλογές στο `$e->args->params` όπως το ArticleList. Ο τύπος είναι στο `$e->args->type`. Καλείται το αντίστοιχο πρόσθετο και οι ακροατές `BLOCK_OPTIONS`. Κοινές επιλογές, όπως στο HidingBlocks, μπαίνουν στο `$e->args->baseParams`. Το `params` έχει προτεραιότητα.

```php
// Μέσα στην κλάση του προσθέτου ArticleList.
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

Στο πρόσθετο μπλοκ, ορίστε τα φίλτρα PHP για τις υποβληθείσες επιλογές στο `$e->args->params`. Χρησιμοποιήστε τα αντίστοιχα κλειδιά του [prepareBlockParams](#prepareblockparams). Ένα πρόσθετο `BLOCK_OPTIONS` μπορεί να καταχωρίσει φίλτρα για κοινές επιλογές στο `$e->args->baseParams`, όπου βρίσκονται και τα ενσωματωμένα φίλτρα. Ο μηχανισμός επικύρωσης συγχωνεύει τους δύο πίνακες με προτεραιότητα στο `params` και εφαρμόζει τα φίλτρα κατά την αποθήκευση και την προεπισκόπηση.

```php
// Μέσα στην κλάση του προσθέτου ArticleList.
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

Ελέγξτε τα φιλτραρισμένα `$e->args->data`, μαζί με `data['options']`, για αποθήκευση και προεπισκόπηση. Πρώτα ελέγξτε τύπο ή πεδία, γιατί το hook αφορά όλα τα μπλοκ. Βάλτε κλειδιά στο `$e->args->errors` και μηνύματα στο `$e->args->errorMessages`. Αλλιώς χρησιμοποιείται `lp_post_error_<key>`.

```php
// Μέσα στην κλάση του προσθέτου AdsBlock.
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

Προσθέστε χειριστήρια με κλάσεις πεδίων. Ο τύπος και οι επιλογές είναι στα `$e->args->type` και `$e->args->options`.

```php
use LightPortal\Enums\Tab;
use LightPortal\UI\Fields\CheckboxField;
use LightPortal\UI\Fields\RadioField;
use LightPortal\Utils\Str;

// Μέσα στην κλάση του προσθέτου ArticleList.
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

Το hook καλείται μετά την εισαγωγή ή την ενημέρωση της εγγραφής του μπλοκ και πριν αποθηκευτούν οι μεταφράσεις και οι επιλογές του. Το `$e->args->item` είναι το ID του μπλοκ. Αλλαγές στο `$e->args->data` μπορούν να επηρεάσουν τις υπόλοιπες εγγραφές. Το αποθετήριο έχει ήδη γράψει τη βασική εγγραφή του μπλοκ.

### onBlockRemoving

Καθαρίστε δεδομένα πριν διαγραφούν μπλοκ. Τα ID είναι στο `$e->args->items`. Το SimpleChat τα χρησιμοποιεί για διαγραφή μηνυμάτων.

```php
// Μέσα στην κλάση του προσθέτου SimpleChat.
public function onBlockRemoving(Event $e): void
{
    $delete = $this->sql->delete('lp_simple_chat_messages')
        ->where(['block_id' => $e->args->items]);

    $this->sql->execute($delete);
}
```

## Εργαστείτε με σελίδες

### preparePageParams

Προσθέστε προεπιλογές σελίδας στο `$e->args->params` όταν προετοιμάζεται η φόρμα. Χρησιμοποιήστε τα δικά σας κλειδιά στον κοινό πίνακα, ώστε άλλα πρόσθετα σελίδας να μπορούν να καταχωρίσουν τις προεπιλογές τους. Αν οι τιμές εξαρτώνται από τον τύπο περιεχομένου της σελίδας, χρησιμοποιήστε το `$e->args->type`.

```php
// Μέσα στην κλάση του προσθέτου ExtendedMetaTags.
public function preparePageParams(Event $e): void
{
    $e->args->params['meta_robots'] = '';
    $e->args->params['meta_rating'] = '';
}
```

### validatePageParams

Καταχωρίστε φίλτρα PHP για τα δικά σας κλειδιά στον κοινό πίνακα `$e->args->params`. Αν τα φίλτρα εξαρτώνται από τον τρέχοντα τύπο περιεχομένου, διαβάστε τον από το `$e->args->type`. Ο μηχανισμός επικύρωσης εφαρμόζει τα φίλτρα στις υποβληθείσες επιλογές κατά την αποθήκευση και την προεπισκόπηση.

```php
// Μέσα στην κλάση του προσθέτου ExtendedMetaTags.
public function validatePageParams(Event $e): void
{
    $e->args->params['meta_robots'] = FILTER_DEFAULT;
    $e->args->params['meta_rating'] = FILTER_DEFAULT;
}
```

### findPageErrors

Ελέγξτε το φιλτραρισμένο `$e->args->data` κατά την αποθήκευση και προεπισκόπηση. Ελέγξτε και σχετικά στοιχεία, όπως μεταφορτώσεις ImageUpload. Δηλώστε σφάλματα μέσω `$e->args->errors` και `$e->args->errorMessages` όπως στο [findBlockErrors](#findblockerrors).

### preparePageFields

Προσθέστε χειριστήρια σε ένα `Tab` με κλάσεις πεδίων. Τύπος και επιλογές στα `$e->args->type` και `$e->args->options`. Χρησιμοποιήστε το περιβάλλον σελίδας για δική σας σήμανση. Το ExtendedMetaTags προσθέτει `meta_robots` και `meta_rating` στην καρτέλα SEO.

```php
use LightPortal\Enums\Tab;
use LightPortal\UI\Fields\VirtualSelectField;

// Μέσα στην κλάση του προσθέτου ExtendedMetaTags.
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

Το hook καλείται μετά την εισαγωγή ή την ενημέρωση της εγγραφής της σελίδας και πριν αποθηκευτούν οι μεταφράσεις, οι επιλογές και οι ετικέτες της. Το `$e->args->item` περιέχει το ID της σελίδας, ακόμα και στην πρώτη αποθήκευση. Μπορείτε να τροποποιήσετε το `$e->args->data`. Το ImageUpload χρησιμοποιεί το νέο ID για να αποθηκεύσει συνημμένα και ενημερώνει τις επιλογές της σελίδας. Το IndexNow χρησιμοποιεί το hook για να ειδοποιήσει τις μηχανές αναζήτησης για τις κατάλληλες σελίδες.

### onCustomPageImport

Προσαρμόστε τις σελίδες πριν εισαχθούν κατά τη μετεγκατάσταση από βάση δεδομένων. Ενημερώστε το `$e->args->items` ή δώστε επιλογές και σχόλια μέσω των `$e->args->params` και `$e->args->comments`. Το hook εκτελείται κατά την εισαγωγή σελίδων από τη βάση, οπότε ελέγξτε την ενεργή υποενέργεια εισαγωγής προτού επεξεργαστείτε δεδομένα μιας συγκεκριμένης μετεγκατάστασης. Το TinyPortalMigration ελέγχει το `import_from_tp` και επαναφέρει τις επιλογές και τα σχόλια των σελίδων.

```php
// Μέσα στην κλάση του προσθέτου TinyPortalMigration.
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

Καθαρίστε δεδομένα πριν την οριστική διαγραφή. Το `$e->args->items` περιέχει τα ID που μπορεί να διαγράψει ο χρήστης. Το ImageUpload διαγράφει τα σχετικά συνημμένα.

```php
use Bugo\Compat\Attachment;
use Laminas\Db\Sql\Predicate\Expression;

// Μέσα στην κλάση του προσθέτου ImageUpload.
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

Προετοιμάστε τα δεδομένα της σελίδας για δημόσια προβολή ή για τη φόρμα επεξεργασίας του διαχειριστή. Το `PageRepository::prepareData()` έχει ήδη ορίσει τα `can_view` και `can_edit` όταν εκτελείται το hook. Στα δημόσια αιτήματα η ενέργεια σελίδας ελέγχει την πρόσβαση μετά το hook. Αλλάξτε το `$e->args->data` ή χρησιμοποιήστε το για αιτήματα που αφορούν τη συγκεκριμένη σελίδα. Το FavoritePages διαβάζει το ID της σελίδας για να την προσθέσει στα αγαπημένα ή να την αφαιρέσει από αυτά. Το `$e->args->isAuthor` δείχνει αν ο τρέχων χρήστης έγραψε τη σελίδα.

```php
// Μέσα στην κλάση του προσθέτου FavoritePages.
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

Εμφανίστε σήμανση στο άρθρο πριν από το σώμα. Δεν υπάρχουν παράμετροι σελίδας. Χρησιμοποιήστε `Utils::$context['lp_page']`.

### afterPageContent

Εμφανίστε σήμανση στο άρθρο αμέσως μετά το σώμα. Δεν υπάρχουν παράμετροι σελίδας. Τα FavoritePages και Reactions χρησιμοποιούν `Utils::$context['lp_page']`.

### commentProviders

Καταχωρίστε πάροχο στο `$e->args->providers` για **Εμφάνιση σχολίων σελίδας**. Κλειδί είναι το αποθηκευμένο αναγνωριστικό, τιμή η ετικέτα. Το αναγνωριστικό μπορεί να διαφέρει από το όνομα του προσθέτου. Το TelegramComments χρησιμοποιεί `telegram` στο [comments](#comments).

```php
// Μέσα στην κλάση του προσθέτου TelegramComments.
public function commentProviders(Event $e): void
{
    $e->args->providers['telegram'] = 'Telegram';
}
```

### comments

Η πύλη καλεί αυτό το hook σε σελίδες που επιτρέπουν σχόλια, όταν έχει ενεργοποιηθεί σύστημα σχολίων. Συγκρίνετε την επιλεγμένη τιμή με το κλειδί που καταχωρίσατε στο [commentProviders](#commentproviders) και εκχωρήστε το HTML του παρόχου στο `$e->args->html`. Η σελίδα περνά αυτό το HTML στο τμήμα προτύπου σχολίων για εμφάνιση. Αν η τιμή παραμείνει `null`, χρησιμοποιείται το ενσωματωμένο API σχολίων. Το TelegramComments ελέγχει επίσης αν έχει οριστεί το ID του ιστοτόπου πριν δώσει τη σήμανση του widget.

```php
use LightPortal\Utils\Setting;

// Μέσα στην κλάση του προσθέτου TelegramComments.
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

Προσθέστε τα κουμπιά που έχουν αποδοθεί στο `$e->args->buttons` όταν το ενσωματωμένο API σχολίων προετοιμάζει ένα σχόλιο για την απόκριση. Τα δεδομένα του σχολίου βρίσκονται στον πίνακα μόνο για ανάγνωση `$e->args->comment`. Ο πελάτης λαμβάνει το HTML στο πεδίο `extra_buttons` του σχολίου.

```php
use Bugo\Compat\User;
use Bugo\Compat\Utils;

// Μέσα στην κλάση του προσθέτου Reactions.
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

## Εργαστείτε με πρόσθετα

### addSettings

Δηλώστε πεδία στο `$e->args->settings[$this->name]`. Η οθόνη φορτώνει και τα ανενεργά εγκατεστημένα πρόσθετα. Προετοιμάστε αν χρειάζεται τη διεπαφή ή την αποθήκευση.

Για παράδειγμα, το TelegramComments χρησιμοποιεί το `SettingsFactory` για πεδία κειμένου, ακέραιου αριθμού και χρώματος, πλαίσια ελέγχου και λίστες μονής και πολλαπλής επιλογής.

```php
use LightPortal\Plugins\SettingsFactory;
use LightPortal\Utils\Str;

// Μέσα στην κλάση του προσθέτου TelegramComments.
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

Τροποποιήστε τις φιλτραρισμένες ρυθμίσεις του προσθέτου που αποθηκεύεται. Το `$e->args->settings` είναι επίπεδος πίνακας με τα κλειδιά και τις τιμές που υποβλήθηκαν, τον οποίο η πύλη αποθηκεύει μετά το hook. Η οθόνη προσθέτων καλεί το hook για όλα τα εγκατεστημένα πρόσθετα. Ελέγξτε το `plugin_name` του αιτήματος ή μια ρύθμιση μοναδική στο πρόσθετό σας πριν αλλάξετε τιμές ή εκτελέσετε άλλες ενέργειες. Το DiceBear καθαρίζει την κρυφή μνήμη του και το MainMenu δημιουργεί πρόσθετες ρυθμίσεις από το αίτημα.

```php
// Μέσα στην κλάση του προσθέτου DiceBear.
public function saveSettings(Event $e): void
{
    if (isset($e->args->settings['replace_missing_avatars'])) {
        $this->cache()->flush();
    }
}
```

### prepareAssets

Δηλώστε τα αρχεία που θα δημοσιεύσει ο μηχανισμός φόρτωσης προσθέτων στο προεπιλεγμένο θέμα. Κάθε ακροατής παίρνει δικό του `AssetBuilder` στο `$e->args->builder`. Τα `add()` και `addMultiple()` δηλώνουν λήψεις, το `addBundled()` ενσωματωμένα αρχεία. Τα αντίγραφα ανανεώνονται όταν αλλάζουν μέγεθος ή ημερομηνία στα `scripts/light_portal/<plugin_name>`, `css/light_portal/<plugin_name>` και `images/light_portal/<plugin_name>` του προεπιλεγμένου θέματος. Το όνομα είναι σε snake_case. Το

Το ChessBoard δηλώνει σενάρια, ένα φύλλο στυλ και εικόνες. Φορτώστε στο κατάλληλο hook, όπως το Chart με `Theme::loadJavaScriptFile()` στο `prepareContent()`. Τα `style.css` και `script.js` στη ρίζα ενεργών προσθέτων ομαδοποιούνται χωριστά.

```php
// Μέσα στην κλάση του προσθέτου ChessBoard.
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

## Εργαστείτε με άρθρα

### frontModes

Καταχωρίστε υπηρεσία άρθρων στο `$e->args->modes` και στον περιέκτη πριν την ανάκτησή της από το `FrontPage`. Ορίστε `$e->args->currentMode` για το αίτημα. Ο επιλογέας ρυθμίσεων δημιουργείται χωριστά από τις ενσωματωμένες λειτουργίες. Το παράδειγμα ακολουθεί το SiteList. Το BlogMode επιλέγει τη λειτουργία μόνο στη δράση ιστολογίου.

```php
use function LightPortal\app;

// Μέσα στην κλάση του προσθέτου SiteList.
public function frontModes(Event $e): void
{
    $e->args->modes[$this->mode] = SiteArticle::class;

    app()->add(SiteArticle::class);

    $e->args->currentMode = $this->mode;
}
```

### frontLayouts

Προετοιμάστε την αρχική σελίδα λίγο πριν το `FrontPage` αποδώσει την επιλεγμένη διάταξη. Οι χειριστές μπορούν να αντικαταστήσουν το `$e->args->renderer`, να αλλάξουν το `$e->args->layout` ή να ενημερώσουν το `$e->args->params`. Μπορούν επίσης να ενημερώσουν την κατάσταση της σελίδας χωρίς το συμβάν. Το MainMenu αλλάζει την ετικέτα της διαδρομής πλοήγησης πριν από την απόδοση, ενώ τα LatteLayouts και TwigLayouts επιλέγουν μηχανή απόδοσης.

```php
// Μέσα στην κλάση του προσθέτου LatteLayouts.
public function frontLayouts(Event $e): void
{
    if (! str_contains($e->args->layout, $this->extension))
        return;

    $e->args->renderer = new LatteRenderer();
}
```

### layoutExtensions

Καταχωρίστε επεκτάσεις για `portal_layouts`. Συνδέστε τη μηχανή μέσω [frontLayouts](#frontlayouts). Το LatteLayouts χρησιμοποιεί `$this->extension` με `'.latte'` και στα δύο hooks.

```php
// Μέσα στην κλάση του προσθέτου LatteLayouts.
public function layoutExtensions(Event $e): void
{
    $e->args->extensions[] = $this->extension;
}
```

### frontAssets

Προετοιμάστε τους πόρους και τις κάρτες της αρχικής σελίδας αφού το `FrontPage::prepareArticles()` συμπληρώσει το `Utils::$context['lp_frontpage_articles']`. Το hook δεν δέχεται ορίσματα άρθρων. Χρησιμοποιήστε το περιβάλλον για να ενημερώσετε τις κάρτες ή να φορτώσετε πόρους. Για παράδειγμα, το Dragula φορτώνει το Datastar για να επιτρέψει τη μετακίνηση των καρτών με σύρσιμο.

```php
use LightPortal\Assets\ExternalJs;

// Μέσα στην κλάση του προσθέτου Dragula.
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

Για να τροποποιήσετε μια κάρτα, γράψτε την ξανά στο `Utils::$context['lp_frontpage_articles'][$id]`. Το Disqus φορτώνει πόρους και ενημερώνει τις κάρτες. Το FacebookComments προσθέτει σήμανση για τον αριθμό των σχολίων και το TopicRatingBar προσθέτει αξιολογήσεις που υπάρχουν ήδη στα δεδομένα του άρθρου. Το τυπικό υποσέλιδο της κάρτας εμφανίζει την HTML που προστίθεται στο `['replies']['after']` όταν είναι ενεργοποιημένες οι λεπτομέρειες προβολών και σχολίων.

### frontTopics

Προσαρμόστε το ερώτημα με `$e->args->columns`, `joins`, `params`, `wheres` και `orders`. Οι συναρτήσεις σύνδεσης λαμβάνουν αντικείμενο select. Συνδέσεις και φίλτρα ισχύουν και στην καταμέτρηση. Ψευδώνυμο `t`. Το Το TopicRatingBar προσθέτει εδώ μια σύνδεση και διαβάζει τη γραμμή που προκύπτει στο [frontTopicsRow](#fronttopicsrow).

```php
use Laminas\Db\Sql\Select;

// Μέσα στην κλάση του προσθέτου TopicRatingBar.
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

Προσαρμόστε την κάρτα θέματος πριν την προσθέσει η πύλη στη λίστα άρθρων. Το `$e->args->articles` περιέχει μόνο την τρέχουσα κάρτα με κλειδί `id_topic`, και το `$e->args->row` περιέχει την αρχική εγγραφή. Επεξεργαστείτε την κάρτα με το υπάρχον κλειδί της. Για ολόκληρη τη λίστα χρησιμοποιήστε το [frontAssets](#frontassets).

```php
// Μέσα στην κλάση του προσθέτου TopicRatingBar.
public function frontTopicsRow(Event $e): void
{
    $e->args->articles[$e->args->row['id_topic']]['rating'] = empty($e->args->row['total_votes'])
        ? 0 : (number_format($e->args->row['total_value'] / $e->args->row['total_votes']));
}
```

### frontPages

Προσαρμόστε το ερώτημα για τις κάρτες σελίδων. Το συμβάν παρέχει τους ίδιους πίνακες ερωτήματος με το [frontTopics](#fronttopics). Χρησιμοποιήστε το ψευδώνυμο `p` για τον πίνακα σελίδων της πύλης.

### frontPagesRow

Προσαρμόστε την κάρτα σελίδας πριν την προσθέσει η πύλη στη λίστα άρθρων. Όπως στο [frontTopicsRow](#fronttopicsrow), το συμβάν παρέχει μία κάρτα με το υπάρχον κλειδί της, `page_id`, και την αρχική εγγραφή στο `$e->args->row`.

### frontBoards

Προσαρμόστε το ερώτημα για τις κάρτες ενοτήτων. Το συμβάν παρέχει τους ίδιους πίνακες ερωτήματος με το [frontTopics](#fronttopics). Χρησιμοποιήστε το ψευδώνυμο `b` για τον πίνακα ενοτήτων.

```php
// Μέσα στην κλάση του προσθέτου FaBoardIcons.
public function frontBoards(Event $e): void
{
    if (! $this->isBaseModInstalled())
        return;

    $e->args->columns[] = 'b.fabi_icon, b.fabi_color';
}
```

### frontBoardsRow

Προσαρμόστε την κάρτα ενότητας πριν την προσθέσει η πύλη στη λίστα άρθρων. Όπως στο [frontTopicsRow](#fronttopicsrow), το συμβάν παρέχει μία κάρτα με το υπάρχον κλειδί της, `id_board`, και την αρχική εγγραφή στο `$e->args->row`. Το FaBoardIcons χρησιμοποιεί αυτό το hook με δεδομένα που επιλέγει στο [frontBoards](#frontboards).

```php
use Bugo\Compat\Config;
use LightPortal\Utils\Str;

// Μέσα στην κλάση του προσθέτου FaBoardIcons.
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

## Εργαστείτε με εικονίδια

### prepareIconList

Προσαρμόστε τη λίστα επιλογής εικονιδίων πριν φιλτραριστεί με τον όρο αναζήτησης. Προσθέστε εικονίδια στο `$e->args->icons` ή αντικαταστήστε τη λίστα. Μπορείτε επίσης να αλλάξετε το `$e->args->template`, το πρότυπο `sprintf()` για την απόδοση κάθε επιλογής. Το παράδειγμα βασίζεται στο LineAwesomeIcons, που αποθηκεύει προσωρινά τη λίστα του στο `getIconList()`.

```php
// Μέσα στην κλάση του προσθέτου LineAwesomeIcons.
public function prepareIconList(Event $e): void
{
    $laIcons = $this->cache()->remember('all_la_icons', $this->getIconList(...), 30 * 24 * 60 * 60);

    $e->args->icons = array_merge($e->args->icons, $laIcons);
}
```

### prepareIconTemplate

Αλλάξτε τη σήμανση `Icon::parse()` για μη κενό εικονίδιο. Διαβάστε `$e->args->icon` και αλλάξτε `$e->args->template`. Για `Icon::get()` ή `Icon::all()` χρησιμοποιήστε [changeIconSet](#changeiconset).

### changeIconSet

Αντιστοιχίστε εικονίδια με κλάσεις CSS στο `$e->args->set`. Λάβετε σήμανση με `Icon::get()` ή `Icon::all()` από `LightPortal\Utils\Icon`.

```php
// Μέσα στην κλάση του προσθέτου Events.
public function changeIconSet(Event $e): void
{
    $e->args->set['cake']  = 'fas fa-cake-candles';
    $e->args->set['event'] = 'fas fa-calendar-days';
}
```

## Ρυθμίσεις πόρταλ

### extendBasicConfig

Προσθέστε ορισμούς ρυθμίσεων SMF στο `$e->args->configVars` πριν εμφανιστεί ή αποθηκευτεί η φόρμα βασικών ρυθμίσεων. Χρησιμοποιήστε το `tab` για να τοποθετήσετε ένα πεδίο σε καρτέλα της φόρμας. Το BlogMode προσθέτει μέσω αυτού του hook ένα δικαίωμα δημοσίευσης στην καρτέλα δικαιωμάτων.

```php
use Bugo\Compat\Lang;
use LightPortal\Areas\Configs\BasicConfig;

// Μέσα στην κλάση του προσθέτου BlogMode.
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

Δηλώστε ενότητες και υποενότητες κάτω από το Light Portal στο κέντρο διαχείρισης. Το `$e->args->areas` περιέχει τους ορισμούς μενού της πύλης. Για νέα υποενότητα, χρησιμοποιήστε το ίδιο κλειδί εδώ και στο hook της ενότητας που καταχωρίζει τη συνάρτηση για τη ζητούμενη τιμή `sa`. Τα παραδείγματα εισαγωγής παρακάτω χρησιμοποιούν το `import_from_ep`.

```php
use Bugo\Compat\User;
use LightPortal\Utils\Icon;

// Μέσα στην κλάση του προσθέτου EhPortalMigration.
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

Προετοιμάστε την ενότητα μπλοκ πριν καλέσει την επιλεγμένη υποενέργεια. Προσθέστε μια συνάρτηση στο `$e->args->areas` για μια νέα υποενέργεια ή προετοιμάστε σήμανση για την υπάρχουσα ενότητα. Το AdsBlock προσθέτει την κρυφή φόρμα του στο `Utils::$context['insert_after_template']` χωρίς να καταχωρίσει υποενέργεια. Το παράδειγμα καταχωρίζει τον χειριστή εισαγωγής από το EhPortal.

```php
use LightPortal\Database\PortalSqlInterface;
use LightPortal\Utils\ErrorHandlerInterface;

use function LightPortal\app;

// Μέσα στην κλάση του προσθέτου EhPortalMigration.
public function extendBlockAreas(Event $e): void
{
    app()->add(BlockImport::class)
        ->addArguments([PortalSqlInterface::class, ErrorHandlerInterface::class]);

    $e->args->areas[self::AREA] = [app(BlockImport::class), 'main'];
}
```

### extendPageAreas

Καταχωρίστε χειριστή για υποενότητα σελίδων.

```php
use LightPortal\Database\PortalSqlInterface;
use LightPortal\Utils\ErrorHandlerInterface;

use function LightPortal\app;

// Μέσα στην κλάση του προσθέτου EhPortalMigration.
public function extendPageAreas(Event $e): void
{
    app()->add(PageImport::class)
        ->addArguments([PortalSqlInterface::class, ErrorHandlerInterface::class]);

    $e->args->areas[self::AREA] = [app(PageImport::class), 'main'];
}
```

### extendCategoryAreas

Καταχωρίστε χειριστή για υποενότητα κατηγοριών.

```php
use LightPortal\Database\PortalSqlInterface;
use LightPortal\Utils\ErrorHandlerInterface;

use function LightPortal\app;

// Μέσα στην κλάση του προσθέτου EhPortalMigration.
public function extendCategoryAreas(Event $e): void
{
    app()->add(CategoryImport::class)
        ->addArguments([PortalSqlInterface::class, ErrorHandlerInterface::class]);

    $e->args->areas[self::AREA] = [app(CategoryImport::class), 'main'];
}
```

### extendTagAreas

Καταχωρίστε χειριστές υποενοτήτων ετικετών στο `$e->args->areas`. Εμφανίστε τους στο μενού με [extendAdminAreas](#extendadminareas).

### extendPluginAreas

Καταχωρίστε συνάρτηση στο `$e->args->areas` πριν ο ελεγκτής εκτελέσει την υποενέργεια. Το PluginMaker χειρίζεται την καταχώριση `add` του [extendAdminAreas](#extendadminareas).

```php
use LightPortal\Events\EventDispatcherInterface;

use function LightPortal\app;

// Μέσα στην κλάση του προσθέτου PluginMaker.
public function extendPluginAreas(Event $e): void
{
    app()->add(Handler::class)->addArgument(EventDispatcherInterface::class);

    $e->args->areas['add'] = [app(Handler::class), 'add'];
}
```

## Διάφορα

### credits

Αναφέρετε στη σελίδα συντελεστών της πύλης τον δημιουργό του στοιχείου που χρησιμοποιεί το πρόσθετό σας. Αποθηκεύστε την καταχώριση στο `$e->args->links` με κλειδί το όνομα του προσθέτου.

```php
use LightPortal\Enums\License;
use LightPortal\Plugins\CreditsFactory;

// Μέσα στην κλάση του προσθέτου BootstrapIcons.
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

Επεκτείνετε την αναζήτηση συνημμένων SMF για λήψεις. Το `$e->args->attachRequest` περνά ως αναφορά. Διατηρήστε υφιστάμενα αποτελέσματα και δώστε αποτέλεσμα μόνο για συνημμένα του προσθέτου σας.

```php
public function downloadRequest(Event $e): void
{
    if ($e->args->attachRequest['id'] === (int) $this->request()->get('attach')) {
        // Επεξεργασία του συνημμένου.
    }
}
```
