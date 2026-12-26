<?php

namespace Pivel\Hydro2\Extensions\JsonDeserializable;

/**
 * Contract for reconstructing a value from decoded JSON data.
 */
interface JsonDeserializable
{
    /**
     * Converts decoded JSON data to an instance, or returns null if invalid.
     */
    public static function jsonDeserialize(mixed $object): ?self;
}