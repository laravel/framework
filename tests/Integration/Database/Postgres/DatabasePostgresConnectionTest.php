<?php

namespace Illuminate\Tests\Integration\Database\Postgres;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresOperatingSystem;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use RuntimeException;

#[RequiresOperatingSystem('Linux|Darwin')]
#[RequiresPhpExtension('pdo_pgsql')]
final class DatabasePostgresConnectionTest extends PostgresTestCase
{
    protected function afterRefreshingDatabase(): void
    {
        if (! Schema::hasTable('json_table')) {
            Schema::create('json_table', function (Blueprint $table): void {
                $table->json('json_col')->nullable();
            });
        }
    }

    protected function destroyDatabaseMigrations(): void
    {
        Schema::drop('json_table');
    }

    #[DataProvider('jsonWhereNullDataProvider')]
    public function testJsonWhereNull($expected, $key, array $value = ['value' => 123]): void
    {
        DB::table('json_table')->insert(['json_col' => json_encode($value)]);

        $this->assertSame($expected, DB::table('json_table')->whereNull("json_col->$key")->exists());
    }

    #[DataProvider('jsonWhereNullDataProvider')]
    public function testJsonWhereNotNull($expected, $key, array $value = ['value' => 123]): void
    {
        DB::table('json_table')->insert(['json_col' => json_encode($value)]);

        $this->assertSame(! $expected, DB::table('json_table')->whereNotNull("json_col->$key")->exists());
    }

    public static function jsonWhereNullDataProvider(): array
    {
        return [
            'key not exists' => [true, 'invalid'],
            'key exists and null' => [true, 'value', ['value' => null]],
            'key exists and "null"' => [false, 'value', ['value' => 'null']],
            'key exists and not null' => [false, 'value', ['value' => false]],
            'nested key not exists' => [true, 'nested->invalid'],
            'nested key exists and null' => [true, 'nested->value', ['nested' => ['value' => null]]],
            'nested key exists and "null"' => [false, 'nested->value', ['nested' => ['value' => 'null']]],
            'nested key exists and not null' => [false, 'nested->value', ['nested' => ['value' => false]]],
            'array index not exists' => [true, '[0]', [1 => 'invalid']],
            'array index exists and null' => [true, '[0]', [null]],
            'array index exists and "null"' => [false, '[0]', ['null']],
            'array index exists and not null' => [false, '[0]', [false]],
            'multiple array index not exists' => [true, '[0][0]', [1 => [1 => 'invalid']]],
            'multiple array index exists and null' => [true, '[0][0]', [[null]]],
            'multiple array index exists and "null"' => [false, '[0][0]', [['null']]],
            'multiple array index exists and not null' => [false, '[0][0]', [[false]]],
            'nested array index not exists' => [true, 'nested[0]', ['nested' => [1 => 'nested->invalid']]],
            'nested array index exists and null' => [true, 'nested->value[1]', ['nested' => ['value' => [0, null]]]],
            'nested array index exists and "null"' => [false, 'nested->value[1]', ['nested' => ['value' => [0, 'null']]]],
            'nested array index exists and not null' => [false, 'nested->value[1]', ['nested' => ['value' => [0, false]]]],
        ];
    }

    public function testJsonPathUpdate(): void
    {
        DB::table('json_table')->insert([
            ['json_col' => '{"foo":["bar"]}'],
            ['json_col' => '{"foo":["baz"]}'],
            ['json_col' => '{"foo":[["array"]]}'],
        ]);

        $updatedCount = DB::table('json_table')->where('json_col->foo[0]', 'baz')->update([
            'json_col->foo[0]' => 'updated',
        ]);
        $this->assertSame(1, $updatedCount);

        $updatedCount = DB::table('json_table')->where('json_col->foo[0][0]', 'array')->update([
            'json_col->foo[0][0]' => 'updated',
        ]);
        $this->assertSame(1, $updatedCount);
    }

    public function testUpdatingMultiplePathsOfSameJsonColumn(): void
    {
        DB::table('json_table')->insert(['json_col' => '{"foo":["bar"],"size":{"width":1,"height":2}}']);

        $updatedCount = DB::table('json_table')->where('json_col->size->width', 1)->update([
            'json_col->foo[0]' => 'baz',
            'json_col->size->width' => 3,
            'json_col->tags' => ['a', 'b'],
        ]);

        $this->assertSame(1, $updatedCount);
        $this->assertEquals(
            ['foo' => ['baz'], 'size' => ['width' => 3, 'height' => 2], 'tags' => ['a', 'b']],
            json_decode(DB::table('json_table')->value('json_col'), true)
        );
    }

    #[DataProvider('jsonContainsKeyDataProvider')]
    public function testWhereJsonContainsKey($count, $column): void
    {
        DB::table('json_table')->insert([
            ['json_col' => '{"foo":{"bar":["baz"]}}'],
            ['json_col' => '{"foo":{"bar":false}}'],
            ['json_col' => '{"foo":{}}'],
            ['json_col' => '{"foo":[{"bar":"bar"},{"baz":"baz"}]}'],
            ['json_col' => '{"bar":null}'],
        ]);

        $this->assertSame($count, DB::table('json_table')->whereJsonContainsKey($column)->count());
    }

    public function testLastCommitReadAfterWrite(): void
    {
        $first = DB::getLastCommitId();
        DB::table('json_table')->insert(['json_col' => '{"commit":"read-after-write"}']);
        $second = DB::getLastCommitId();
        $merged = DB::mergeCommitIds([$second, $first]);

        $this->assertNotSame($first, $second);
        $this->assertSame($second, $merged);
        $this->assertTrue(DB::hasCommitId($first));
        $this->assertTrue(DB::hasCommitId($second));
        $this->assertTrue(DB::hasCommitId($merged));
        $this->assertFalse(DB::hasCommitId('FFFFFFFF/FFFFFFFF'));
    }

    public function testHasCommitIdWithWait(): void
    {
        if (version_compare(DB::getServerVersion(), '19', '<')) {
            $this->markTestSkipped('Waiting for a commit ID requires PostgreSQL 19 or newer.');
        }

        DB::table('json_table')->insert(['json_col' => '{"commit":"wait"}']);

        $this->assertTrue(DB::hasCommitId(DB::getLastCommitId(), wait: 1));
        $this->assertFalse(DB::hasCommitId('FFFFFFFF/FFFFFFFF', wait: 1));
    }

    public function testHasCommitIdWithWaitRequiresPostgres19(): void
    {
        if (version_compare(DB::getServerVersion(), '19', '>=')) {
            $this->markTestSkipped('Waiting for a commit ID is supported on PostgreSQL 19 or newer.');
        }

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('PostgreSQL 19 or newer is required.');

        DB::hasCommitId(DB::getLastCommitId(), wait: 1);
    }

    public static function jsonContainsKeyDataProvider(): array
    {
        return [
            'string key' => [4, 'json_col->foo'],
            'nested key exists' => [2, 'json_col->foo->bar'],
            'string key missing' => [0, 'json_col->none'],
            'integer key with arrow ' => [1, 'json_col->foo->bar->0'],
            'integer key with braces' => [1, 'json_col->foo->bar[0]'],
            'integer key missing' => [0, 'json_col->foo->bar[1]'],
            'mixed keys' => [1, 'json_col->foo[1]->baz'],
            'null value' => [1, 'json_col->bar'],
        ];
    }
}
