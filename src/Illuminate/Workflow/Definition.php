<?php

namespace Illuminate\Workflow;

use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Support\Traits\ReadsClassAttributes;
use Illuminate\Workflow\Attributes\Name;
use Illuminate\Workflow\Attributes\PurgeWhenFinished;
use ReflectionClass;

/**
 * @internal
 */
class Definition
{
    use ReadsClassAttributes;

    /**
     * The default number of attempts for each step.
     */
    public const TRIES = 3;

    /**
     * The default backoff between step attempts, in seconds.
     */
    public const BACKOFF = [10, 60];

    /**
     * Create a new workflow definition.
     *
     * @param  array<int, int>  $backoff
     */
    public function __construct(
        public string $name,
        public ?string $connection = null,
        public ?string $queue = null,
        public int $tries = self::TRIES,
        public array $backoff = self::BACKOFF,
        public ?int $timeout = null,
        public bool $purge = false,
    ) {
    }

    /**
     * Get the stable name of the given workflow class.
     *
     * @param  class-string<\Illuminate\Workflow\Workflow>  $class
     */
    public static function nameOf(string $class): string
    {
        $attributes = (new ReflectionClass($class))->getAttributes(Name::class);

        return $attributes === [] ? $class : $attributes[0]->newInstance()->name;
    }

    /**
     * Read the definition of the given workflow instance.
     */
    public static function for(Workflow $workflow): static
    {
        return (new static(static::nameOf($workflow::class)))->readFrom($workflow);
    }

    /**
     * Fill the definition from the workflow's attributes and properties.
     */
    protected function readFrom(Workflow $workflow): static
    {
        $this->connection = $this->getAttributeValue($workflow, Connection::class, 'connection');
        $this->queue = $this->getAttributeValue($workflow, Queue::class, 'queue');
        $this->tries = max(1, (int) $this->getAttributeValue($workflow, Tries::class, 'tries', self::TRIES));
        $this->backoff = array_values(array_map(
            'intval', (array) $this->getAttributeValue($workflow, Backoff::class, 'backoff', self::BACKOFF)
        ));
        $this->timeout = $this->getAttributeValue($workflow, Timeout::class, 'timeout');
        $this->purge = (bool) $this->getAttributeValue($workflow, PurgeWhenFinished::class, 'purgeWhenFinished', false);

        return $this;
    }
}
