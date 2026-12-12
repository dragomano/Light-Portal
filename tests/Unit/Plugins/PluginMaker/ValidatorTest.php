<?php

declare(strict_types=1);

use Bugo\Compat\Lang;
use LightPortal\Database\PortalSqlInterface;
use LightPortal\Events\EventDispatcherInterface;
use LightPortal\Plugins\LangHandler;
use LightPortal\Plugins\PluginMaker\Validator;
use Tests\AppMockRegistry;
use Tests\ReflectionAccessor;

beforeEach(function () {
    $this->validator = new Validator(
        mock(PortalSqlInterface::class),
        mock(EventDispatcherInterface::class)
    );
    $this->accessor = new ReflectionAccessor($this->validator);

    Lang::$txt['lp_post_error_no_name'] ??= 'The <strong>name</strong> field was not filled out. It is required.';
    $catalog = mock(LangHandler::class);
    $catalog->shouldReceive('get')->with('plugin_maker')->andReturn([
        'no_name'        => 'Plugin message for an empty name',
        'no_unique_name' => 'A plugin with this name already exists!',
    ]);
    AppMockRegistry::set(LangHandler::class, $catalog);
});

describe('handleErrors', function () {
    it('prefers the core error message when it exists', function () {
        $this->accessor->setProperty('errors', ['no_name']);

        $this->accessor->callMethod('handleErrors');

        expect($this->validator->getErrorMessages())->toBe([Lang::$txt['lp_post_error_no_name']]);
    });

    it('falls back to the plugin lang when the core key is missing', function () {
        $this->accessor->setProperty('errors', ['no_unique_name']);

        $this->accessor->callMethod('handleErrors');

        expect($this->validator->getErrorMessages())->toBe(['A plugin with this name already exists!']);
    });

    it('uses the raw error key as the last resort', function () {
        $this->accessor->setProperty('errors', ['unknown_error']);

        $this->accessor->callMethod('handleErrors');

        expect($this->validator->getErrorMessages())->toBe(['unknown_error']);
    });

    it('sets nothing when there are no errors', function () {
        $this->accessor->callMethod('handleErrors');

        expect($this->validator->getErrorMessages())->toBe([]);
    });
});
