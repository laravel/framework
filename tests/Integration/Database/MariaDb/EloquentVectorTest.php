<?php

namespace Illuminate\Tests\Integration\Database\MariaDb;

use Illuminate\Database\Eloquent\Casts\AsVector;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\Attributes\RequiresDatabase;

#[RequiresDatabase('mariadb', '>=11.7.0')]
final class EloquentVectorTest extends MariaDbTestCase
{
    protected function afterRefreshingDatabase(): void
    {
        Schema::create('documents', function (Blueprint $table): void {
            $table->increments('id');
            $table->vector('embedding', 3);
            $table->vectorIndex('embedding');
        });
    }

    protected function destroyDatabaseMigrations(): void
    {
        Schema::dropIfExists('documents');
    }

    public function testVectorsCanBeStoredAndRetrieved(): void
    {
        $document = VectorDocument::create(['embedding' => [0.5, -1.25, 3]]);

        $this->assertSame([0.5, -1.25, 3.0], $document->embedding);
        $this->assertSame([0.5, -1.25, 3.0], $document->fresh()->embedding);
    }

    public function testVectorsCanBeUpdated(): void
    {
        $document = VectorDocument::create(['embedding' => [0.5, -1.25, 3]]);

        $document->update(['embedding' => [1, 2, 3]]);

        $this->assertSame([1.0, 2.0, 3.0], $document->fresh()->embedding);
    }

    public function testUnchangedVectorsAreNotUpdated(): void
    {
        $document = VectorDocument::create(['embedding' => [0.1, -1.25, 3]]);

        $document->embedding = [0.1, -1.25, 3];
        $this->assertFalse($document->isDirty());

        $document = $document->fresh();

        $document->embedding = [0.1, -1.25, 3];
        $this->assertFalse($document->isDirty());

        $document->embedding = $document->embedding;
        $this->assertFalse($document->isDirty());

        $document->update(['embedding' => [0.2, -1.25, 3]]);
        $this->assertTrue($document->wasChanged('embedding'));
    }

    public function testVectorsCanBeQueriedByDistance(): void
    {
        $exact = VectorDocument::create(['embedding' => [1, 0, 0]]);
        $close = VectorDocument::create(['embedding' => [0.9, 0.1, 0]]);
        VectorDocument::create(['embedding' => [0, 1, 0]]);

        $results = VectorDocument::query()
            ->select('id')
            ->selectVectorDistance('embedding', [1, 0, 0])
            ->whereVectorSimilarTo('embedding', [1, 0, 0], minSimilarity: 0.5)
            ->get();

        $this->assertSame([$exact->id, $close->id], $results->pluck('id')->all());
        $this->assertEqualsWithDelta(0.0, (float) $results[0]->embedding_distance, 0.0001);
        $this->assertGreaterThan(0.0, (float) $results[1]->embedding_distance);
    }
}

class VectorDocument extends Model
{
    protected $table = 'documents';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'embedding' => AsVector::class,
    ];
}
