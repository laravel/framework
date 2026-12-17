<?php

namespace Illuminate\Tests\Routing\Fixtures;

use Illuminate\Routing\Controller;

class CreatableSingletonTestController extends Controller
{
    public function create(): string
    {
        return 'singleton create';
    }

    public function store(): string
    {
        return 'singleton store';
    }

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
