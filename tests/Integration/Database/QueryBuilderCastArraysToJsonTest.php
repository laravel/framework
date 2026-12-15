<?php

namespace Illuminate\Tests\Integration\Database;

use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\Attributes\RequiresDatabase;
use PHPUnit\Framework\Attributes\DataProvider;

class QueryBuilderCastArraysToJsonTest extends DatabaseTestCase
{
    protected function afterRefreshingDatabase(): void
    {
        Schema::create('example', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name')->nullable();
            $table->json('payload')->nullable();
        });
    }

    #[DataProvider('jsonValuesDataProvider')]
    #[RequiresDatabase(['sqlite', 'mysql', 'mariadb', 'pgsql'])]
    public function testInsertCastsArraysWhenEnabled($column, $payload)
    {
        DB::table('example')
            ->castArraysToJson()
            ->insert([
                'id' => 1,
                'name' => 'Taylor',
                $column => $payload,
            ]);

        $this->assertJsonColumn($payload, 1, $column);
    }

    #[DataProvider('jsonValuesDataProvider')]
    #[RequiresDatabase(['sqlite', 'mysql', 'mariadb', 'pgsql'])]
    public function testInsertBatchCastsArraysWhenEnabled($column, $payload)
    {
        DB::table('example')
            ->castArraysToJson()
            ->insert([
                ['id' => 1, 'name' => 'Taylor', $column => $payload],
                ['id' => 2, 'name' => 'Otwell', $column => ['role' => 'editor']],
            ]);

        $this->assertJsonColumn($payload, 1, $column);
        $this->assertJsonColumn(['role' => 'editor'], 2, $column);
    }

    #[DataProvider('jsonValuesDataProvider')]
    #[RequiresDatabase(['sqlite', 'mysql', 'mariadb', 'pgsql'])]
    public function testInsertOrIgnoreCastsArraysWhenEnabled($column, $payload)
    {
        DB::table('example')
            ->castArraysToJson()
            ->insertOrIgnore([
                ['id' => 1, $column => $payload],
            ]);

        $this->assertJsonColumn($payload, 1, $column);
    }

    #[DataProvider('jsonValuesDataProvider')]
    #[RequiresDatabase(['sqlite', 'mysql', 'mariadb', 'pgsql'])]
    public function testInsertGetIdCastsArraysWhenEnabled($column, $payload)
    {
        $id = DB::table('example')
            ->castArraysToJson()
            ->insertGetId([
                'name' => 'Taylor',
                $column => $payload,
            ]);

        $this->assertJsonColumn($payload, $id, $column);
    }

    #[DataProvider('jsonValuesDataProvider')]
    #[RequiresDatabase(['sqlite', 'pgsql'])]
    public function testInsertOrIgnoreReturningCastsArraysWhenEnabled($column, $payload)
    {
        DB::table('example')
            ->castArraysToJson()
            ->insertOrIgnoreReturning(
                [['id' => 1, $column => $payload]],
                ['id']
            );

        $this->assertJsonColumn($payload, 1, $column);
    }

    #[DataProvider('jsonValuesDataProvider')]
    #[RequiresDatabase(['sqlite', 'mysql', 'mariadb', 'pgsql'])]
    public function testUpsertCastsArraysWhenEnabledOnInsert($column, $payload)
    {
        DB::table('example')
            ->castArraysToJson()
            ->upsert([
                ['id' => 1, 'name' => 'Taylor', $column => $payload],
            ], ['id']);

        $this->assertJsonColumn($payload, 1, $column);
    }

    #[DataProvider('jsonValuesDataProvider')]
    #[RequiresDatabase(['sqlite', 'mysql', 'mariadb', 'pgsql'])]
    public function testUpsertCastsArraysWhenEnabledOnUpdate($column, $payload)
    {
        DB::table('example')
            ->castArraysToJson()
            ->insert([
                'id' => 1,
                $column => ['role' => 'viewer'],
            ]);

        DB::table('example')
            ->castArraysToJson()
            ->upsert(
                [['id' => 1, $column => ['role' => 'admin']]],
                ['id'],
                [$column => $payload]
            );

        $this->assertJsonColumn($payload, 1, $column);
    }

    #[DataProvider('jsonValuesDataProvider')]
    #[RequiresDatabase(['sqlite', 'mysql', 'mariadb', 'pgsql'])]
    public function testUpdateOrInsertCastsArraysOnInsertWhenEnabled($column, $payload)
    {
        DB::table('example')
            ->castArraysToJson()
            ->updateOrInsert(
                ['id' => 1],
                [$column => $payload]
            );

        $this->assertJsonColumn($payload, 1, $column);
    }

    #[RequiresDatabase(['sqlite', 'mysql', 'mariadb', 'pgsql'])]
    public function testInsertPathDoesNotCastArraysWhenDisabled()
    {
        $builder = DB::table('example');

        $this->assertArrayInsertFails(fn () => $builder->insert([
            'id' => 1,
            'payload' => ['key' => 'value'],
        ]));

        $this->assertArrayInsertFails(fn () => $builder->insert([
            ['id' => 1, 'name' => 'Taylor', 'payload' => ['role' => 'admin']],
            ['id' => 2, 'name' => 'Otwell', 'payload' => ['role' => 'editor']],
        ]));

        $this->assertArrayInsertFails(fn () => $builder->insertOrIgnore([
            ['id' => 1, 'payload' => ['role' => 'admin']],
        ]));

        $this->assertArrayInsertFails(fn () => $builder->insertGetId([
            'name' => 'Taylor',
            'payload' => ['role' => 'admin'],
        ]));

        $this->assertArrayInsertFails(fn () => $builder->upsert([
            ['id' => 1, 'name' => 'Taylor', 'payload' => ['role' => 'admin']],
        ], ['id']));

        $this->assertArrayInsertFails(fn () => $builder->updateOrInsert(
            ['id' => 1],
            ['payload' => ['role' => 'admin']]
        ));
    }

    protected function assertArrayInsertFails(Closure $callback)
    {
        try {
            $callback();

            $this->fail('Expected an array to string conversion exception.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('Array to string conversion', $e->getMessage());
        }
    }

    protected function assertJsonColumn($expected, $id, $column)
    {
        $this->assertEquals(
            $expected,
            json_decode(DB::table('example')->where('id', $id)->value($column), true)
        );
    }

    public static function jsonValuesDataProvider()
    {
        yield ['payload', ['Laravel', 'Founder']];
        yield ['payload', ['framework' => 'Laravel', 'author' => 'Taylor']];
        yield ['payload', ['tags' => ['php', 'framework'], 'info' => ['version' => '13.x', 'lts' => false]]];
        yield ['payload', []];
        yield ['payload', ['string', 42, true, null, 3.14]];
    }
}
