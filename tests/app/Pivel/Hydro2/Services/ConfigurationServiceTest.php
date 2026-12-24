<?php

namespace Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Pivel\Hydro2\Attributes\Entity\Entity;
use Pivel\Hydro2\Models\ConfigurationEntry;
use Pivel\Hydro2\Models\EntityDefinition;
use Pivel\Hydro2\Models\EntityPersistenceProfile;
use Pivel\Hydro2\Services\ConfigurationService;
use Pivel\Hydro2\Services\Entity\EntityRepository;
use Pivel\Hydro2\Services\Entity\IEntityRepository;
use Pivel\Hydro2\Services\Entity\IEntityService;
use Pivel\Hydro2\Services\Entity\JsonPersistenceProvider;
use Pivel\Hydro2\Services\ILoggerService;
use RuntimeException;

#[CoversClass(ConfigurationService::class)]
#[CoversClass(ConfigurationEntry::class)]
#[CoversClass(EntityDefinition::class)]
#[CoversClass(EntityRepository::class)]
#[CoversClass(JsonPersistenceProvider::class)]
class ConfigurationServiceTest extends TestCase
{
    public function testConfigurationEntityUsesIndependentJsonProfile(): void
    {
        $definition = new EntityDefinition(ConfigurationEntry::class);
        $entity = (new \ReflectionClass(ConfigurationEntry::class))
            ->getAttributes(Entity::class)[0]
            ->newInstance();

        $this->assertSame('hydro2_configuration', $entity->CollectionName);
        $this->assertSame('persistence_profile_store', $entity->PersistenceProfile);
        $this->assertSame('key', $definition->GetPrimaryKeyField()->FieldName);
        $this->assertSame('value', $definition->GetFieldByFieldName('value')->FieldName);
    }

    public function testValuesPersistThroughTheJsonConfigurationProfile(): void
    {
        $storePath = tempnam(sys_get_temp_dir(), 'hydro2-config-');
        if ($storePath === false) {
            $this->fail('Unable to create a temporary configuration store.');
        }

        try {
            file_put_contents($storePath, '{}');
            $entityService = $this->createMock(IEntityService::class);
            $repository = new EntityRepository(
                $entityService,
                new JsonPersistenceProvider(new EntityPersistenceProfile(
                    'persistence_profile_store',
                    $storePath,
                    JsonPersistenceProvider::class,
                )),
                $this->createStub(ILoggerService::class),
                ConfigurationEntry::class,
            );
            $entityService->expects($this->once())
                ->method('GetRepository')
                ->with(ConfigurationEntry::class)
                ->willReturn($repository);
            $service = new ConfigurationService($entityService);

            $service->Set('system.environment_type', 'Development');
            $this->assertSame('Development', $service->Get('system.environment_type'));
            $this->assertSame(
                ['system.environment_type' => 'Development'],
                $service->GetAll(),
            );

            $service->Set('system.environment_type', 'Staging');
            $this->assertSame('Staging', $service->Get('system.environment_type'));
            $this->assertTrue($service->Delete('system.environment_type'));
            $this->assertNull($service->Get('system.environment_type'));
        } finally {
            unlink($storePath);
        }
    }

    public function testGetReturnsStoredValue(): void
    {
        $repository = $this->createMock(IEntityRepository::class);
        $repository->expects($this->once())
            ->method('Read')
            ->willReturn([$this->CreateEntry('site.name', 'Hydro2')]);

        $service = $this->CreateService($repository);

        $this->assertSame('Hydro2', $service->Get('site.name'));
    }

    public function testSetCreatesEntryWhenKeyIsMissing(): void
    {
        $repository = $this->createMock(IEntityRepository::class);
        $repository->expects($this->once())->method('Read')->willReturn([]);
        $repository->expects($this->once())
            ->method('Create')
            ->with($this->callback(
                static fn (ConfigurationEntry $entry): bool => $entry->GetKey() === 'site.name'
                    && $entry->GetValue() === 'Hydro2',
            ))
            ->willReturn(true);

        $this->CreateService($repository)->Set('site.name', 'Hydro2');
    }

    public function testSetUpdatesExistingEntry(): void
    {
        $entry = $this->CreateEntry('site.name', 'Old name');
        $repository = $this->createMock(IEntityRepository::class);
        $repository->expects($this->once())->method('Read')->willReturn([$entry]);
        $repository->expects($this->once())
            ->method('Update')
            ->with($this->callback(
                static fn (ConfigurationEntry $updated): bool => $updated->GetKey() === 'site.name'
                    && $updated->GetValue() === 'Hydro2',
            ))
            ->willReturn(true);

        $this->CreateService($repository)->Set('site.name', 'Hydro2');
    }

    public function testSetRejectsEmptyKeys(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->CreateService($this->createStub(IEntityRepository::class))->Set('  ', 'value');
    }

    public function testGetThrowsWhenStorageContainsDuplicateKeys(): void
    {
        $repository = $this->createMock(IEntityRepository::class);
        $repository->expects($this->once())
            ->method('Read')
            ->willReturn([
                $this->CreateEntry('site.name', 'First'),
                $this->CreateEntry('site.name', 'Second'),
            ]);

        $this->expectException(RuntimeException::class);
        $this->CreateService($repository)->Get('site.name');
    }

    private function CreateService(IEntityRepository $repository): ConfigurationService
    {
        $entityService = $this->createMock(IEntityService::class);
        $entityService->expects($this->once())
            ->method('GetRepository')
            ->with(ConfigurationEntry::class)
            ->willReturn($repository);

        return new ConfigurationService($entityService);
    }

    private function CreateEntry(string $key, string $value): ConfigurationEntry
    {
        $entry = new ConfigurationEntry();
        $entry->SetKey($key);
        $entry->SetValue($value);

        return $entry;
    }
}
