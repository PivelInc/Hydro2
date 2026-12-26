<?php

namespace Pivel\Hydro2\Services\Entity;

use Pivel\Hydro2\Extensions\Query;
use Pivel\Hydro2\Models\EntityPersistenceProfile;

/**
 * Resolves entity repositories and persistence providers and validates profiles.
 */
interface IEntityService
{
    /**
     * Returns the repository for an entity class.
     *
     * @template T of object
     * @param class-string<T> $entityClass
     * @return IEntityRepository<T>
     */
    public function GetRepository(string $entityClass): IEntityRepository;

    /**
     * Returns the persistence provider selected for an entity class.
     *
     * @param class-string $entityClass
     */
    public function GetProvider(string $entityClass): IEntityPersistenceProvider;

    /**
     * Creates or updates a persistence profile.
     */
    public function SavePersistenceProfile(EntityPersistenceProfile $profile): bool;

    /**
     * Reads one entity matching a query.
     *
     * @template T of object
     * @param class-string<T> $entityClass
     * @return T
     */
    public function Read(string $entityClass, Query $query): object;

    /**
     * Returns the provider class names registered by installed packages.
     *
     * @return class-string<IEntityPersistenceProvider>[]
     */
    public function GetAvailableProviders(): array;

    /** Reports whether a class implements the persistence-provider contract. */
    public function IsProviderValid(string $providerClass): bool;

    /** Tests whether a profile's host is reachable by its provider. */
    public function IsHostValid(EntityPersistenceProfile $profile): bool;

    /** Tests whether a profile's credentials are accepted by its provider. */
    public function IsUserValid(EntityPersistenceProfile $profile): bool;
}