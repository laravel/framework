<?php

namespace Illuminate\Tests\Routing\Fixtures;

use Illuminate\Routing\Controller;

class ApiResourceTaskController extends Controller
{
    public function index(): string
    {
        return 'I`m index tasks';
    }

    public function store(): string
    {
        return 'I`m store tasks';
    }

    public function show(): string
    {
        return 'I`m show tasks';
    }

    public function update(): string
    {
        return 'I`m update tasks';
    }

    public function destroy(): string
    {
        return 'I`m destroy tasks';
    }
}
