<?php

namespace Illuminate\Database\Eloquent;

use Illuminate\Database\Eloquent\Attributes\Table;
use UnitEnum;

/**
 * The class attributes a model's initializers read, resolved once per model class.
 *
 * @internal
 */
final class ModelMetadata
{
    /**
     * Create a new model metadata instance.
     *
     * @param  array<int, string>|null  $refreshes
     * @param  array<int, string>|null  $appends
     * @param  array<int, string>|null  $fillable
     * @param  array<int, string>|null  $guarded
     * @param  array<int, string>|null  $hidden
     * @param  array<int, string>|null  $visible
     * @param  array<int, string>|null  $touches
     */
    public function __construct(
        public readonly ?Table $table,
        public readonly bool $overridesTable,
        public readonly UnitEnum|string|null $connection,
        public readonly bool $overridesConnection,
        public readonly bool $withoutIncrementing,
        public readonly ?array $refreshes,
        public readonly ?string $dateFormat,
        public readonly ?array $appends,
        public readonly ?array $fillable,
        public readonly bool $unguarded,
        public readonly ?array $guarded,
        public readonly ?array $hidden,
        public readonly ?array $visible,
        public readonly bool $withoutTimestamps,
        public readonly ?array $touches,
        public readonly ?string $builderClass,
        public readonly ?string $routeKey,
        public readonly bool $hasDefaultAttributes,
    ) {
    }
}
