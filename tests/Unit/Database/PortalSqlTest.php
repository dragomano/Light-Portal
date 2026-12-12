<?php

declare(strict_types=1);

use Laminas\Db\Adapter\Adapter;
use Laminas\Db\Adapter\Driver\DriverInterface;
use Laminas\Db\Adapter\Exception\InvalidQueryException;
use Laminas\Db\Adapter\Platform\PlatformInterface;
use LightPortal\Database\PortalAdapterFactory;
use LightPortal\Database\PortalAdapterInterface;
use LightPortal\Database\PortalSql;

describe('PortalSql', function () {
    beforeEach(function () {
        $platform = mock(PlatformInterface::class);
        $platform->shouldReceive('getName')->andReturn('SQLite');

        $this->adapter = mock(PortalAdapterInterface::class);
        $this->adapter->shouldReceive('getPrefix')->andReturn('smf_');
        $this->adapter->shouldReceive('getPlatform')->andReturn($platform);
        $this->adapter->shouldReceive('getTitle')->andReturn('SQLite');

        $driver = mock(DriverInterface::class);
        $driver->shouldReceive('getDatabasePlatformName')->andReturn('SQLite');

        $this->adapter->shouldReceive('getDriver')->andReturn($driver);

        $this->sql = new PortalSql($this->adapter);
    });

    it('returns prefix from getPrefix method', function () {
        expect($this->sql->getPrefix())->toBe('smf_');
    });

    it('returns adapter from getAdapter method', function () {
        expect($this->sql->getAdapter())->toBeInstanceOf(PortalAdapterInterface::class);
    });

    it('logs failed SQL using escaping from the configured driver', function () {
        $adapter = PortalAdapterFactory::create([
            'driver'   => 'Pdo_Sqlite',
            'database' => ':memory:',
            'prefix'   => '',
        ]);

        $adapter->query('CREATE TABLE items (id TEXT PRIMARY KEY)', Adapter::QUERY_MODE_EXECUTE);
        $adapter->query('INSERT INTO items (id) VALUES (?), (?)', ["O'Reilly", 'second']);

        $sql          = new PortalSql($adapter);
        $update       = $sql->update('items')->set(['id' => "O'Reilly"])->where(['id' => 'second']);
        $previousLogs = $GLOBALS['log_error_calls'];

        try {
            expect(fn() => $sql->execute($update))->toThrow(InvalidQueryException::class, 'UNIQUE constraint failed');

            $logged = array_slice($GLOBALS['log_error_calls'], count($previousLogs));
            expect($logged)->toHaveCount(1)
                ->and($logged[0]['message'])->toContain("'O''Reilly'");
        } finally {
            $GLOBALS['log_error_calls'] = $previousLogs;
        }
    });
});
