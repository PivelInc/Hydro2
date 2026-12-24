<?php

namespace Pivel\Hydro2\Services;

/**
 * Writes messages to the configured log channel for a package.
 */
interface ILoggerService
{
    /** Writes an informational message. */
    public function Info(string $package, string $message) : void;

    /** Writes a warning message. */
    public function Warn(string $package, string $message) : void;

    /** Writes an error message. */
    public function Error(string $package, string $message) : void;

    /** Writes a diagnostic message, normally filtered from production logs. */
    public function Debug(string $package, string $message) : void;
}