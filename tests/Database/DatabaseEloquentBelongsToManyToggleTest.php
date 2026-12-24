<?php

namespace Illuminate\Tests\Database;

use Illuminate\Database\Capsule\Manager as DB;
use Illuminate\Database\Eloquent\Model as Eloquent;
use PHPUnit\Framework\TestCase;

final class DatabaseEloquentBelongsToManyToggleTest extends TestCase
{
    protected function setUp(): void
    {
        $db = new DB;

        $db->addConnection([
            'driver' => 'sqlite',
            'database' => ':memory:',
        ]);

        $db->bootEloquent();
        $db->setAsGlobal();

        $this->createSchema();
    }

    protected function createSchema(): void
    {
        $this->schema()->create('users', function ($table): void {
            $table->increments('id');
        });

        $this->schema()->create('roles', function ($table): void {
            $table->increments('id');
            $table->string('name');
        });

        $this->schema()->create('role_user', function ($table): void {
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('role_id');
        });
    }

    protected function tearDown(): void
    {
        $this->schema()->drop('users');
        $this->schema()->drop('roles');
        $this->schema()->drop('role_user');
    }

    public function testToggleOnlyReadsRequestedPivotRows(): void
    {
        $user = ToggleTestUser::create();

        $rows = [];
        for ($id = 1; $id <= 50; $id++) {
            $rows[] = ['user_id' => $user->id, 'role_id' => $id];
        }
        DB::table('role_user')->insert($rows);

        DB::enableQueryLog();

        $changes = $user->roles()->toggle([25], false);

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertSame([25], $changes['detached']);
        $this->assertSame([], $changes['attached']);
        $this->assertSame(49, DB::table('role_user')->count());
        $this->assertTrue(DB::table('role_user')->where('role_id', 25)->doesntExist());
        $this->assertTrue(DB::table('role_user')->where('role_id', 24)->exists());

        $pivotSelects = array_values(array_filter(
            $queries,
            fn (array $query): bool => str_contains($query['query'], 'select "role_id" from "role_user"')
        ));

        $this->assertCount(1, $pivotSelects);
        $this->assertStringContainsString('"role_user"."role_id" in (?)', $pivotSelects[0]['query']);
        $this->assertSame([$user->id, 25], $pivotSelects[0]['bindings']);
    }

    public function testToggleAttachesNewIdsWithoutReadingExistingPivotRows(): void
    {
        $user = ToggleTestUser::create();
        DB::table('role_user')->insert([
            ['user_id' => $user->id, 'role_id' => 1],
            ['user_id' => $user->id, 'role_id' => 2],
        ]);

        $changes = $user->roles()->toggle([3], false);

        $this->assertSame([], $changes['detached']);
        $this->assertSame([3], $changes['attached']);
        $this->assertSame(3, DB::table('role_user')->where('user_id', $user->id)->count());
    }

    protected function connection(): \Illuminate\Database\ConnectionInterface
    {
        return Eloquent::getConnectionResolver()->connection();
    }

    protected function schema()
    {
        return $this->connection()->getSchemaBuilder();
    }
}

class ToggleTestUser extends Eloquent
{
    protected $table = 'users';
    public $timestamps = false;

    public function roles(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(ToggleTestRole::class, 'role_user', 'user_id', 'role_id');
    }
}

class ToggleTestRole extends Eloquent
{
    protected $table = 'roles';
    public $timestamps = false;
}
