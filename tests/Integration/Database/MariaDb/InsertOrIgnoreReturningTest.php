<?php

declare(strict_types=1);

namespace Illuminate\Tests\Integration\Database\MariaDb;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\RequiresOperatingSystem;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;

#[RequiresOperatingSystem('Linux|Darwin')]
#[RequiresPhpExtension('pdo_mysql')]
class InsertOrIgnoreReturningTest extends MariaDbTestCase
{
    protected function afterRefreshingDatabase(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('email')->unique();
            $table->string('name');
        });
    }

    protected function destroyDatabaseMigrations(): void
    {
        Schema::drop('users');
    }

    public function testInsertOrIgnoreReturningOnlyReturnsInsertedRows()
    {
        DB::table('users')->insert(['email' => 'taylor@laravel.com', 'name' => 'Taylor']);

        $result = DB::table('users')->insertOrIgnoreReturning([
            ['email' => 'taylor@laravel.com', 'name' => 'Duplicate'],
            ['email' => 'jess@laravel.com', 'name' => 'Jess'],
        ], ['id', 'email']);

        $this->assertCount(1, $result);
        $this->assertSame('jess@laravel.com', $result->first()->email);
        $this->assertSame(DB::table('users')->where('email', 'jess@laravel.com')->value('id'), $result->first()->id);
        $this->assertSame('Taylor', DB::table('users')->where('email', 'taylor@laravel.com')->value('name'));
    }

    public function testInsertOrIgnoreReturningReturnsEmptyCollectionWhenAllRowsAreIgnored()
    {
        DB::table('users')->insert(['email' => 'taylor@laravel.com', 'name' => 'Taylor']);

        $result = DB::table('users')->insertOrIgnoreReturning(['email' => 'taylor@laravel.com', 'name' => 'Duplicate']);

        $this->assertTrue($result->isEmpty());
        $this->assertSame(1, DB::table('users')->count());
    }
}
