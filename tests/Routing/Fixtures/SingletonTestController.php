<?php

namespace Illuminate\Tests\Routing\Fixtures;

use Illuminate\Routing\Controller;

class SingletonTestController extends Controller
{
    public function show(): string
    {
        return 'singleton show';
    }

    public function edit(): string
    {
        return 'singleton edit';
    }

    public function update(): string
    {
        return 'singleton update';
    }

    public function destroy(): string
    {
        return 'singleton destroy';
    }
}
