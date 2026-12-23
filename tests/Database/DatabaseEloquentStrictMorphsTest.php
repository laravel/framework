<?php

namespace Illuminate\Tests\Database;

use Illuminate\Database\ClassMorphViolationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Database\Eloquent\Relations\Relation;
use PHPUnit\Framework\TestCase;

final class DatabaseEloquentStrictMorphsTest extends TestCase
{
    protected function setUp(): void
    {
        Relation::requireMorphMap();
    }

    public function testStrictModeThrowsAnExceptionOnClassMap(): void
    {
        $this->expectException(ClassMorphViolationException::class);

        $model = new TestModel;

        $model->getMorphClass();
    }

    public function testStrictModeDoesNotThrowExceptionWhenMorphMap(): void
    {
        $model = new TestModel;

        Relation::morphMap([
            'test' => TestModel::class,
        ]);

        $morphName = $model->getMorphClass();
        $this->assertSame('test', $morphName);
    }

    public function testMapsCanBeEnforcedInOneMethod(): void
    {
        $model = new TestModel;

        Relation::requireMorphMap(false);

        Relation::enforceMorphMap([
            'test' => TestModel::class,
        ]);

        $morphName = $model->getMorphClass();
        $this->assertSame('test', $morphName);
    }

    public function testMapIgnoreGenericPivotClass(): void
    {
        $pivotModel = new Pivot();

        $pivotModel->getMorphClass();
    }

    public function testMapCanBeEnforcedToCustomPivotClass(): void
    {
        $this->expectException(ClassMorphViolationException::class);

        $pivotModel = new TestPivotModel();

        $pivotModel->getMorphClass();
    }

    public function testGetActualClassNameForMorphReturnsMappedClassWhenRequireMorphMapIsOn(): void
    {
        Relation::morphMap([
            'test' => TestModel::class,
        ]);

        $this->assertSame(TestModel::class, Model::getActualClassNameForMorph('test'));
    }

    public function testGetActualClassNameForMorphThrowsWhenTypeNotInMorphMapAndRequireMorphMapIsOn(): void
    {
        $this->expectException(ClassMorphViolationException::class);

        Model::getActualClassNameForMorph('not-in-morph-map');
    }

    public function testGetActualClassNameForMorphFallsBackToRawStringWhenRequireMorphMapIsOff(): void
    {
        Relation::requireMorphMap(false);

        $this->assertSame(TestModel::class, Model::getActualClassNameForMorph(TestModel::class));
    }

    public function testMorphToLazyLoadingThrowsWhenTypeNotInMorphMapAndRequireMorphMapIsOn(): void
    {
        $this->expectException(ClassMorphViolationException::class);

        $model = new TestModel;
        $model->relation_type = 'poisoned';

        $model->relation();
    }

    protected function tearDown(): void
    {
        Relation::morphMap([], false);
        Relation::requireMorphMap(false);
    }
}

class TestModel extends Model
{
    public function relation()
    {
        return $this->morphTo();
    }
}

class TestPivotModel extends Pivot
{
}
