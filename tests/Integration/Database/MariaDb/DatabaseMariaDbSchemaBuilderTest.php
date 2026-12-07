<?php

namespace Illuminate\Tests\Integration\Database\MariaDb;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\RequiresOperatingSystem;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;

#[RequiresOperatingSystem('Linux|Darwin')]
#[RequiresPhpExtension('pdo_mysql')]
class DatabaseMariaDbSchemaBuilderTest extends MariaDbTestCase
{
    public function testAddCommentToTable()
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->comment('This is a comment');
        });

        $tableInfo = DB::table('information_schema.tables')
            ->where('table_schema', $this->app['config']->get('database.connections.mariadb.database'))
            ->where('table_name', 'users')
            ->select('table_comment as table_comment')
            ->first();

        $this->assertSame('This is a comment', $tableInfo->table_comment);

        Schema::drop('users');
    }

    public function testDefaultValueAndTableCommentContainingBackslashAreStoredAsGiven()
    {
        $value = "x\\' , add column injected int #";

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });

        Schema::table('users', function (Blueprint $table) use ($value) {
            $table->string('note')->default($value);
            $table->comment($value);
        });

        DB::table('users')->insert(['name' => 'Taylor']);

        $tableInfo = DB::table('information_schema.tables')
            ->where('table_schema', $this->app['config']->get('database.connections.mariadb.database'))
            ->where('table_name', 'users')
            ->select('table_comment as table_comment')
            ->first();

        $this->assertFalse(Schema::hasColumn('users', 'injected'));
        $this->assertSame($value, DB::table('users')->value('note'));
        $this->assertSame($value, $tableInfo->table_comment);

        Schema::drop('users');
    }

    public function testGetColumnsReportsJsonColumnsAsJson()
    {
        Schema::create('users', function (Blueprint $table) {
            $table->json('options');
            $table->jsonb('settings')->nullable();
            $table->longText('bio');
        });

        $columns = collect(Schema::getColumns('users'))->keyBy('name');

        $this->assertSame('json', $columns['options']['type_name']);
        $this->assertSame('json', $columns['options']['type']);
        $this->assertSame('json', $columns['settings']['type_name']);
        $this->assertSame('longtext', $columns['bio']['type_name']);
        $this->assertSame('json', Schema::getColumnType('users', 'options'));
        $this->assertSame('longtext', Schema::getColumnType('users', 'bio'));

        Schema::drop('users');
    }
}
