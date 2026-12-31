<?php

namespace Illuminate\Tests\Integration\Database\MariaDb;

use Illuminate\Database\Eloquent\Attributes\Refreshes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\Attributes\RequiresDatabase;

#[RequiresDatabase('mariadb', '>=10.5.0')]
final class EloquentRefreshesReturningTest extends MariaDbTestCase
{
    protected function afterRefreshingDatabase(): void
    {
        Schema::create('refreshes_returning_users', function (Blueprint $table): void {
            $table->id();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('name')->storedAs("concat(first_name, ' ', last_name)");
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
            ['insert into `refreshes_returning_users` (`first_name`, `last_name`) values (?, ?) returning `id`, `name`, `votes`'],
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

    public function testRefreshedAttributesAreSelectedAfterUpdate(): void
    {
        $user = RefreshesReturningUser::create(['first_name' => 'Taylor', 'last_name' => 'Otwell']);

        $user->update(['first_name' => 'Abigail']);

        $this->assertSame('Abigail Otwell', $user->name);
        $this->assertSame([], $user->getDirty());
    }

    public function testInsertReturningWithMultipleRecords(): void
    {
        $users = DB::table('refreshes_returning_users')->insertReturning([
            ['first_name' => 'Taylor', 'last_name' => 'Otwell'],
            ['first_name' => 'Abigail', 'last_name' => 'Otwell'],
        ], ['id', 'name']);

        $this->assertSame([1, 2], $users->pluck('id')->all());
        $this->assertSame(['Taylor Otwell', 'Abigail Otwell'], $users->pluck('name')->all());
    }
}

#[Refreshes(['name', 'votes'])]
class RefreshesReturningUser extends Model
{
    public $timestamps = false;

    protected $table = 'refreshes_returning_users';

    protected $guarded = [];
}
