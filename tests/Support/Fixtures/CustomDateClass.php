<?php

namespace Illuminate\Tests\Support\Fixtures;

class CustomDateClass
{
    public function __construct(protected $original)
    {
    }

    public static function instance($original)
    {
        return new static($original);
    }

    public function getOriginal()
    {
        return $this->original;
    }
}
