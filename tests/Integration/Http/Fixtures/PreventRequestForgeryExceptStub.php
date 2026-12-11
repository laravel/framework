<?php

namespace Illuminate\Tests\Integration\Http\Fixtures;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;

class PreventRequestForgeryExceptStub extends PreventRequestForgery
{
    public function checkInExceptArray($request)
    {
        return $this->inExceptArray($request);
    }

    public function setExcept(array $except): static
    {
        $this->except = $except;

        return $this;
    }
}
