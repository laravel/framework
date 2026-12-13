<?php

namespace Illuminate\Tests\Integration\Database;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\Attributes\RequiresDatabase;
use PHPUnit\Framework\Attributes\DataProvider;

class QueryBuilderInsertTest extends DatabaseTestCase
{
    protected function afterRefreshingDatabase()
    {
        Schema::create('example', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name')->nullable();
            $table->json('payload')->nullable();
            $table->json('meta')->nullable();
        });
    }

    #[DataProvider('jsonValuesDataProvider')]
    #[RequiresDatabase(['sqlite', 'mysql', 'mariadb', 'pgsql'])]
    public function testInsertEncodesArrayValues($column, $given, $expected)
    {
        DB::table('example')->insert([
            'id' => 1,
            'name' => 'test',
            $column => $given,
        ]);

        $this->assertEquals(
            $expected,
            json_decode(DB::table('example')->whereId(1)->value($column), true)
        );
    }

    #[DataProvider('jsonValuesDataProvider')]
    #[RequiresDatabase(['sqlite', 'mysql', 'mariadb', 'pgsql'])]
    public function testInsertBatchEncodesArrayValues($column, $given, $expected)
    {
        DB::table('example')->insert([
            ['id' => 1, 'name' => 'first', $column => $given],
            ['id' => 2, 'name' => 'second', $column => $given],
        ]);

        $this->assertEquals(
            $expected,
            json_decode(DB::table('example')->whereId(1)->value($column), true)
        );

        $this->assertEquals(
            $expected,
            json_decode(DB::table('example')->whereId(2)->value($column), true)
        );
    }

    #[DataProvider('jsonValuesDataProvider')]
    #[RequiresDatabase(['sqlite', 'mysql', 'mariadb', 'pgsql'])]
    public function testInsertOrIgnoreEncodesArrayValues($column, $given, $expected)
    {
        DB::table('example')->insertOrIgnore([
            ['id' => 1, $column => $given],
            ['id' => 2, $column => $given],
        ]);

        $this->assertEquals(
            $expected,
            json_decode(DB::table('example')->whereId(1)->value($column), true)
        );

        $this->assertEquals(
            $expected,
            json_decode(DB::table('example')->whereId(2)->value($column), true)
        );
    }

    #[DataProvider('jsonValuesDataProvider')]
    #[RequiresDatabase(['sqlite', 'mysql', 'mariadb', 'pgsql'])]
    public function testInsertGetIdEncodesArrayValues($column, $given, $expected)
    {
        $id = DB::table('example')->insertGetId([
            $column => $given,
        ]);

        $this->assertEquals(
            $expected,
            json_decode(DB::table('example')->whereId($id)->value($column), true)
        );
    }

    #[DataProvider('jsonValuesDataProvider')]
    #[RequiresDatabase(['sqlite', 'mysql', 'mariadb', 'pgsql'])]
    public function testUpdateOrInsertEncodesArrayValuesOnInsert($column, $given, $expected)
    {
        DB::table('example')->updateOrInsert(['id' => 1], [
            $column => $given,
        ]);

        $this->assertEquals(
            $expected,
            json_decode(DB::table('example')->whereId(1)->value($column), true)
        );
    }

    #[DataProvider('jsonValuesDataProvider')]
    #[RequiresDatabase(['sqlite', 'mysql', 'mariadb', 'pgsql'])]
    public function testUpdateOrInsertEncodesArrayValuesOnUpdate($column, $given, $expected)
    {
        DB::table('example')->insert(['id' => 1, 'name' => 'seed']);

        DB::table('example')->updateOrInsert(['id' => 1], [
            $column => $given,
        ]);

        $this->assertEquals(
            $expected,
            json_decode(DB::table('example')->whereId(1)->value($column), true)
        );
    }

    #[DataProvider('jsonValuesDataProvider')]
    #[RequiresDatabase(['sqlite', 'mysql', 'mariadb', 'pgsql'])]
    public function testUpsertEncodesArrayValuesOnInsert($column, $given, $expected)
    {
        DB::table('example')->upsert(
            [['id' => 1, $column => $given]],
            ['id'],
            [$column]
        );

        $this->assertEquals(
            $expected,
            json_decode(DB::table('example')->whereId(1)->value($column), true)
        );
    }

    #[DataProvider('jsonValuesDataProvider')]
    #[RequiresDatabase(['sqlite', 'mysql', 'mariadb', 'pgsql'])]
    public function testUpsertEncodesArrayValuesOnUpdate($column, $given, $expected)
    {
        DB::table('example')->insert(['id' => 1, 'name' => 'seed']);

        DB::table('example')->upsert(
            [['id' => 1, $column => $given]],
            ['id'],
            [$column]
        );

        $this->assertEquals(
            $expected,
            json_decode(DB::table('example')->whereId(1)->value($column), true)
        );
    }

    #[RequiresDatabase(['sqlite', 'mysql', 'mariadb', 'pgsql'])]
    public function testInsertEncodesMultipleJsonColumnsInSameRow()
    {
        $payload = ['a' => 1, 'b' => [2, 3]];
        $meta = ['source' => 'test', 'tags' => ['x', 'y']];

        DB::table('example')->insert([
            'id' => 1,
            'payload' => $payload,
            'meta' => $meta,
        ]);

        $row = DB::table('example')->whereId(1)->first();

        $this->assertEquals($payload, json_decode($row->payload, true));
        $this->assertEquals($meta, json_decode($row->meta, true));
    }

    #[RequiresDatabase(['sqlite', 'mysql', 'mariadb', 'pgsql'])]
    public function testInsertLeavesNonArrayValuesUntouched()
    {
        DB::table('example')->insert([
            'id' => 1,
            'name' => 'plain-string',
            'payload' => null,
        ]);

        $row = DB::table('example')->whereId(1)->first();

        $this->assertEquals('plain-string', $row->name);
        $this->assertNull($row->payload);
    }

    public static function jsonValuesDataProvider()
    {
        yield ['payload', ['Laravel', 'Founder'], ['Laravel', 'Founder']];

        yield ['payload', ['framework' => 'Laravel', 'author' => 'Taylor'], ['framework' => 'Laravel', 'author' => 'Taylor']];

        yield ['payload', [
            'tags' => ['php', 'framework'],
            'info' => ['version' => '12.x', 'lts' => false],
        ], [
            'tags' => ['php', 'framework'],
            'info' => ['version' => '12.x', 'lts' => false],
        ]];

        yield ['payload', [], []];

        yield ['payload', ['string', 42, true, null, 3.14], ['string', 42, true, null, 3.14]];
    }
}
