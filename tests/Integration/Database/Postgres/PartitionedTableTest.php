<?php

namespace Illuminate\Tests\Integration\Database\Postgres;

use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;

class PartitionedTableTest extends PostgresTestCase
{
    protected function afterRefreshingDatabase(): void
    {
        DB::statement('create temporary table items (id integer, processed integer default 0) partition by list (id)');
        DB::statement('create temporary table items_one partition of items for values in (1)');
        DB::statement('create temporary table items_two partition of items for values in (2)');

        DB::table('items')->insert([['id' => 1], ['id' => 2]]);
    }

    #[DataProvider('queryTypes')]
    public function testUpdateOnlyAffectsSelectedRows(string $type)
    {
        $this->assertSame(1, $this->itemsQuery($type)->update(['processed' => 1]));
        $this->assertSame([1, 0], DB::table('items')->orderBy('id')->pluck('processed')->all());
    }

    #[DataProvider('queryTypes')]
    public function testDeleteOnlyAffectsSelectedRows(string $type)
    {
        $this->assertSame(1, $this->itemsQuery($type)->delete());
        $this->assertSame([2], DB::table('items')->pluck('id')->all());
    }

    public static function queryTypes(): array
    {
        return [['limit'], ['join']];
    }

    private function itemsQuery(string $type)
    {
        $query = DB::table('items as i');

        return $type === 'limit'
            ? $query->orderBy('i.id')->limit(1)
            : $query->join('items as j', 'i.id', '=', 'j.id')->where('j.id', 1);
    }
}
