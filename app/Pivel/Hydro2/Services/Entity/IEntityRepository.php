<?php

namespace Pivel\Hydro2\Services\Entity;

use Pivel\Hydro2\Extensions\Query;
use Pivel\Hydro2\Services\ILoggerService;

/**
 * Generic CRUD repository for one entity type.
 *
 * @template TEntity of object
 */
interface IEntityRepository
{
    /**
     * Constructs a repository bound to one entity class and provider.
     *
     * @param IEntityService $entityService
     * @param IEntityPersistenceProvider $provider
     * @param ILoggerService $logger
     * @param class-string<TEntity> $entityClass
     */
    public function __construct(IEntityService $entityService, IEntityPersistenceProvider $provider, ILoggerService $logger, string $entityClass);

    /**
     * Creates the collection/table for this entity if it does not already exist.
     * @return bool Whether the creation was successful
     */
    public function CreateCollection() : bool;

    /**
     * Returns entities matching the query.
     *
     * @param ?Query $query If not provided, will return all entities
     * @return TEntity[]
     */
    public function Read(?Query $query = null) : array;

    /**
     * Returns the entity matching its primary-key value, or null if not found.
     *
     * @param mixed $id The value of the entity's primary key to match
     * @return ?TEntity
     */
    public function ReadById(mixed $id) : ?object;

    /**
     * Loads a record into an existing sub-entity object.
     *
     * @param object &$entity The entity to apply field values to
     * @param mixed $id The primary-key value to match.
     * @return bool Whether reading and applying values was successful
     */
    public function ReadByIdIntoSubEntity(object &$entity, $id) : bool;

    /**
     * @param ?Query $query If not provided, will count the total number of entities
     * @return int The number of entities that match the given query
     */
    public function Count(?Query $query = null) : int;

    /**
     * Creates an entity in the repository.
     *
     * @param TEntity $entity
     * @return bool Whether the creation was successful
     * @throws TypeError If the provided entity is not of type TEntity
     */
    public function Create(object &$entity) : bool;

    /**
     * Updates the entity in the database (using the entity's id). If it doesn't exist, create it instead (the entity's id will be overridden if a new one was set).
     * @param TEntity $entity
     * @return bool Whether the update was successful
     * @throws TypeError If the provided entity is not of type TEntity
     */
    public function Update(object &$entity) : bool;

    /**
     * @param TEntity $entity
     * @return bool Whether the deletion was successful
     * @throws TypeError If the provided entity is not of type TEntity
     */
    public function Delete(object $entity) : bool;
}