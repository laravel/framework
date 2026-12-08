<?php

namespace Illuminate\Database\Events;

use Illuminate\Contracts\Database\Events\MigrationEvent as MigrationEventContract;
use Illuminate\Database\Migrations\Migration;

abstract class MigrationEvent implements MigrationEventContract
{
    /**
     * A migration instance.
     *
     * @var \Illuminate\Database\Migrations\Migration
     */
    public $migration;

    /**
     * Create a new event instance.
     *
     * @param  string  $method  The migration method that was called.
     * @param  string|null  $name  The migration name.
     */
    public function __construct(
        Migration $migration,
        public $method,
        public $name = null,
    ) {
        $this->migration = $migration;
    }
}
