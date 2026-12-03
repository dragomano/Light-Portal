<?php

declare(strict_types=1);

use Bugo\Compat\User;
use LightPortal\Plugins\LangHandler;

it('loads the current language and caches the plugin catalog by name', function () {
    $directory = __DIR__ . '/../../../src/Sources/LightPortal/Plugins/Markdown/';

    User::$me->language = 'russian';

    $catalogs = new LangHandler();
    $catalog  = $catalogs->load($directory, 'markdown');

    expect($catalog['title'])->toBe('Markdown')
        ->and($catalogs->get('markdown'))->toBe($catalog)
        ->and($catalogs->getForDisplay('markdown'))->toBe($catalog)
        ->and($catalogs->get('unknown'))->toBe([]);

    User::$me->language = 'english';

    expect($catalogs->load($directory, 'markdown'))->toBe($catalog);
});
