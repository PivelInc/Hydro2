<?php

namespace Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Pivel\Hydro2\Exceptions\Database\HostNotFoundException;
use Pivel\Hydro2\Models\EntityPersistenceProfile;
use Pivel\Hydro2MySql\Services\Entity\MySqlPersistenceProvider;

#[CoversClass(MySqlPersistenceProvider::class)]
class MySqlPersistenceProviderTest extends TestCase
{
    public function testMapsARefusedConnectionToHostNotFound(): void
    {
        if (!extension_loaded('pdo_mysql')) {
            $this->markTestSkipped('The MySQL package requires pdo_mysql.');
        }

        $profile = new EntityPersistenceProfile(
            hostOrPath: '127.0.0.1;port=1',
            persistenceProviderClass: MySqlPersistenceProvider::class,
            username: 'hydro2_test',
            password: '',
            databaseSchema: 'hydro2_test',
        );

        $this->expectException(HostNotFoundException::class);
        (new MySqlPersistenceProvider($profile))->IsProfileValid();
    }
}
