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
            $table->json('payload')->nullable();
        });
    }

    #[DataProvider('jsonValuesDataProvider')]
    #[RequiresDatabase(['sqlite', 'mysql', 'mariadb', 'pgsql'])]
    public function testInsertEncodesArrayValues($column, $given, $expected)
    {
        DB::table('example')->insert([
            'id' => 1,
            $column => $given,
        ]);

        $this->assertSame(
            $expected,
            json_decode(DB::table('example')->whereId(1)->value($column), true)
        );
    }

    #[DataProvider('jsonValuesDataProvider')]
    #[RequiresDatabase(['sqlite', 'mysql', 'mariadb', 'pgsql'])]
    public function testUpdateOrInsertEncodesArrayValuesOnInsert($column, $given, $expected)
    {
        DB::table('example')->updateOrInsert(['id' => 1], [
            $column => $given,
        ]);

        $this->assertSame(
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
            [$column => $given],
        );

        $this->assertSame(
            $expected,
            json_decode(DB::table('example')->whereId(1)->value($column), true)
        );
    }

    #[DataProvider('jsonValuesDataProvider')]
    #[RequiresDatabase(['sqlite', 'mysql', 'mariadb', 'pgsql'])]
    public function testInsertOrIgnoreEncodesArrayValues($column, $given, $expected)
    {
        DB::table('example')->insertOrIgnore([
            ['id' => 1, $column => $given],
            ['id' => 2, $column => $given]
        ]);

        $this->assertSame(
            $expected,
            json_decode(DB::table('example')->whereId(1)->value($column), true)
        );

        $this->assertSame(
            $expected,
            json_decode(DB::table('example')->whereId(2)->value($column), true)
        );
    }

    #[DataProvider('jsonValuesDataProvider')]
    #[RequiresDatabase(['sqlite', 'mysql', 'mariadb', 'pgsql'])]
    public function testInsertGetIdEncodesArrayValues($column, $given, $expected)
    {
        DB::table('example')->insertGetId([
            'id' => 1,
            $column => $given,
        ]);

        $this->assertSame(
            $expected,
            json_decode(DB::table('example')->whereId(1)->value($column), true)
        );
    }

    public static function jsonValuesDataProvider()
    {
        yield ['payload', ['Laravel', 'Founder'], ['Laravel', 'Founder']];
    }
}