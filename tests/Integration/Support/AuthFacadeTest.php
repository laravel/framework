<?php

namespace Illuminate\Tests\Integration\Support;

use Illuminate\Support\Facades\Auth;
use Orchestra\Testbench\TestCase;
use RuntimeException;

final class AuthFacadeTest extends TestCase
{
    public function testItFailsIfTheUiPackageIsMissing(): void
    {
        $this->expectExceptionObject(new RuntimeException(
            'In order to use the Auth::routes() method, please install the laravel/ui package.'
        ));

        Auth::routes();
    }
}
