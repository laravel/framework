<?php

namespace Illuminate\Tests\Database;

use Illuminate\Database\Concerns\BuildsQueries;
use PHPUnit\Framework\TestCase;

final class DatabaseConcernsBuildsQueriesTraitTest extends TestCase
{
    public function testTapCallbackInstance(): void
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
