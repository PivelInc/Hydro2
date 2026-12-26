<?php

namespace Pivel\Hydro2\Models;

use Pivel\Hydro2\Attributes\Entity\Entity;
use Pivel\Hydro2\Attributes\Entity\EntityField;
use Pivel\Hydro2\Attributes\Entity\EntityPrimaryKey;

#[Entity(CollectionName: 'hydro2_configuration', PersistenceProfile: 'persistence_profile_store')]
class ConfigurationEntry
{
    #[EntityField(FieldName: 'key')]
    #[EntityPrimaryKey]
    private string $key = '';

    #[EntityField(FieldName: 'value')]
    private string $value = '';

    public function SetKey(string $key): void
    {
        $this->key = $key;
    }

    public function GetKey(): string
    {
        return $this->key;
    }

    public function GetValue(): string
    {
        return $this->value;
    }

    public function SetValue(string $value): void
    {
        $this->value = $value;
    }
}
