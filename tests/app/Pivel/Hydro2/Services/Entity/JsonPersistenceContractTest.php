<?php

namespace Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Pivel\Hydro2\Attributes\Entity\Entity;
use Pivel\Hydro2\Attributes\Entity\EntityField;
use Pivel\Hydro2\Attributes\Entity\EntityPrimaryKey;
use Pivel\Hydro2\Extensions\Query;
use Pivel\Hydro2\Models\EntityDefinition;
use Pivel\Hydro2\Models\EntityPersistenceProfile;
use Pivel\Hydro2\Services\Entity\JsonPersistenceProvider;

#[CoversClass(JsonPersistenceProvider::class)]
class JsonPersistenceContractTest extends TestCase
{
    private string $directory;
    private string $dataFile;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'hydro2-json-contract-' . bin2hex(random_bytes(8));
        if (!mkdir($this->directory)) {
            $this->fail('Unable to create a temporary persistence directory.');
        }

        $this->dataFile = $this->directory . DIRECTORY_SEPARATOR . 'records.json';
    }

    protected function tearDown(): void
    {
        if (is_file($this->dataFile)) {
            unlink($this->dataFile);
        }
        rmdir($this->directory);
    }

    public function testAutoIncrementAndBasicRepositoryOperations(): void
    {
        $provider = new JsonPersistenceProvider(new EntityPersistenceProfile(
            'contract',
            $this->dataFile,
            JsonPersistenceProvider::class,
        ));
        $definition = new EntityDefinition(PersistenceContractRecord::class);

        $this->assertTrue($provider->CreateCollectionIfNotExists($definition));
        $firstId = $provider->Insert($definition, ['name' => 'first']);
        $secondId = $provider->Insert($definition, ['name' => 'second']);
        $this->assertSame(1, $firstId);
        $this->assertSame(2, $secondId);
        $this->assertSame(2, $provider->Count($definition, null));

        $query = new Query();
        $query->Equal('name', 'second');
        $this->assertSame(1, $provider->Count($definition, $query));

        $deleteQuery = new Query();
        $deleteQuery->Equal('id', $firstId);
        $this->assertSame(1, $provider->Delete($definition, $deleteQuery));
        $rows = $provider->Select($definition, null);
        $this->assertCount(1, $rows);
        $this->assertSame(2, $rows[0]['id']);
        $this->assertSame('second', $rows[0]['name']);
    }
}

#[Entity(CollectionName: 'contract_records')]
class PersistenceContractRecord
{
    #[EntityField(FieldName: 'id', AutoIncrement: true)]
    #[EntityPrimaryKey]
    public int $id;

    #[EntityField(FieldName: 'name')]
    public string $name;
}
