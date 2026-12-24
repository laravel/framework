<?php

namespace Illuminate\Tests\Integration\Database;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Pagination\Cursor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class EloquentCursorPaginateTest extends DatabaseTestCase
{
    protected function afterRefreshingDatabase(): void
    {
        Schema::create('test_posts', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('title')->nullable();
            $table->unsignedInteger('user_id')->nullable();
            $table->timestamps();
        });

        Schema::create('test_users', function ($table): void {
            $table->increments('id');
            $table->string('name')->nullable();
            $table->timestamps();
        });
    }

    public function testCursorPaginationOnTopOfColumns(): void
    {
        for ($i = 1; $i <= 16; $i++) {
            $posts[] = [
                'title' => 'Title '.$i,
            ];
        }
        TestPost::fillAndInsert($posts);

        $this->assertCount(15, TestPost::cursorPaginate(15, ['id', 'title']));
    }

    public function testPaginationWithUnion(): void
    {
        TestPost::fillAndInsert([
            ['title' => 'Hello world', 'user_id' => 1],
            ['title' => 'Goodbye world', 'user_id' => 2],
            ['title' => 'Howdy', 'user_id' => 3],
            ['title' => '4th', 'user_id' => 4],
        ]);

        $table1 = TestPost::query()->whereIn('user_id', [1, 2]);
        $table2 = TestPost::query()->whereIn('user_id', [3, 4]);

        $result = $table1->unionAll($table2)
            ->orderBy('user_id', 'desc')
            ->cursorPaginate(1);

        $this->assertSame(['user_id'], $result->getOptions()['parameters']);
    }

    public function testPaginationWithDistinct(): void
    {
        for ($i = 1; $i <= 3; $i++) {
            $posts[] = ['title' => 'Hello world'];
            $posts[] = ['title' => 'Goodbye world'];
        }
        TestPost::fillAndInsert($posts);

        $query = TestPost::query()->distinct();

        $this->assertCount(6, $query->get());
        $this->assertEquals(6, $query->count());
        $this->assertCount(6, $query->cursorPaginate()->items());
    }

    public function testPaginationWithWhereClause(): void
    {
        for ($i = 1; $i <= 3; $i++) {
            $posts[] = ['title' => 'Hello world', 'user_id' => null];
            $posts[] = ['title' => 'Goodbye world', 'user_id' => 2];
        }
        TestPost::fillAndInsert($posts);

        $query = TestPost::query()->whereNull('user_id');

        $this->assertCount(3, $query->get());
        $this->assertEquals(3, $query->count());
        $this->assertCount(3, $query->cursorPaginate()->items());
    }

    public function testPaginationWithHasClause(): void
    {
        TestUser::fillAndInsert([[], [], []]);

        for ($i = 1; $i <= 3; $i++) {
            $posts[] = ['title' => 'Hello world', 'user_id' => null];
            $posts[] = ['title' => 'Goodbye world', 'user_id' => 2];
            $posts[] = ['title' => 'Howdy', 'user_id' => 3];
        }
        TestPost::fillAndInsert($posts);

        $query = TestUser::query()->has('posts');

        $this->assertCount(2, $query->get());
        $this->assertEquals(2, $query->count());
        $this->assertCount(2, $query->cursorPaginate()->items());
    }

    public function testPaginationWithWhereHasClause(): void
    {
        TestUser::fillAndInsert([[], [], []]);
        for ($i = 1; $i <= 3; $i++) {
            $posts[] = ['title' => 'Hello world', 'user_id' => null];
            $posts[] = ['title' => 'Goodbye world', 'user_id' => 2];
            $posts[] = ['title' => 'Howdy', 'user_id' => 3];
        }
        TestPost::fillAndInsert($posts);

        $query = TestUser::query()->whereHas('posts', function ($query): void {
            $query->where('title', 'Howdy');
        });

        $this->assertCount(1, $query->get());
        $this->assertEquals(1, $query->count());
        $this->assertCount(1, $query->cursorPaginate()->items());
    }

    public function testPaginationWithWhereExistsClause(): void
    {
        TestUser::fillAndInsert([[], [], []]);
        for ($i = 1; $i <= 3; $i++) {
            $posts[] = ['title' => 'Hello world', 'user_id' => null];
            $posts[] = ['title' => 'Goodbye world', 'user_id' => 2];
            $posts[] = ['title' => 'Howdy', 'user_id' => 3];
        }
        TestPost::fillAndInsert($posts);

        $query = TestUser::query()->whereExists(function ($query): void {
            $query->select(DB::raw(1))
                ->from('test_posts')
                ->whereColumn('test_posts.user_id', 'test_users.id');
        });

        $this->assertCount(2, $query->get());
        $this->assertEquals(2, $query->count());
        $this->assertCount(2, $query->cursorPaginate()->items());
    }

    public function testPaginationWithMultipleWhereClauses(): void
    {
        TestUser::fillAndInsert([[], [], [], []]);
        for ($i = 1; $i <= 4; $i++) {
            $posts[] = ['title' => 'Hello world', 'user_id' => null];
            $posts[] = ['title' => 'Goodbye world', 'user_id' => 2];
            $posts[] = ['title' => 'Howdy', 'user_id' => 3];
            $posts[] = ['title' => 'Howdy', 'user_id' => 4];
        }
        TestPost::fillAndInsert($posts);

        $query = TestUser::query()->whereExists(function ($query): void {
            $query->select(DB::raw(1))
                ->from('test_posts')
                ->whereColumn('test_posts.user_id', 'test_users.id');
        })->whereHas('posts', function ($query): void {
            $query->where('title', 'Howdy');
        })->where('id', '<', 5)->orderBy('id');

        $clonedQuery = $query->clone();
        $anotherQuery = $query->clone();

        $this->assertEquals(2, $query->get()->count());
        $this->assertEquals(2, $query->count());
        $this->assertCount(2, $query->cursorPaginate()->items());
        $this->assertCount(1, $clonedQuery->cursorPaginate(1)->items());
        $this->assertCount(
            1,
            $anotherQuery->cursorPaginate(5, ['*'], 'cursor', new Cursor(['id' => 3]))
                ->items()
        );
    }

    public function testPaginationWithOrWhereClause(): void
    {
        TestPost::fillAndInsert([
            ['title' => 'Laravel', 'user_id' => 1],
            ['title' => 'Other', 'user_id' => 2],
            ['title' => 'Laravel', 'user_id' => 1],
            ['title' => 'Other', 'user_id' => 2],
            ['title' => 'Laravel', 'user_id' => 1],
            ['title' => 'Other', 'user_id' => 3],
        ]);

        $query = TestPost::query()->where('title', 'Laravel')->orWhere('user_id', 2)->orderBy('id');

        $first = $query->clone()->cursorPaginate(2);
        $second = $query->clone()->cursorPaginate(2, cursor: $first->nextCursor());
        $third = $query->clone()->cursorPaginate(2, cursor: $second->nextCursor());
        $previous = $query->clone()->cursorPaginate(2, cursor: $third->previousCursor());

        $this->assertSame([1, 2], $first->pluck('id')->all());
        $this->assertSame([3, 4], $second->pluck('id')->all());
        $this->assertSame([5], $third->pluck('id')->all());
        $this->assertFalse($third->hasMorePages());
        $this->assertSame([3, 4], $previous->pluck('id')->all());
    }

    public function testPaginationWithOrWhereClausesInUnion(): void
    {
        TestPost::fillAndInsert([
            ['title' => 'Laravel', 'user_id' => 1],
            ['title' => 'Other', 'user_id' => 2],
            ['title' => 'Laravel', 'user_id' => 3],
            ['title' => 'Other', 'user_id' => 4],
        ]);

        $query = fn () => TestPost::query()->where('user_id', 1)->orWhere('user_id', 2)->unionAll(
            TestPost::query()->where('user_id', 3)->orWhere('user_id', 4)
        )->orderBy('id');

        $first = $query()->cursorPaginate(3);
        $second = $query()->cursorPaginate(3, cursor: $first->nextCursor());

        $this->assertSame([1, 2, 3], $first->pluck('id')->all());
        $this->assertSame([4], $second->pluck('id')->all());
    }

    public function testPaginationWithMultipleUnionAndMultipleWhereClauses(): void
    {
        TestPost::fillAndInsert([
            ['title' => 'Post A', 'user_id' => 100],
            ['title' => 'Post B', 'user_id' => 101],
        ]);

        $table1 = TestPost::select(['id', 'title', 'user_id'])->where('user_id', 100);
        $table2 = TestPost::select(['id', 'title', 'user_id'])->where('user_id', 101);
        $table3 = TestPost::select(['id', 'title', 'user_id'])->where('user_id', 101);

        $columns = ['id'];
        $cursorName = 'cursor-name';
        $cursor = new Cursor(['id' => 1]);

        $result = $table1->toBase()
            ->union($table2->toBase())
            ->union($table3->toBase())
            ->orderBy('id', 'asc')
            ->cursorPaginate(1, $columns, $cursorName, $cursor);

        $this->assertSame(['id'], $result->getOptions()['parameters']);

        $postB = $table2->where('id', '>', 1)->first();
        $this->assertSame('Post B', $postB->title, 'Expect `Post B` is the result of the second query');

        $this->assertCount(1, $result->items(), 'Expect cursor paginated query should have 1 result');
        $this->assertSame('Post B', current($result->items())->title, 'Expect the paginated query would return `Post B`');
    }

    public function testPaginationWithMultipleAliases(): void
    {
        TestUser::fillAndInsert([
            ['name' => 'A (user)'],
            ['name' => 'C (user)'],
        ]);

        TestPost::fillAndInsert([['title' => 'B (post)'], ['title' => 'D (post)']]);

        $table1 = TestPost::select(['title as alias']);
        $table2 = TestUser::select(['name as alias']);

        $columns = ['alias'];
        $cursorName = 'cursor-name';
        $cursor = new Cursor(['alias' => 'A (user)']);

        $result = $table1->toBase()
            ->union($table2->toBase())
            ->orderBy('alias', 'asc')
            ->cursorPaginate(1, $columns, $cursorName, $cursor);

        $this->assertSame(['alias'], $result->getOptions()['parameters']);

        $this->assertCount(1, $result->items(), 'Expect cursor paginated query should have 1 result');
        $this->assertSame('B (post)', current($result->items())->alias, 'Expect the paginated query would return `B (post)`');
    }

    public function testPaginationWithMultipleAliasesAndMultipleOrders(): void
    {
        TestUser::fillAndInsert([['name' => 'A'], ['name' => 'C']]);
        TestPost::fillAndInsert([['title' => 'A', 'user_id' => 2], ['title' => 'B', 'user_id' => 1]]);

        $table1 = TestPost::select(['title as label', 'user_id as rank']);
        $table2 = TestUser::select(['name as label', 'id as rank']);

        $result = $table1->toBase()
            ->union($table2->toBase())
            ->orderBy('label')
            ->orderBy('rank')
            ->cursorPaginate(1, ['*'], 'cursor', new Cursor(['label' => 'A', 'rank' => 1]));

        $this->assertCount(1, $result->items());
        $this->assertSame('A', current($result->items())->label);
        $this->assertEquals(2, current($result->items())->rank);
    }

    public function testPaginationOrderedByRawColumnWithoutParentheses(): void
    {
        TestPost::fillAndInsert([
            ['title' => 'a', 'user_id' => 5],
            ['title' => 'b', 'user_id' => 1],
            ['title' => 'c', 'user_id' => 9],
            ['title' => 'd', 'user_id' => 2],
            ['title' => 'e', 'user_id' => 2],
        ]);

        foreach (['asc' => ['b', 'd', 'e', 'a', 'c'], 'desc' => ['c', 'a', 'd', 'e', 'b']] as $direction => $expected) {
            $query = fn () => TestPost::select('id', 'title')->selectRaw('user_id * 10 as score')
                ->orderBy('score', $direction)
                ->orderBy('id');

            $first = $query()->cursorPaginate(2);
            $second = $query()->cursorPaginate(2, ['*'], 'cursor', $first->nextCursor());
            $third = $query()->cursorPaginate(2, ['*'], 'cursor', $second->nextCursor());

            $this->assertSame($expected, collect([$first, $second, $third])->flatMap->items()->pluck('title')->all());
            $this->assertFalse($third->hasMorePages());

            $previous = $query()->cursorPaginate(2, ['*'], 'cursor', $third->previousCursor());

            $this->assertSame(array_slice($expected, 2, 2), collect($previous->items())->pluck('title')->all());
        }
    }

    public function testPaginationWithUnionAndAliasedExpressions(): void
    {
        TestUser::fillAndInsert([['name' => 'alpha'], ['name' => 'bravo']]);
        TestPost::fillAndInsert([['title' => 'bravo'], ['title' => 'charlie']]);

        $query = fn ($direction) => TestPost::select('test_posts.id')->selectRaw('UPPER(test_posts.title) as label')->toBase()
            ->unionAll(TestUser::select('test_users.id')->selectRaw('UPPER(test_users.name) as label')->toBase())
            ->orderBy('label', $direction)
            ->orderBy('id', $direction);

        $first = $query('asc')->cursorPaginate(2);
        $second = $query('asc')->cursorPaginate(2, ['*'], 'cursor', $first->nextCursor());

        $this->assertSame(['BRAVO', 'CHARLIE'], collect($second->items())->pluck('label')->all());
        $this->assertEquals([2, 2], collect($second->items())->pluck('id')->all());

        $first = $query('desc')->cursorPaginate(2);
        $second = $query('desc')->cursorPaginate(2, ['*'], 'cursor', $first->nextCursor());

        $this->assertSame(['BRAVO', 'ALPHA'], collect($second->items())->pluck('label')->all());
        $this->assertEquals([1, 1], collect($second->items())->pluck('id')->all());
    }

    public function testPaginationWithAliasedOrderBy(): void
    {
        TestUser::fillAndInsert([[], [], [], [], [], []]);

        $query = TestUser::query()->select('id as user_id')->orderBy('user_id');
        $clonedQuery = $query->clone();
        $anotherQuery = $query->clone();

        $this->assertCount(6, $query->get());
        $this->assertEquals(6, $query->count());
        $this->assertCount(6, $query->cursorPaginate()->items());
        $this->assertCount(3, $clonedQuery->cursorPaginate(3)->items());
        $this->assertCount(
            4,
            $anotherQuery->cursorPaginate(10, ['*'], 'cursor', new Cursor(['user_id' => 2]))
                ->items()
        );
    }

    public function testPaginationWithDistinctColumnsAndSelect(): void
    {
        for ($i = 1; $i <= 3; $i++) {
            $posts[] = ['title' => 'Hello world'];
            $posts[] = ['title' => 'Goodbye world'];
        }
        TestPost::fillAndInsert($posts);

        $query = TestPost::query()->orderBy('title')->distinct('title')->select('title');

        $this->assertCount(2, $query->get());
        $this->assertEquals(2, $query->count());
        $this->assertCount(2, $query->cursorPaginate()->items());
    }

    public function testPaginationWithDistinctColumnsAndSelectAndJoin(): void
    {
        TestUser::fillAndInsert([[], [], [], [], []]);
        $users = TestUser::query()->get();
        for ($i = 1; $i <= 5; $i++) {
            $user = $users[$i - 1];

            for ($j = 1; $j <= 10; $j++) {
                $posts[] = [
                    'title' => 'Title '.$i,
                    'user_id' => $user->id,
                ];
            }
        }
        TestPost::fillAndInsert($posts);

        $query = TestUser::query()->join('test_posts', 'test_posts.user_id', '=', 'test_users.id')
            ->distinct('test_users.id')->select('test_users.*');

        $this->assertCount(5, $query->get());
        $this->assertEquals(5, $query->count());
        $this->assertCount(5, $query->cursorPaginate()->items());
    }

    public function testLatestAndOldestPaginationWithJoin(): void
    {
        $user = TestUser::create(['name' => 'Taylor']);

        for ($i = 1; $i <= 3; $i++) {
            TestPost::create(['title' => 'Title '.$i, 'user_id' => $user->id, 'created_at' => now()->startOfSecond()->addMinutes($i)]);
        }

        $query = fn () => TestPost::query()
            ->join('test_users', 'test_users.id', '=', 'test_posts.user_id')
            ->select('test_posts.*');

        $firstPage = $query()->latest()->cursorPaginate(2);
        $secondPage = $query()->latest()->cursorPaginate(2, ['*'], 'cursor', $firstPage->nextCursor());

        $this->assertSame(['Title 3', 'Title 2'], $firstPage->pluck('title')->all());
        $this->assertSame(['Title 1'], $secondPage->pluck('title')->all());

        $firstPage = $query()->oldest()->cursorPaginate(2);
        $secondPage = $query()->oldest()->cursorPaginate(2, ['*'], 'cursor', $firstPage->nextCursor());

        $this->assertSame(['Title 1', 'Title 2'], $firstPage->pluck('title')->all());
        $this->assertSame(['Title 3'], $secondPage->pluck('title')->all());
    }

    public function testLatestAndOldestWithJoinFromSubquery(): void
    {
        $user = TestUser::create(['name' => 'Taylor']);

        for ($i = 1; $i <= 3; $i++) {
            TestPost::create(['title' => 'Title '.$i, 'user_id' => $user->id, 'created_at' => now()->startOfSecond()->addMinutes($i)]);
        }

        $query = fn () => TestPost::query()
            ->fromSub(TestPost::query(), 'posts')
            ->joinSub(TestUser::query()->select('id', 'name'), 'users', 'users.id', '=', 'posts.user_id')
            ->select('posts.*');

        $this->assertSame(['Title 3', 'Title 2', 'Title 1'], $query()->latest()->pluck('title')->all());
        $this->assertSame(['Title 1', 'Title 2', 'Title 3'], $query()->oldest()->pluck('title')->all());
    }
}

class TestPost extends Model
{
    protected $guarded = [];
}

class TestUser extends Model
{
    protected $guarded = [];

    public function posts()
    {
        return $this->hasMany(TestPost::class, 'user_id');
    }
}
