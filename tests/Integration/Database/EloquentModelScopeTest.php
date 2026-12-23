<?php

namespace Illuminate\Tests\Integration\Database;

use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Model;

final class EloquentModelScopeTest extends DatabaseTestCase
{
    public function testModelHasScope(): void
    {
        $model = new TestScopeModel1;

        $this->assertTrue($model->hasNamedScope('exists'));
    }

    public function testModelDoesNotHaveScope(): void
    {
        $model = new TestScopeModel1;

        $this->assertFalse($model->hasNamedScope('doesNotExist'));
    }

    public function testModelHasAttributedScope(): void
    {
        $model = new TestScopeModel1;

        $this->assertTrue($model->hasNamedScope('existsAsWell'));
    }

    public function testModelDoesNotHaveScopeWhenPrivateVisibility(): void
    {
        $model = new TestScopeModel1;

        $this->assertFalse($model->hasNamedScope('existsAsPrivate'));
    }
}

class TestScopeModel1 extends Model
{
    public function scopeExists(Builder $builder): Builder
    {
        return $builder;
    }

    #[Scope]
    protected function existsAsWell(Builder $builder): Builder
    {
        return $builder;
    }

    #[Scope]
    private function existsAsPrivate(Builder $builder): Builder
    {
        return $builder;
    }
}
