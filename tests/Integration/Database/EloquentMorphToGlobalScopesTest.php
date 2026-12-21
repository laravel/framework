<?php

namespace Illuminate\Tests\Integration\Database\EloquentMorphToGlobalScopesTest;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Tests\Database\Fixtures\Models\Comment;
use Illuminate\Tests\Integration\Database\DatabaseTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use WeakReference;

final class EloquentMorphToGlobalScopesTest extends DatabaseTestCase
{
    protected function afterRefreshingDatabase(): void
    {
        Schema::create('posts', function (Blueprint $table): void {
            $table->increments('id');
            $table->softDeletes();
        });

        Schema::create('comments', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('commentable_type');
            $table->integer('commentable_id');
        });

        $post = Post::create();
        (new Comment)->commentable()->associate($post)->save();

        $post = tap(Post::create())->delete();
        (new Comment)->commentable()->associate($post)->save();
    }

    public function testWithGlobalScopes(): void
    {
        $comments = Comment::with('commentable')->get();

        $this->assertNotNull($comments[0]->commentable);
        $this->assertNull($comments[1]->commentable);
    }

    public function testWithoutGlobalScope(): void
    {
        $comments = Comment::with(['commentable' => function ($query): void {
            $query->withoutGlobalScopes([SoftDeletingScope::class]);
        }])->get();

        $this->assertNotNull($comments[0]->commentable);
        $this->assertNotNull($comments[1]->commentable);
    }

    public function testWithoutGlobalScopes(): void
    {
        $comments = Comment::with(['commentable' => function ($query): void {
            $query->withoutGlobalScopes();
        }])->get();

        $this->assertNotNull($comments[0]->commentable);
        $this->assertNotNull($comments[1]->commentable);
    }

    #[DataProvider('softDeleteConstraints')]
    public function testRelationIsReleasedWithoutGarbageCollectionAfterSoftDeleteConstraint(string $method): void
    {
        $comment = Comment::first();

        gc_disable();

        try {
            $relation = $comment->commentable()->{$method}();

            $reference = WeakReference::create($relation);
            unset($relation);

            $this->assertNull($reference->get());
        } finally {
            gc_enable();
        }
    }

    public static function softDeleteConstraints(): array
    {
        return [
            'withTrashed' => ['withTrashed'],
            'withoutTrashed' => ['withoutTrashed'],
            'onlyTrashed' => ['onlyTrashed'],
        ];
    }

    public function testLazyLoading(): void
    {
        $comment = Comment::latest('id')->first();
        $post = $comment->commentable()->withoutGlobalScopes()->first();

        $this->assertNotNull($post);
    }
}

class Post extends Model
{
    use SoftDeletes;

    public $timestamps = false;
}
