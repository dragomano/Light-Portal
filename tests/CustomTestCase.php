<?php

declare(strict_types=1);

namespace Tests;

use Bugo\Compat\Config;
use Bugo\Compat\Lang;
use Bugo\Compat\Theme;
use Bugo\Compat\User;
use Bugo\Compat\Utils;
use LightPortal\Container;
use LightPortal\Enums\PortalHook;
use LightPortal\Events\EventDispatcherInterface;
use LightPortal\Plugins\ConfigHandler;
use LightPortal\Plugins\LangHandler;
use LightPortal\Repositories\PluginRepositoryInterface;
use Mockery;
use PHPUnit\Framework\TestCase;

class CustomTestCase extends TestCase
{
    protected function setUp(): void
    {
        require_once __DIR__ . '/../src/Sources/LightPortal/functions.php';

        if (isset($GLOBALS['_INITIAL_STATE'])) {
            foreach ($GLOBALS['_INITIAL_STATE'] as $key => $value) {
                $GLOBALS[$key] = $value;
            }
        }

        array_map(fn($u) => new $u(), [
            Config::class,
            Lang::class,
            Theme::class,
            Utils::class,
        ]);

        Utils::$smcFunc['ucfirst'] = 'ucfirst';
        Utils::$smcFunc['strtolower'] = 'strtolower';
        Utils::$smcFunc['htmlspecialchars'] = 'htmlspecialchars';

        User::$me = new User(1);
        User::$me->name = 'TestUser';
        User::$me->language = 'english';
        User::$me->groups = [0];
        User::$me->is_guest = false;
        User::$me->is_admin = false;
        User::$me->permissions = ['manage_boards'];
        User::$me->allowedTo = fn($permission) => false;

        $container = mock(Container::class);
        $container->shouldReceive('get')->andReturnUsing(AppMockRegistry::get(...));
        $container->shouldReceive('has')->andReturnUsing(fn(string $service) => AppMockRegistry::get($service) !== null);
        AppMockRegistry::set('', $container);

        $dispatcher = mock(EventDispatcherInterface::class);
        $dispatcher->shouldReceive('dispatch')->with(PortalHook::contentTypes, Mockery::type('array'))->byDefault();
        AppMockRegistry::set(EventDispatcherInterface::class, $dispatcher);

        $repository = mock(PluginRepositoryInterface::class);
        $repository->shouldReceive('getSettings')->andReturn([]);
        AppMockRegistry::set(ConfigHandler::class, new ConfigHandler($repository));
        AppMockRegistry::set(LangHandler::class, new LangHandler());
    }

    protected function tearDown(): void
    {
        AppMockRegistry::clear();

        Mockery::close();
    }
}
