<?php

namespace Illuminate\Tests\Integration\Database\EloquentNestedHasMorphToTest;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Tests\Integration\Database\DatabaseTestCase;

final class EloquentNestedHasMorphToTest extends DatabaseTestCase
{
    protected function afterRefreshingDatabase(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->increments('id');
        });

        Schema::create('comments', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->morphs('commentable');
        });

        Schema::create('posts', function (Blueprint $table): void {
            $table->increments('id');
        });

        Schema::create('videos', function (Blueprint $table): void {
            $table->increments('id');
        });

        Schema::create('tags', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name');
            $table->morphs('taggable');
        });

        $this->createUserWithCommentOn(Post::create(), ['foo', 'bar']);
        $this->createUserWithCommentOn(Video::create(), ['foo', 'bar']);
        $this->createUserWithCommentOn(Post::create(), ['foo']);
        $this->createUserWithCommentOn(Video::create(), []);
    }

    public function testNestedHasWithCountThroughLeadingMorphTo(): void
    {
        $this->assertSame([1, 2, 3], Comment::has('commentable.tags')->orderBy('id')->pluck('id')->all());
        $this->assertSame([1, 2], Comment::has('commentable.tags', '>=', 2)->orderBy('id')->pluck('id')->all());
        $this->assertSame([3], Comment::has('commentable.tags', '=', 1)->orderBy('id')->pluck('id')->all());
    }

    public function testNestedHasThroughIntermediateMorphTo(): void
    {
        $this->assertSame([1, 2, 3], User::has('comments.commentable.tags')->orderBy('id')->pluck('id')->all());
        $this->assertSame([1, 2], User::has('comments.commentable.tags', '>=', 2)->orderBy('id')->pluck('id')->all());
    }

    public function testNestedWhereHasThroughIntermediateMorphTo(): void
    {
        $users = User::whereHas('comments.commentable.tags', function ($query): void {
            $query->where('name', 'bar');
        })->orderBy('id')->pluck('id')->all();

        $this->assertSame([1, 2], $users);
    }

    public function testNestedDoesntHaveThroughIntermediateMorphTo(): void
    {
        $this->assertSame([4], User::doesntHave('comments.commentable.tags')->pluck('id')->all());
    }

    protected function createUserWithCommentOn(Model $commentable, array $tags): void
    {
        foreach ($tags as $name) {
            $commentable->tags()->create(['name' => $name]);
        }

        $comment = new Comment(['user_id' => User::create()->id]);
        $comment->commentable()->associate($commentable);
        $comment->save();
    }
}

class User extends Model
{
    public $timestamps = false;

    public function comments()
    {
        return $this->hasMany(Comment::class);
    }
}

class Comment extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    public function commentable()
    {
        return $this->morphTo();
    }
}

class Post extends Model
{
    public $timestamps = false;

    public function tags()
    {
        return $this->morphMany(Tag::class, 'taggable');
    }
}

class Video extends Model
{
    public $timestamps = false;

    public function tags()
    {
        return $this->morphMany(Tag::class, 'taggable');
    }
}

class Tag extends Model
{
    public $timestamps = false;

    protected $guarded = [];
}
