<?php

namespace Illuminate\Tests\Support\Fixtures;

class CustomDateClass
{
    public function __construct(protected $original)
    {
    }

    public static function instance($original): static
    {
        return new static($original);
    }

    public function getOriginal()
    {
        return $this->original;
    }
}
