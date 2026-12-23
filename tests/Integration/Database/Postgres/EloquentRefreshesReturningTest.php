<?php

namespace Illuminate\Tests\Integration\Database\Postgres;

use Illuminate\Database\Eloquent\Attributes\Refreshes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class EloquentRefreshesReturningTest extends PostgresTestCase
{
    protected function afterRefreshingDatabase(): void
    {
        if (version_compare(DB::getServerVersion(), '12', '<')) {
            $this->markTestSkipped('Generated columns require PostgreSQL 12 or later.');
        }

        Schema::create('refreshes_returning_users', function (Blueprint $table): void {
            $table->id();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('name')->storedAs("first_name || ' ' || last_name");
            $table->integer('votes')->default(5);
        });
    }

    protected function destroyDatabaseMigrations(): void
    {
        Schema::dropIfExists('refreshes_returning_users');
    }

    public function testRefreshedAttributesAreReturnedFromInsert(): void
    {
        DB::enableQueryLog();

        $user = RefreshesReturningUser::create(['first_name' => 'Taylor', 'last_name' => 'Otwell']);

        $this->assertSame(
            ['insert into "refreshes_returning_users" ("first_name", "last_name") values (?, ?) returning "id", "name", "votes"'],
            array_column(DB::getQueryLog(), 'query'),
        );
        $this->assertSame([
            'first_name' => 'Taylor',
            'last_name' => 'Otwell',
            'id' => 1,
            'name' => 'Taylor Otwell',
            'votes' => 5,
        ], $user->getAttributes());
        $this->assertSame([], $user->getDirty());
    }

    public function testRefreshedAttributesAreReturnedFromUpdate(): void
    {
        $user = RefreshesReturningUser::create(['first_name' => 'Taylor', 'last_name' => 'Otwell']);

        DB::enableQueryLog();

        $user->update(['first_name' => 'Abigail']);

        $this->assertSame(
            ['update "refreshes_returning_users" set "first_name" = ? where "id" = ? returning "name", "votes"'],
            array_column(DB::getQueryLog(), 'query'),
        );
        $this->assertSame('Abigail Otwell', $user->name);
        $this->assertSame(5, $user->votes);
        $this->assertSame(['first_name' => 'Abigail', 'name' => 'Abigail Otwell'], $user->getChanges());
        $this->assertSame([], $user->getDirty());
    }
}

#[Refreshes(['name', 'votes'])]
class RefreshesReturningUser extends Model
{
    public $timestamps = false;

    protected $table = 'refreshes_returning_users';

    protected $guarded = [];
}
