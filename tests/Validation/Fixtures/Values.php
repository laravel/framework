<?php

namespace Illuminate\Tests\Validation\Fixtures;

use Illuminate\Contracts\Support\Arrayable;

class Values implements Arrayable
{
    public function toArray(): array
    {
        return [1, 2, 3, 4];
    }
}
