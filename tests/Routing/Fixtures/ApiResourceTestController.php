<?php

namespace Illuminate\Tests\Routing\Fixtures;

use Illuminate\Routing\Controller;

class ApiResourceTestController extends Controller
{
    public function index(): string
    {
        return 'I`m index';
    }

    public function store(): string
    {
        return 'I`m store';
    }

    public function show(): string
    {
        return 'I`m show';
    }

    public function update(): string
    {
        return 'I`m update';
    }

    public function destroy(): string
    {
        return 'I`m destroy';
    }
}
