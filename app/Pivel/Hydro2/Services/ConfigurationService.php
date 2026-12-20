<?php

namespace Pivel\Hydro2\Services;

use InvalidArgumentException;
use Pivel\Hydro2\Extensions\Query;
use Pivel\Hydro2\Models\ConfigurationEntry;
use Pivel\Hydro2\Services\Entity\IEntityRepository;
use Pivel\Hydro2\Services\Entity\IEntityService;
use RuntimeException;
use UnexpectedValueException;

class ConfigurationService implements IConfigurationService
{
    private IEntityRepository $repository;

    public function __construct(IEntityService $entityService)
    {
        $this->repository = $entityService->GetRepository(ConfigurationEntry::class);
    }

    public function Get(string $key, ?string $default = null): ?string
    {
        $entries = $this->ReadByKey($key);
        if ($entries === []) {
            return $default;
        }

        return $entries[0]->GetValue();
    }

    public function GetAll(): array
    {
        $values = [];
        foreach ($this->repository->Read() as $entry) {
            if (!$entry instanceof ConfigurationEntry) {
                throw new UnexpectedValueException('Configuration repository returned an invalid entity.');
            }
            if (array_key_exists($entry->GetKey(), $values)) {
                throw new RuntimeException("Duplicate configuration key '{$entry->GetKey()}'.");
            }
            $values[$entry->GetKey()] = $entry->GetValue();
        }

        return $values;
    }

    public function Set(string $key, string $value): void
    {
        if (trim($key) === '') {
            throw new InvalidArgumentException('Configuration key must not be empty.');
        }

        $entries = $this->ReadByKey($key);
        if ($entries === []) {
            $entry = new ConfigurationEntry();
            $entry->SetKey($key);
            $entry->SetValue($value);
            if (!$this->repository->Create($entry)) {
                throw new RuntimeException("Unable to create configuration key '{$key}'.");
            }
            return;
        }

        $entry = $entries[0];
        $entry->SetValue($value);
        if (!$this->repository->Update($entry)) {
            throw new RuntimeException("Unable to update configuration key '{$key}'.");
        }
    }

    public function Delete(string $key): bool
    {
        $entries = $this->ReadByKey($key);
        if ($entries === []) {
            return false;
        }

        return $this->repository->Delete($entries[0]);
    }

    /**
     * @return ConfigurationEntry[]
     */
    private function ReadByKey(string $key): array
    {
        $query = new Query();
        $query->Equal('key', $key);
        $entries = $this->repository->Read($query);
        foreach ($entries as $entry) {
            if (!$entry instanceof ConfigurationEntry) {
                throw new UnexpectedValueException('Configuration repository returned an invalid entity.');
            }
        }
        if (count($entries) > 1) {
            throw new RuntimeException("Duplicate configuration key '{$key}'.");
        }

        return $entries;
    }
}
