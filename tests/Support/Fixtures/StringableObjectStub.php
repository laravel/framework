<?php

namespace Illuminate\Tests\Support\Fixtures;

class StringableObjectStub
{
    public function __construct(private $value)
    {
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
