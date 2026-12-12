<?php

declare(strict_types=1);

use Bugo\Compat\User;
use LightPortal\Plugins\LangHandler;

beforeEach(function () {
    $pluginDir = sys_get_temp_dir() . '/lp_lang_handler_' . uniqid();

    mkdir($pluginDir . '/langs', 0777, true);

    // Non-English langs of real plugins are gitignored (absent in CI), so we use our own files
    file_put_contents($pluginDir . '/langs/english.php', '<?php return ["title" => "Custom Markdown", "allow_unsafe_links" => "Allow unsafe links"];');
    file_put_contents($pluginDir . '/langs/russian.php', '<?php return ["title" => "Markdown"];');

    $this->pluginDir = $pluginDir . '/';
});

afterEach(function () {
    foreach (glob($this->pluginDir . 'langs/*.php') as $file) {
        unlink($file);
    }

    rmdir($this->pluginDir . 'langs');
    rmdir($this->pluginDir);
});

it('loads the current language and caches the plugin catalog by name', function () {
    User::$me->language = 'russian';

    $catalogs = new LangHandler();
    $catalog  = $catalogs->load($this->pluginDir, 'markdown');

    expect($catalog['title'])->toBe('Markdown')
        ->and($catalog['allow_unsafe_links'])->toBe('Allow unsafe links')
        ->and($catalogs->get('markdown'))->toBe($catalog)
        ->and($catalogs->getForDisplay('markdown'))->toBe($catalog)
        ->and($catalogs->get('unknown'))->toBe([]);

    User::$me->language = 'english';

    expect($catalogs->load($this->pluginDir, 'markdown'))->toBe($catalog);
});
