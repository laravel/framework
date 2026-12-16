<?php

namespace Illuminate\Tests\Foundation;

use Illuminate\Database\Capsule\Manager;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\Concerns\InteractsWithDatabase;
use Illuminate\Foundation\Testing\TestCase as TestingTestCase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use JMac\Testing\Double;
use JMac\Testing\Integrations\PHPUnit\VerifiesDoubles;
use Orchestra\Testbench\Concerns\CreatesApplication;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

class FoundationInteractsWithDatabaseTest extends TestCase
{
    use InteractsWithDatabase;
    use VerifiesDoubles;

    protected $table = 'products';

    protected $data = [
        'title' => 'Spark',
        'name' => 'Laravel',
    ];

    protected $connection;

    protected function setUp(): void
    {
        $this->connection = Double::for(Connection::class);
    }

    public function testSeeInDatabaseFindsResults()
    {
        $this->mockCountBuilder(true);

        $this->assertDatabaseHas($this->table, $this->data);
    }

    public function testAssertDatabaseHasSupportsModelClass()
    {
        $this->mockCountBuilder(true);

        $this->assertDatabaseHas(ProductStub::class, $this->data);
    }

    public function testAssertDatabaseHasConstrainsToModel()
    {
        $data = $this->data;

        $this->data = [
            'id' => 1,
            ...$this->data,
        ];

        $this->mockCountBuilder(true);

        $this->assertDatabaseHas(new ProductStub(['id' => 1]), $data);
    }

    public function testAssertDatabaseSupportsArrays()
    {
        $builder = Double::for(Builder::class);
        $expectedConditions = [
            ['title' => 'Spark', 'name' => 'Laravel'],
            ['title' => 'Forge', 'name' => 'Laravel'],
        ];
        $builder->expects('where')->times(2)->resolves(function ($conditions) use (&$expectedConditions, $builder) {
            $this->assertSame(array_shift($expectedConditions), $conditions);

            return $builder;
        });
        $builder->expects('exists')->times(2)->returns(true);

        $this->connection->allows('table')->with($this->table)->returns($builder);

        $this->assertDatabaseHas($this->table, [
            ['title' => 'Spark', 'name' => 'Laravel'],
            ['title' => 'Forge', 'name' => 'Laravel'],
        ]);
    }

    public function testSeeInDatabaseDoesNotFindResults()
    {
        $this->expectExceptionObject(new ExpectationFailedException('The table is empty.'));

        $this->useInMemoryConnection();

        $this->assertDatabaseHas($this->table, $this->data);
    }

    public function testSeeInDatabaseFindsNotMatchingResults()
    {
        $row = ['title' => 'Spark', 'name' => 'Forge'];

        $this->useInMemoryConnection()->table($this->table)->insert($row);

        $this->expectExceptionObject(new ExpectationFailedException('Found similar results: '.json_encode([$row], JSON_PRETTY_PRINT)));

        $this->assertDatabaseHas($this->table, $this->data);
    }

    public function testSeeInDatabaseFindsManyNotMatchingResults()
    {
        $row = ['title' => 'Spark', 'name' => 'Forge'];

        $this->useInMemoryConnection()->table($this->table)->insert(array_fill(0, 5, $row));

        $this->expectExceptionObject(new ExpectationFailedException('Found similar results: '.json_encode(array_fill(0, 3, $row), JSON_PRETTY_PRINT).' and 2 others.'));

        $this->assertDatabaseHas($this->table, $this->data);
    }

    public function testAssertDatabaseMissingSupportsArrays()
    {
        $builder = Double::for(Builder::class);
        $expectedConditions = [
            ['title' => 'Spark', 'name' => 'Laravel'],
            ['title' => 'Forge', 'name' => 'Laravel'],
        ];
        $builder->expects('where')->times(2)->resolves(function ($conditions) use (&$expectedConditions, $builder) {
            $this->assertSame(array_shift($expectedConditions), $conditions);

            return $builder;
        });
        $builder->expects('exists')->times(2)->returns(false);

        $this->connection->allows('table')->with($this->table)->returns($builder);

        $this->assertDatabaseMissing($this->table, [
            ['title' => 'Spark', 'name' => 'Laravel'],
            ['title' => 'Forge', 'name' => 'Laravel'],
        ]);
    }

    public function testDontSeeInDatabaseDoesNotFindResults()
    {
        $this->mockCountBuilder(false);

        $this->assertDatabaseMissing($this->table, $this->data);
    }

    public function testAssertDatabaseMissingSupportsModelClass()
    {
        $this->mockCountBuilder(false);

        $this->assertDatabaseMissing(ProductStub::class, $this->data);
    }

    public function testAssertDatabaseMissingConstrainsToModel()
    {
        $data = $this->data;

        $this->data = [
            'id' => 1,
            ...$this->data,
        ];

        $this->mockCountBuilder(false);

        $this->assertDatabaseMissing(new ProductStub(['id' => 1]), $data);
    }

    public function testDontSeeInDatabaseFindsResults()
    {
        $this->expectException(ExpectationFailedException::class);

        $this->useInMemoryConnection()->table($this->table)->insert($this->data);

        $this->assertDatabaseMissing($this->table, $this->data);
    }

    public function testAssertTableEntriesCount()
    {
        $this->mockCountBuilder(true);

        $this->assertDatabaseCount($this->table, 1);
    }

    public function testAssertDatabaseCountSupportModels()
    {
        $this->mockCountBuilder(true);

        $this->assertDatabaseCount(ProductStub::class, 1);
        $this->assertDatabaseCount(new ProductStub, 1);
    }

    public function testAssertDatabaseCountSupportsArraysOfTablesAndCounts()
    {
        $connection = $this->useInMemoryConnection();
        $connection->table('products')->insert([
            ['title' => 'Spark', 'name' => 'Laravel'],
            ['title' => 'Forge', 'name' => 'Laravel'],
        ]);
        $connection->table('orders')->insert(array_fill(0, 5, ['title' => 'Order']));

        $this->assertDatabaseCount([
            ProductStub::class => 2,
            OrderStub::class => 5,
        ]);
    }

    public function testAssertDatabaseEmpty()
    {
        $this->mockCountBuilder(false);

        $this->assertDatabaseEmpty(ProductStub::class);
        $this->assertDatabaseEmpty(new ProductStub);
    }

    public function testAssertDatabaseEmptySupportsArrays()
    {
        $builder = Double::for(Builder::class);
        $builder->expects('count')->times(2)->returns(0);

        $this->connection->expects('table')->with($this->table)->returns($builder);
        $this->connection->expects('table')->with('orders')->returns($builder);

        $this->assertDatabaseEmpty([ProductStub::class, OrderStub::class]);
    }

    public function testAssertTableEntriesCountWrong()
    {
        $this->expectExceptionObject(new ExpectationFailedException('Failed asserting that table [products] matches expected entries count of 3. Entries found: 1.'));
        $this->mockCountBuilder(true);

        $this->assertDatabaseCount($this->table, 3);
    }

    public function testAssertDatabaseCountWhere()
    {
        $connection = $this->useInMemoryConnection();
        $connection->table('products')->insert([
            ['title' => 'Spark', 'name' => 'Laravel'],
            ['title' => 'Forge', 'name' => 'Laravel'],
            ['title' => 'Nova', 'name' => 'Other'],
        ]);

        $this->assertDatabaseCountWhere('products', ['name' => 'Laravel'], 2);
        $this->assertDatabaseCountWhere(ProductStub::class, ['name' => 'Other'], 1);
        $this->assertDatabaseCountWhere(new ProductStub, ['name' => 'Laravel', 'title' => 'Forge'], 1);
        $this->assertDatabaseCountWhere('products', ['name' => 'Missing'], 0);
    }

    public function testAssertDatabaseCountWhereWrong()
    {
        $connection = $this->useInMemoryConnection();
        $connection->table('products')->insert([
            ['title' => 'Spark', 'name' => 'Laravel'],
            ['title' => 'Nova', 'name' => 'Other'],
        ]);

        $this->expectExceptionObject(new ExpectationFailedException('Failed asserting that table [products] matches expected entries count of 3 with the attributes {"name":"Laravel"}. Entries found: 1.'));

        $this->assertDatabaseCountWhere('products', ['name' => 'Laravel'], 3);
    }

    public function testAssertSoftDeletedSupportsArrays()
    {
        $builder = Double::for(Builder::class);
        $expectedConditions = [
            ['title' => 'Spark', 'name' => 'Laravel'],
            ['title' => 'Forge', 'name' => 'Laravel'],
        ];
        $builder->expects('where')->times(2)->resolves(function ($conditions) use (&$expectedConditions, $builder) {
            $this->assertSame(array_shift($expectedConditions), $conditions);

            return $builder;
        });
        $builder->expects('whereNotNull')->with('deleted_at')->times(2)->returns($builder);
        $builder->expects('exists')->times(2)->returns(true);

        $this->connection->allows('table')->with($this->table)->returns($builder);

        $this->assertSoftDeleted($this->table, [
            ['title' => 'Spark', 'name' => 'Laravel'],
            ['title' => 'Forge', 'name' => 'Laravel'],
        ]);
    }

    public function testAssertNotSoftDeletedSupportsArrays()
    {
        $builder = Double::for(Builder::class);
        $expectedConditions = [
            ['title' => 'Spark', 'name' => 'Laravel'],
            ['title' => 'Forge', 'name' => 'Laravel'],
        ];
        $builder->expects('where')->times(2)->resolves(function ($conditions) use (&$expectedConditions, $builder) {
            $this->assertSame(array_shift($expectedConditions), $conditions);

            return $builder;
        });
        $builder->expects('whereNull')->with('deleted_at')->times(2)->returns($builder);
        $builder->expects('exists')->times(2)->returns(true);

        $this->connection->allows('table')->with($this->table)->returns($builder);

        $this->assertNotSoftDeleted($this->table, [
            ['title' => 'Spark', 'name' => 'Laravel'],
            ['title' => 'Forge', 'name' => 'Laravel'],
        ]);
    }

    public function testAssertSoftDeletedTableSupportsIterablesWithCustomDeletedAtColumn()
    {
        $builder = Double::for(Builder::class);
        $builder->expects('where')->with($this->data)->times(2)->returns($builder);
        $builder->expects('whereNotNull')->with('removed_at')->times(2)->returns($builder);
        $builder->expects('exists')->times(2)->returns(true);

        $this->connection->expects('table')->with($this->table)->returns($builder);
        $this->connection->expects('table')->with('orders')->returns($builder);

        $this->assertSoftDeleted(['products', 'orders'], $this->data, deletedAtColumn: 'removed_at');
    }

    public function testAssertNotSoftDeletedTableSupportsIterablesWithCustomDeletedAtColumn()
    {
        $builder = Double::for(Builder::class);
        $builder->expects('where')->with($this->data)->times(2)->returns($builder);
        $builder->expects('whereNull')->with('removed_at')->times(2)->returns($builder);
        $builder->expects('exists')->times(2)->returns(true);

        $this->connection->expects('table')->with($this->table)->returns($builder);
        $this->connection->expects('table')->with('orders')->returns($builder);

        $this->assertNotSoftDeleted(['products', 'orders'], $this->data, deletedAtColumn: 'removed_at');
    }

    public function testAssertDatabaseMissingPassesWhenDoesNotFindResults()
    {
        $this->mockCountBuilder(false);

        $this->assertDatabaseMissing($this->table, $this->data);
    }

    public function testAssertDatabaseMissingFailsWhenFindsResults()
    {
        $this->expectException(ExpectationFailedException::class);

        $this->useInMemoryConnection()->table($this->table)->insert($this->data);

        $this->assertDatabaseMissing($this->table, $this->data);
    }

    public function testAssertModelMissingPassesWhenDoesNotFindModelResults()
    {
        $this->useInMemoryConnection();

        $this->assertModelMissing(new ProductStub(['id' => 1]));
    }

    public function testAssertModelMissingFailsWhenFindsModelResults()
    {
        $this->expectException(ExpectationFailedException::class);

        $this->useInMemoryConnection()->table($this->table)->insert(['id' => 1, 'title' => 'Spark', 'name' => 'Laravel']);

        $this->assertModelMissing(new ProductStub(['id' => 1]));
    }

    public function testAssertModelExistsFailsWhenDoesNotFindModelResults()
    {
        $this->expectException(ExpectationFailedException::class);

        $this->useInMemoryConnection();

        $this->assertModelExists(new ProductStub(['id' => 1]));
    }

    public function testAssertSoftDeletedInDatabaseFindsResults()
    {
        $this->mockCountBuilder(true);

        $this->assertSoftDeleted($this->table, $this->data);
    }

    public function testAssertSoftDeletedSupportModelStrings()
    {
        $this->mockCountBuilder(true);

        $this->assertSoftDeleted(ProductStub::class, $this->data);
    }

    public function testAssertSoftDeletedInDatabaseDoesNotFindResults()
    {
        $this->expectExceptionObject(new ExpectationFailedException('The table is empty.'));

        $this->useInMemoryConnection();

        $this->assertSoftDeleted($this->table, $this->data);
    }

    public function testAssertSoftDeletedInDatabaseDoesNotFindModelResults()
    {
        $this->expectExceptionObject(new ExpectationFailedException('The table is empty.'));

        $this->useInMemoryConnection();

        $this->assertSoftDeleted(new ProductStub(['id' => 1]));
    }

    public function testAssertSoftDeletedInDatabaseDoesNotFindModelWithCustomColumnResults()
    {
        $this->expectExceptionObject(new ExpectationFailedException('The table is empty.'));

        $model = new CustomProductStub(['id' => 1, 'name' => 'Laravel']);

        $this->useInMemoryConnection();

        $this->assertSoftDeleted($model, ['name' => 'Tailwind']);
    }

    public function testAssertSoftDeletedInDatabaseDoesNotFindModePassedViaFcnWithCustomColumnResults()
    {
        $this->expectExceptionObject(new ExpectationFailedException('The table is empty.'));

        $model = new CustomProductStub(['id' => 1, 'name' => 'Laravel']);

        $this->useInMemoryConnection();

        $this->assertSoftDeleted(CustomProductStub::class, ['id' => $model->id]);
    }

    public function testAssertNotSoftDeletedInDatabaseFindsResults()
    {
        $this->mockCountBuilder(true);

        $this->assertNotSoftDeleted($this->table, $this->data);
    }

    public function testAssertNotSoftDeletedSupportModelStrings()
    {
        $this->mockCountBuilder(true);

        $this->assertNotSoftDeleted(ProductStub::class, $this->data);
    }

    public function testAssertNotSoftDeletedOnlyFindsMatchingModels()
    {
        $this->expectExceptionObject(new ExpectationFailedException('Failed asserting that any existing row'));

        $this->useInMemoryConnection();

        $this->assertNotSoftDeleted(ProductStub::class, $this->data);
    }

    public function testAssertNotSoftDeletedInDatabaseDoesNotFindResults()
    {
        $this->expectExceptionObject(new ExpectationFailedException('The table is empty.'));

        $this->useInMemoryConnection();

        $this->assertNotSoftDeleted($this->table, $this->data);
    }

    public function testAssertNotSoftDeletedInDatabaseDoesNotFindModelResults()
    {
        $this->expectExceptionObject(new ExpectationFailedException('The table is empty.'));

        $this->useInMemoryConnection();

        $this->assertNotSoftDeleted(new ProductStub(['id' => 1]));
    }

    public function testAssertNotSoftDeletedInDatabaseDoesNotFindModelWithCustomColumnResults()
    {
        $this->expectExceptionObject(new ExpectationFailedException('The table is empty.'));

        $model = new CustomProductStub(['id' => 1, 'name' => 'Laravel']);

        $this->useInMemoryConnection();

        $this->assertNotSoftDeleted($model, ['name' => 'Tailwind']);
    }

    public function testAssertNotSoftDeletedInDatabaseDoesNotFindModelPassedViaFcnWithCustomColumnResults()
    {
        $this->expectExceptionObject(new ExpectationFailedException('The table is empty.'));

        $model = new CustomProductStub(['id' => 1, 'name' => 'Laravel']);

        $this->useInMemoryConnection();

        $this->assertNotSoftDeleted(CustomProductStub::class, ['id' => $model->id]);
    }

    public function testAssertExistsPassesWhenFindsResults()
    {
        $this->useInMemoryConnection()->table($this->table)->insert(['id' => 1, 'title' => 'Spark', 'name' => 'Laravel']);

        $this->assertModelExists(new ProductStub(['id' => 1]));
    }

    public function testGetTableNameFromModel()
    {
        $this->assertEquals($this->table, $this->getTable(ProductStub::class));
        $this->assertEquals($this->table, $this->getTable(new ProductStub));
        $this->assertEquals($this->table, $this->getTable($this->table));
        $this->assertSame('all_products', $this->getTable((new ProductStub)->setTable('all_products')));
    }

    public function testGetTableConnectionNameFromModel()
    {
        $this->assertNull($this->getTableConnection(ProductStub::class));
        $this->assertNull($this->getTableConnection(new ProductStub));
        $this->assertSame('mysql', $this->getTableConnection((new ProductStub)->setConnection('mysql')));
    }

    public function testGetTableCustomizedDeletedAtColumnName()
    {
        $this->assertSame('trashed_at', $this->getDeletedAtColumn(CustomProductStub::class));
        $this->assertSame('trashed_at', $this->getDeletedAtColumn(new CustomProductStub()));
    }

    public function testExpectsDatabaseQueryCount()
    {
        $case = new class('foo') extends TestingTestCase
        {
            use CreatesApplication;

            public function testExpectsDatabaseQueryCount()
            {
                $this->expectsDatabaseQueryCount(0);
            }
        };

        $case->setUp();
        $case->testExpectsDatabaseQueryCount();
        $case->tearDown();

        $case = new class('foo') extends TestingTestCase
        {
            use CreatesApplication;

            public function testExpectsDatabaseQueryCount()
            {
                $this->expectsDatabaseQueryCount(3);
            }
        };

        $case->setUp();
        $case->testExpectsDatabaseQueryCount();

        try {
            $case->tearDown();
            $this->fail();
        } catch (ExpectationFailedException $e) {
            $this->assertSame("Expected 3 database queries on the [testing] connection. 0 occurred.\nFailed asserting that 0 is identical to 3.", $e->getMessage());
        }

        $case = new class('foo') extends TestingTestCase
        {
            use CreatesApplication;

            public function testExpectsDatabaseQueryCount()
            {
                $this->expectsDatabaseQueryCount(3);

                DB::pretend(function ($db): void {
                    $db->table('foo')->count();
                    $db->table('foo')->count();
                    $db->table('foo')->count();
                    $db->table('foo')->count();
                });
            }
        };

        $case->setUp();
        $case->testExpectsDatabaseQueryCount();

        try {
            $case->tearDown();
            $this->fail();
        } catch (ExpectationFailedException $e) {
            $this->assertSame("Expected 3 database queries on the [testing] connection. 4 occurred.\nFailed asserting that 4 is identical to 3.", $e->getMessage());
        }

        $case = new class('foo') extends TestingTestCase
        {
            use CreatesApplication;

            public function testExpectsDatabaseQueryCount()
            {
                $this->expectsDatabaseQueryCount(4);
                $this->expectsDatabaseQueryCount(1, 'mysql');

                DB::pretend(function ($db): void {
                    $db->table('foo')->count();
                    $db->table('foo')->count();
                    $db->table('foo')->count();
                });

                DB::connection('mysql')->pretend(function ($db): void {
                    $db->table('foo')->count();
                });
            }
        };

        $case->setUp();
        $case->testExpectsDatabaseQueryCount();
        $case->tearDown();
    }

    protected function mockCountBuilder($existsResult, $deletedAtColumn = 'deleted_at', $countResult = null)
    {
        $builder = Double::for(Builder::class);

        $countResult = Arr::wrap($countResult);
        $countResult = ! empty($countResult) ? $countResult : [$existsResult ? 1 : 0];

        $key = array_key_first($this->data);
        $value = $this->data[$key];

        $builder->allows('where')->with($key, $value)->returns($builder);

        $builder->allows('select')->with(array_keys($this->data))->returns($builder);

        $builder->allows('limit')->returns($builder);

        $builder->allows('where')->with($this->data)->returns($builder);

        $builder->allows('whereNotNull')->with($deletedAtColumn)->returns($builder);

        $builder->allows('whereNull')->with($deletedAtColumn)->returns($builder);

        $builder->allows('exists')->returns($existsResult);

        $builder->allows('count')->returns(...$countResult);

        $this->connection->allows('table')->with($this->table)->returns($builder);

        return $builder;
    }

    protected function getConnection()
    {
        return $this->connection;
    }

    protected function useInMemoryConnection()
    {
        $capsule = new Manager;
        $capsule->addConnection(['driver' => 'sqlite', 'database' => ':memory:']);

        $this->connection = $capsule->getConnection();

        $this->connection->getSchemaBuilder()->create('products', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('title')->nullable();
            $table->string('name')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->timestamp('trashed_at')->nullable();
        });

        $this->connection->getSchemaBuilder()->create('orders', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('title')->nullable();
            $table->string('name')->nullable();
            $table->timestamp('deleted_at')->nullable();
        });

        return $this->connection;
    }
}

class ProductStub extends Model
{
    use SoftDeletes;

    protected $table = 'products';

    protected $guarded = [];
}

class CustomProductStub extends ProductStub
{
    const DELETED_AT = 'trashed_at';
}

class OrderStub extends Model
{
    protected $table = 'orders';

    protected $guarded = [];
}
