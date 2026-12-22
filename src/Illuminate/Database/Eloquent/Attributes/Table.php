<?php

namespace Illuminate\Database\Eloquent\Attributes;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS)]
class Table
{
    /**
     * Create a new attribute instance.
     */
    public function __construct(
        public ?string $name = null,
        public string|false|null $key = null,
        public ?string $keyType = null,
        public ?bool $incrementing = null,
        public ?bool $timestamps = null,
        public ?string $dateFormat = null,
    ) {
    }
}
