<?php

declare(strict_types=1);

use LightPortal\Plugins\ConfigHandler;
use LightPortal\Repositories\PluginRepositoryInterface;

it('reads plugin settings once and keeps saved values available', function () {
    $repository = mock(PluginRepositoryInterface::class);
    $repository->shouldReceive('getSettings')->once()->andReturn([
        'example' => ['label' => 'Original', 'enabled' => true],
    ]);
    $repository->shouldReceive('changeSettings')->once()->with('example', ['label' => 'Updated']);

    $config = new ConfigHandler($repository);

    expect($config->get('example'))->toBe(['label' => 'Original', 'enabled' => true])
        ->and($config->get('unknown'))->toBe([]);

    $config->save('example', ['label' => 'Updated']);

    expect($config->get('example'))->toBe(['label' => 'Updated', 'enabled' => true]);
});
