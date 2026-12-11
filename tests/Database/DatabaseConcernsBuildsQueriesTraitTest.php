<?php

declare(strict_types=1);

namespace Illuminate\Tests\Database;

use Illuminate\Database\Concerns\BuildsQueries;
use PHPUnit\Framework\TestCase;

class DatabaseConcernsBuildsQueriesTraitTest extends TestCase
{
    public function testTapCallbackInstance()
    {
        $mock = new class
        {
            use BuildsQueries;
        };

        $mock->tap(function ($builder) use ($mock): void {
            $this->assertEquals($mock, $builder);
        });
    }
}
