<?php

namespace Illuminate\Foundation\Testing;

class CachedState
{
    public static ?array $cachedRoutes = null;
    public static ?array $cachedConfig = null;
    public static ?array $cachedEvents = null;
    public static ?array $cachedCommands = null;

    /**
     * The open database connections, by name, with the configuration they were opened with.
     *
     * @var array<string, array{array<string, mixed>, \PDO}>
     */
    public static array $cachedConnections = [];
}
