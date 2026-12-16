<?php

namespace Illuminate\Testing\Constraints;

use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Database\Connection;
use PHPUnit\Framework\Constraint\Constraint;
use ReflectionClass;

use function sprintf;

class CountInDatabase extends Constraint
{
    /**
     * The database connection.
     *
     * @var \Illuminate\Database\Connection
     */
    protected $database;

    /**
     * The expected table entries count that will be checked against the actual count.
     *
     * @var int
     */
    protected $expectedCount;

    /**
     * The actual table entries count that will be checked against the expected count.
     *
     * @var int
     */
    protected $actualCount;

    /**
     * The where conditions used to narrow the counted entries.
     *
     * @var array<string, mixed>
     */
    protected $data;

    /**
     * Create a new constraint instance.
     *
     * @param  array<string, mixed>  $data
     */
    public function __construct(Connection $database, int $expectedCount, array $data = [])
    {
        $this->expectedCount = $expectedCount;

        $this->database = $database;

        $this->data = $data;
    }

    /**
     * Check if the expected and actual count are equal.
     *
     * @param  string  $table
     */
    public function matches($table): bool
    {
        $query = $this->database->table($table);

        if ($this->data !== []) {
            $query->where($this->data);
        }

        $this->actualCount = $query->count();

        return $this->actualCount === $this->expectedCount;
    }

    /**
     * Get the description of the failure.
     *
     * @param  string  $table
     */
    public function failureDescription($table): string
    {
        if ($this->data !== []) {
            return sprintf(
                "table [%s] matches expected entries count of %s with the attributes %s. Entries found: %s.\n",
                $table, $this->expectedCount, $this->formatData(), $this->actualCount
            );
        }

        return sprintf(
            "table [%s] matches expected entries count of %s. Entries found: %s.\n",
            $table, $this->expectedCount, $this->actualCount
        );
    }

    /**
     * Get the where conditions as a JSON string.
     *
     * @return string
     */
    protected function formatData()
    {
        $data = array_map(
            fn ($value) => $value instanceof Expression ? $value->getValue($this->database->getQueryGrammar()) : $value,
            $this->data
        );

        return json_encode($data, JSON_UNESCAPED_UNICODE);
    }

    /**
     * Get a string representation of the object.
     *
     * @param  int  $options
     */
    public function toString($options = 0): string
    {
        return (new ReflectionClass($this))->name;
    }
}
