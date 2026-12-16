<?php

namespace Illuminate\Tests\Integration\Queue\Fixtures;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Queue\SerializesModels;
use Illuminate\Tests\Integration\Queue\ModelSerializationTestUser;

class TypedPropertyTestClass
{
    use SerializesModels;

    public ModelSerializationTestUser $uninitializedUser;

    public function __construct(
        public ModelSerializationTestUser $user,
        protected int $id,
        private readonly array $names,
    ) {
    }

    /**
     * @return int
     */
    public function getId(): int
    {
        return $this->id;
    }

    /**
     * @return array
     */
    public function getNames(): array
    {
        return $this->names;
    }
}

class TypedPropertyCollectionTestClass
{
    use SerializesModels;

    public function __construct(public Collection $users)
    {
    }
}
