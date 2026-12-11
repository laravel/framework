<?php

declare(strict_types=1);

namespace Illuminate\Tests\Integration\Database\EloquentMorphConstrainTest;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Tests\Database\Fixtures\Models\Comment;
use Illuminate\Tests\Integration\Database\DatabaseTestCase;

class EloquentMorphConstrainTest extends DatabaseTestCase
{
    protected function afterRefreshingDatabase(): void
    {
        Schema::create('posts', function (Blueprint $table): void {
            $table->increments('id');
            $table->boolean('post_visible');
        });

        Schema::create('videos', function (Blueprint $table): void {
            $table->increments('id');
            $table->boolean('video_visible');
        });

        Schema::create('comments', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('commentable_type');
            $table->integer('commentable_id');
        });

        $post1 = Post::create(['post_visible' => true]);
        (new Comment)->commentable()->associate($post1)->save();

        $post2 = Post::create(['post_visible' => false]);
        (new Comment)->commentable()->associate($post2)->save();

        $video1 = Video::create(['video_visible' => true]);
        (new Comment)->commentable()->associate($video1)->save();

        $video2 = Video::create(['video_visible' => false]);
        (new Comment)->commentable()->associate($video2)->save();
    }

    public function testMorphConstraints()
    {
        $comments = Comment::query()
            ->with(['commentable' => function (MorphTo $morphTo): void {
                $morphTo->constrain([
                    Post::class => function ($query): void {
                        $query->where('post_visible', true);
                    },
                    Video::class => function ($query): void {
                        $query->where('video_visible', true);
                    },
                ]);
            }])
            ->get();

        $this->assertTrue($comments[0]->commentable->post_visible);
        $this->assertNull($comments[1]->commentable);
        $this->assertTrue($comments[2]->commentable->video_visible);
        $this->assertNull($comments[3]->commentable);
    }

    public function testMorphConstraintsWithMorphMap()
    {
        Relation::morphMap(['post' => Post::class, 'video' => Video::class]);

        Comment::where('commentable_type', Post::class)->update(['commentable_type' => 'post']);
        Comment::where('commentable_type', Video::class)->update(['commentable_type' => 'video']);

        try {
            $comments = Comment::query()
                ->with(['commentable' => function (MorphTo $morphTo): void {
                    $morphTo->constrain([
                        'post' => fn ($query) => $query->where('post_visible', true),
                        'video' => fn ($query) => $query->where('video_visible', true),
                    ]);
                }])
                ->orderBy('id')
                ->get();

            $this->assertTrue($comments[0]->commentable->post_visible);
            $this->assertNull($comments[1]->commentable);
            $this->assertTrue($comments[2]->commentable->video_visible);
            $this->assertNull($comments[3]->commentable);
        } finally {
            Relation::morphMap([], false);
        }
    }
}

class Post extends Model
{
    public $timestamps = false;
    protected $fillable = ['post_visible'];
    protected $casts = ['post_visible' => 'boolean'];
}

class Video extends Model
{
    public $timestamps = false;
    protected $fillable = ['video_visible'];
    protected $casts = ['video_visible' => 'boolean'];
}
