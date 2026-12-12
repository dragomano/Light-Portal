<?php

declare(strict_types=1);

use Bugo\Compat\Config;
use LightPortal\Assets\AssetHandler;
use LightPortal\Enums\PortalHook;
use LightPortal\Events\EventManager;
use LightPortal\Plugins\Event;
use LightPortal\Plugins\LangHandler;
use LightPortal\Plugins\Plugin;
use LightPortal\Plugins\PluginHandler;
use Tests\AppMockRegistry;

class TestPluginHandlerContainer
{
    public array $registered = [];

    public function __construct(private array $services = []) {}

    public function has(string $id): bool
    {
        return isset($this->services[$id]);
    }

    public function get(string $id): mixed
    {
        return $this->services[$id] ?? null;
    }

    public function set(string $id, mixed $service): void
    {
        $this->services[$id] = $service;
        AppMockRegistry::set($id, $service);
    }

    public function add(string $id): static
    {
        $this->registered[] = $id;

        return $this;
    }

    public function addTag(string $tag): static
    {
        return $this;
    }
}

class TestHandlerPlugin extends Plugin
{
    public function prepareAssets(Event $e): void
    {
        $GLOBALS['prepare_assets_calls'] = ($GLOBALS['prepare_assets_calls'] ?? 0) + 1;

        $e->args->builder->scripts()->add('script.js');
    }
}

beforeEach(function () {
    $GLOBALS['prepare_assets_calls'] = 0;

    Config::$boardurl = 'https://example.com';

    $this->plugin = new TestHandlerPlugin();

    $this->manager = mock(EventManager::class);
    $this->assetHandler = mock(AssetHandler::class);
    $this->langHandler = mock(LangHandler::class);

    $this->assetHandler->shouldReceive('minify')->byDefault();
    $this->assetHandler->shouldReceive('prepare')->byDefault();

    $this->manager->shouldReceive('getAll')->andReturn([])->byDefault();
});

afterEach(function () {
    unset($GLOBALS['prepare_assets_calls']);
});

it('does nothing when no plugins are enabled', function () {
    Config::$modSettings['lp_enabled_plugins'] = '';

    $container = new TestPluginHandlerContainer();
    AppMockRegistry::set('', $container);

    $this->assetHandler->shouldNotReceive('handle');
    $this->langHandler->shouldNotReceive('load');

    new PluginHandler($this->manager, $this->assetHandler, $this->langHandler);

    expect(PluginHandler::getLoadedPlugins())->toBe([])
        ->and(PluginHandler::getLoadedPlugin('test_handler_plugin'))->toBeNull()
        ->and($container->registered)->toBeEmpty();
});

it('loads enabled plugins and their assets', function () {
    Config::$modSettings['lp_enabled_plugins'] = 'HelloPortal';

    $listenerClass = 'LightPortal\Plugins\HelloPortal\HelloPortal';

    $expectedAssets = [
        'scripts' => ['test_handler_plugin' => [
            'https://example.com/Sources/LightPortal/Plugins/TestHandlerPlugin/script.js',
        ]],
    ];

    $this->assetHandler->shouldReceive('handle')
        ->once()
        ->with(Mockery::on(
            fn($path) => str_ends_with($path, 'Plugins' . DIRECTORY_SEPARATOR . 'HelloPortal' . DIRECTORY_SEPARATOR)
        ), 'HelloPortal');
    $this->langHandler->shouldReceive('load')->once()->with(Mockery::type('string'), 'hello_portal')->andReturn([]);

    $this->assetHandler->shouldReceive('prepare')
        ->once()
        ->with(Mockery::on(fn($assets) => $assets['scripts'] === $expectedAssets['scripts']));

    $this->manager->shouldReceive('getAll')
        ->with(PortalHook::prepareAssets->name)
        ->andReturn([$this->plugin]);

    $this->manager->shouldReceive('addHookListener')->once()->with($this->plugin);

    $container = new TestPluginHandlerContainer([
        'plugins' => [$this->plugin],
    ]);
    AppMockRegistry::set('', $container);
    AppMockRegistry::set($listenerClass, $this->plugin);

    $handler = new PluginHandler($this->manager, $this->assetHandler, $this->langHandler);

    expect($container->registered)->toBe([$listenerClass])
        ->and($GLOBALS['prepare_assets_calls'])->toBe(1)
        ->and(PluginHandler::getLoadedPlugin('test_handler_plugin'))->toBe($this->plugin)
        ->and(PluginHandler::getLoadedPlugins()['test_handler_plugin']['name'])->toBe('TestHandlerPlugin')
        ->and($handler->getManager())->toBe($this->manager);
});

it('skips already registered plugins', function () {
    Config::$modSettings['lp_enabled_plugins'] = 'HelloPortal';

    $listenerClass = 'LightPortal\Plugins\HelloPortal\HelloPortal';

    $container = new TestPluginHandlerContainer([
        $listenerClass => $this->plugin,
    ]);
    AppMockRegistry::set('', $container);

    $this->assetHandler->shouldNotReceive('handle');
    $this->langHandler->shouldNotReceive('load');
    $this->manager->shouldNotReceive('addHookListener');

    new PluginHandler($this->manager, $this->assetHandler, $this->langHandler);

    expect($container->registered)->toBeEmpty()
        ->and($GLOBALS['prepare_assets_calls'])->toBe(0);
});
