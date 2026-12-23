<?php

namespace Illuminate\Tests\Testing\Fixtures;

use Illuminate\Contracts\Support\Arrayable;

class ArrayableStubObject implements Arrayable
{
    public function __construct(protected $data = [])
    {
    }

    public static function make($data = []): self
    {
        return new self($data);
    }

    public function toArray()
    {
        return $this->data;
    }
}
