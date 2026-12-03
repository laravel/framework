<?php

namespace Illuminate\Tests\Integration\Database\MariaDb;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\RequiresOperatingSystem;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;

#[RequiresOperatingSystem('Linux|Darwin')]
#[RequiresPhpExtension('pdo_mysql')]
class UpsertTest extends MariaDbTestCase
{
    protected function defineEnvironment($app)
    {
        parent::defineEnvironment($app);

        $connection = $app['config']->get('database.default');

        $app['config']->set("database.connections.{$connection}.use_upsert_alias", true);
    }

    protected function afterRefreshingDatabase()
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->string('name');
        });
    }

    protected function destroyDatabaseMigrations()
    {
        Schema::drop('users');
    }

    public function testUpsertIgnoresUpsertAliasConfiguration()
    {
        DB::table('users')->insert(['email' => 'taylor@laravel.com', 'name' => 'Taylor']);

        $affected = DB::table('users')->upsert([
            ['email' => 'taylor@laravel.com', 'name' => 'Taylor Otwell'],
            ['email' => 'jess@laravel.com', 'name' => 'Jess'],
        ], ['email'], ['name']);

        $this->assertSame(3, $affected);
        $this->assertSame('Taylor Otwell', DB::table('users')->where('email', 'taylor@laravel.com')->value('name'));
        $this->assertSame('Jess', DB::table('users')->where('email', 'jess@laravel.com')->value('name'));
    }
}
