<?php

namespace Illuminate\Tests\Integration\Database;

use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Events\ModelsPruned;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use LogicException;

final class EloquentMassPrunableTest extends DatabaseTestCase
{
    protected function afterRefreshingDatabase(): void
    {
        collect([
            'mass_prunable_test_models',
            'mass_prunable_soft_delete_test_models',
            'mass_prunable_scoped_soft_delete_test_models',
            'mass_prunable_test_model_missing_prunable_methods',
        ])->each(function ($table): void {
            Schema::create($table, function (Blueprint $table): void {
                $table->increments('id');
                $table->string('name')->nullable();
                $table->softDeletes();
                $table->boolean('pruned')->default(false);
                $table->timestamps();
            });
        });
    }

    public function testPrunableMethodMustBeImplemented(): void
    {
        $this->expectExceptionObject(new LogicException('Please implement'));

        MassPrunableTestModelMissingPrunableMethod::create()->pruneAll();
    }

    public function testPrunesRecords(): void
    {
        Event::fake();

        collect(range(1, 5000))->map(function ($id): array {
            return ['name' => 'foo'];
        })->chunk(200)->each(function ($chunk): void {
            MassPrunableTestModel::insert($chunk->all());
        });

        $count = (new MassPrunableTestModel)->pruneAll();

        $this->assertEquals(1500, $count);
        Event::assertDispatchedTimes(ModelsPruned::class, 2);
        $this->assertEquals(3500, MassPrunableTestModel::count());
    }

    public function testPrunesSoftDeletedRecords(): void
    {
        Event::fake();

        collect(range(1, 5000))->map(function ($id): array {
            return ['deleted_at' => Carbon::now()];
        })->chunk(200)->each(function ($chunk): void {
            MassPrunableSoftDeleteTestModel::insert($chunk->all());
        });

        $count = (new MassPrunableSoftDeleteTestModel)->pruneAll();

        $this->assertEquals(3000, $count);
        Event::assertDispatchedTimes(ModelsPruned::class, 3);
        $this->assertEquals(0, MassPrunableSoftDeleteTestModel::count());
        $this->assertEquals(2000, MassPrunableSoftDeleteTestModel::withTrashed()->count());
    }

    public function testPruningSoftDeletableModelsRespectsGlobalScopes(): void
    {
        $this->insertScopedModels();

        // Use a small chunk size to ensure the scopes are applied to every chunk...
        $count = (new MassPrunableScopedSoftDeleteTestModel)->pruneAll(chunkSize: 1);

        $this->assertSame(2, $count);
        $this->assertSame(['bar', 'bar'], $this->remainingScopedModelNames());
    }

    public function testPruningSoftDeletableModelsAllowsGlobalScopesToBeRemoved(): void
    {
        $this->insertScopedModels();

        $count = (new MassPrunableUnscopedSoftDeleteTestModel)->pruneAll();

        $this->assertSame(4, $count);
        $this->assertSame([], $this->remainingScopedModelNames());
    }

    protected function insertScopedModels(): void
    {
        MassPrunableScopedSoftDeleteTestModel::insert([
            ['name' => 'foo', 'deleted_at' => null],
            ['name' => 'foo', 'deleted_at' => Carbon::now()],
            ['name' => 'bar', 'deleted_at' => null],
            ['name' => 'bar', 'deleted_at' => Carbon::now()],
        ]);
    }

    protected function remainingScopedModelNames(): array
    {
        return MassPrunableScopedSoftDeleteTestModel::withoutGlobalScopes()->pluck('name')->all();
    }
}

class MassPrunableTestModel extends Model
{
    use MassPrunable;

    public function prunable()
    {
        return $this->where('id', '<=', 1500);
    }
}

class MassPrunableSoftDeleteTestModel extends Model
{
    use MassPrunable, SoftDeletes;

    public function prunable()
    {
        return $this->where('id', '<=', 3000);
    }
}

class MassPrunableScopedSoftDeleteTestModel extends Model
{
    use MassPrunable, SoftDeletes;

    protected $table = 'mass_prunable_scoped_soft_delete_test_models';

    protected static function booted()
    {
        static::addGlobalScope('foo', fn ($query) => $query->where('name', 'foo'));
    }

    public function prunable()
    {
        return $this->where('id', '<=', 3000);
    }
}

class MassPrunableUnscopedSoftDeleteTestModel extends MassPrunableScopedSoftDeleteTestModel
{
    public function prunable()
    {
        return $this->newQueryWithoutScopes()->where('id', '<=', 3000);
    }
}

class MassPrunableTestModelMissingPrunableMethod extends Model
{
    use MassPrunable;
}
