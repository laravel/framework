<?php

namespace Illuminate\Tests\Integration\Database\EloquentModelRelationAutoloadTest;

use DB;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Schema;
use Illuminate\Tests\Integration\Database\DatabaseTestCase;

final class EloquentModelRelationAutoloadTest extends DatabaseTestCase
{
    protected function afterRefreshingDatabase(): void
    {
        Schema::create('tags', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name')->nullable();
            $table->string('status')->nullable();
            $table->unsignedInteger('post_id')->nullable();
        });

        Schema::create('posts', function (Blueprint $table): void {
            $table->increments('id');
        });

        Schema::create('videos', function (Blueprint $table): void {
            $table->increments('id');
        });

        Schema::create('comments', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('parent_id')->nullable();
            $table->morphs('commentable');
        });

        Schema::create('likes', function (Blueprint $table): void {
            $table->increments('id');
            $table->morphs('likeable');
        });
    }

    public function testRelationAutoloadForCollection(): void
    {
        $post1 = Post::create();
        $comment1 = $post1->comments()->create(['parent_id' => null]);
        $comment2 = $post1->comments()->create(['parent_id' => $comment1->id]);
        $comment2->likes()->create();
        $comment2->likes()->create();

        $post2 = Post::create();
        $comment3 = $post2->comments()->create(['parent_id' => null]);
        $comment3->likes()->create();

        $posts = Post::get();

        DB::enableQueryLog();

        $likes = [];

        $posts->withRelationshipAutoloading();

        foreach ($posts as $post) {
            foreach ($post->comments as $comment) {
                $likes = array_merge($likes, $comment->likes->all());
            }
        }

        $this->assertCount(2, DB::getQueryLog());
        $this->assertCount(3, $likes);
        $this->assertTrue($posts[0]->comments[0]->relationLoaded('likes'));

        DB::disableQueryLog();
    }

    public function testRelationAutoloadForSingleModel(): void
    {
        $post = Post::create();
        $comment1 = $post->comments()->create(['parent_id' => null]);
        $comment2 = $post->comments()->create(['parent_id' => $comment1->id]);
        $comment2->likes()->create();
        $comment2->likes()->create();

        DB::enableQueryLog();

        $likes = [];

        $post->withRelationshipAutoloading();

        foreach ($post->comments as $comment) {
            $likes = array_merge($likes, $comment->likes->all());
        }

        $this->assertCount(2, DB::getQueryLog());
        $this->assertCount(2, $likes);
        $this->assertTrue($post->comments[0]->relationLoaded('likes'));

        DB::disableQueryLog();
    }

    public function testRelationAutoloadWithSerialization(): void
    {
        Model::automaticallyEagerLoadRelationships();

        $post = Post::create();
        $comment1 = $post->comments()->create(['parent_id' => null]);
        $comment2 = $post->comments()->create(['parent_id' => $comment1->id]);
        $comment2->likes()->create();

        DB::enableQueryLog();

        $likes = [];

        $post = serialize($post);
        $post = unserialize($post);

        foreach ($post->comments as $comment) {
            $likes = array_merge($likes, $comment->likes->all());
        }

        $this->assertCount(2, DB::getQueryLog());

        Model::automaticallyEagerLoadRelationships(false);

        DB::disableQueryLog();
    }

    public function testRelationAutoloadForCachedCollection(): void
    {
        Model::automaticallyEagerLoadRelationships();

        foreach (range(1, 3) as $ignored) {
            Post::create()->comments()->create(['parent_id' => null]);
        }

        $cache = new Repository(new ArrayStore(serializesValues: true));

        $cache->forever('posts', Post::get());

        $posts = $cache->get('posts');

        DB::enableQueryLog();

        foreach ($posts as $post) {
            $this->assertCount(1, $post->comments);
        }

        $this->assertCount(1, DB::getQueryLog());

        Model::automaticallyEagerLoadRelationships(false);

        DB::disableQueryLog();
    }

    public function testNestedRelationAutoloadForCachedCollection(): void
    {
        Model::automaticallyEagerLoadRelationships();

        foreach (range(1, 3) as $ignored) {
            Post::create()->comments()->create(['parent_id' => null])->likes()->create();
        }

        $cache = new Repository(new ArrayStore(serializesValues: true));

        $cache->forever('posts', Post::with('comments')->get());

        $posts = $cache->get('posts');

        DB::enableQueryLog();

        foreach ($posts as $post) {
            foreach ($post->comments as $comment) {
                $this->assertCount(1, $comment->likes);
            }
        }

        $this->assertCount(1, DB::getQueryLog());

        Model::automaticallyEagerLoadRelationships(false);

        DB::disableQueryLog();
    }

    public function testRelationAutoloadChainLoadsModelsOfTheGivenClass(): void
    {
        $post = Post::create();
        $comment = $post->comments()->create(['parent_id' => null]);
        $comment->likes()->create();
        $comment->likes()->create();

        $posts = Post::get();

        $posts->loadMissingRelationshipChain([
            ['comments', Post::class],
            ['likes', Comment::class],
        ]);

        $this->assertTrue($posts[0]->relationLoaded('comments'));
        $this->assertTrue($posts[0]->comments[0]->relationLoaded('likes'));
        $this->assertCount(2, $posts[0]->comments[0]->likes);
    }

    public function testRelationAutoloadChainSkipsNonModelRelationValues(): void
    {
        $post = Post::create();
        $comment = $post->comments()->create(['parent_id' => null]);
        $comment->likes()->create();

        $posts = Post::get();

        // A relation is not required to hold a model or a collection of models.
        // Packages such as Lighthouse put a paginator there to represent a paginated relation.
        foreach ($posts as $each) {
            $each->setRelation('comments', new LengthAwarePaginator($each->comments()->get(), 1, 10));
        }

        $posts->loadMissingRelationshipChain([
            ['comments', Post::class],
            ['likes', Comment::class],
        ]);

        $paginator = $posts[0]->getRelation('comments');

        // The paginator is left as it was found rather than being loaded into.
        $this->assertInstanceOf(LengthAwarePaginator::class, $paginator);
        $this->assertFalse($paginator->items()[0]->relationLoaded('likes'));
    }

    public function testRelationAutoloadWithCircularRelations(): void
    {
        $post = Post::create();
        $comment1 = $post->comments()->create(['parent_id' => null]);
        $post->comments()->create(['parent_id' => $comment1->id]);
        $post->likes()->create();

        DB::enableQueryLog();

        $post->withRelationshipAutoloading();
        $comment = $post->comments->first();
        $comment->setRelation('post', $post);

        $this->assertCount(1, $post->likes);

        $this->assertCount(2, DB::getQueryLog());

        DB::disableQueryLog();
    }

    public function testRelationAutoloadWithChaperoneRelations(): void
    {
        Model::automaticallyEagerLoadRelationships();

        $post = Post::create();
        $comment1 = $post->comments()->create(['parent_id' => null]);
        $post->comments()->create(['parent_id' => $comment1->id]);
        $post->likes()->create();

        DB::enableQueryLog();

        $post->load('commentsWithChaperone');

        $this->assertCount(1, $post->likes);

        $this->assertCount(2, DB::getQueryLog());

        Model::automaticallyEagerLoadRelationships(false);

        DB::disableQueryLog();
    }

    public function testRelationAutoloadVariousNestedMorphRelations(): void
    {
        tap(Post::create(), function ($post): void {
            $post->likes()->create();
            $post->comments()->create();
            tap($post->comments()->create(), function ($comment): void {
                $comment->likes()->create();
                $comment->likes()->create();
            });
        });

        tap(Post::create(), function ($post): void {
            $post->likes()->create();
            tap($post->comments()->create(), function ($comment): void {
                $comment->likes()->create();
            });
        });

        tap(Video::create(), function ($video): void {
            tap($video->comments()->create(), function ($comment): void {
                $comment->likes()->create();
            });
        });

        tap(Video::create(), function ($video): void {
            tap($video->comments()->create(), function ($comment): void {
                $comment->likes()->create();
            });
        });

        $likes = Like::get();

        DB::enableQueryLog();

        $videos = [];
        $videoLike = null;

        $likes->withRelationshipAutoloading();

        foreach ($likes as $like) {
            $likeable = $like->likeable;

            if (($likeable instanceof Comment) && ($likeable->commentable instanceof Video)) {
                $videos[] = $likeable->commentable;
                $videoLike = $like;
            }
        }

        $this->assertCount(4, DB::getQueryLog());
        $this->assertCount(2, $videos);
        $this->assertTrue($videoLike->relationLoaded('likeable'));
        $this->assertTrue($videoLike->likeable->relationLoaded('commentable'));

        DB::disableQueryLog();
    }

    public function testRelationAutoloadWorksOnFactoryMake(): void
    {
        Model::automaticallyEagerLoadRelationships();

        DB::enableQueryLog();

        $tags = Tag::factory()->times(3)->make();

        $post = Post::create();

        $post->tags()->saveMany($tags);

        $this->assertCount(7, DB::getQueryLog());

        Model::automaticallyEagerLoadRelationships(false);

        DB::disableQueryLog();
    }
}

class TagFactory extends Factory
{
    protected $model = Tag::class;

    public function definition(): array
    {
        return [];
    }
}

class Tag extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $guarded = [];

    protected static function booted(): void
    {
        static::creating(function ($model): void {
            if ($model->post->shouldApplyStatus()) {
                $model->status = 'Todo';
            }
        });
    }

    protected static function newFactory()
    {
        return TagFactory::new();
    }

    public function post()
    {
        return $this->belongsTo(Post::class);
    }
}

class Comment extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    public function parent()
    {
        return $this->belongsTo(self::class);
    }

    public function likes()
    {
        return $this->morphMany(Like::class, 'likeable');
    }

    public function commentable()
    {
        return $this->morphTo();
    }
}

class Post extends Model
{
    public $timestamps = false;

    public function shouldApplyStatus(): bool
    {
        return false;
    }

    public function comments()
    {
        return $this->morphMany(Comment::class, 'commentable');
    }

    public function commentsWithChaperone()
    {
        return $this->morphMany(Comment::class, 'commentable')->chaperone();
    }

    public function likes()
    {
        return $this->morphMany(Like::class, 'likeable');
    }

    public function tags()
    {
        return $this->hasMany(Tag::class);
    }
}

class Video extends Model
{
    public $timestamps = false;

    public function comments()
    {
        return $this->morphMany(Comment::class, 'commentable');
    }

    public function likes()
    {
        return $this->morphMany(Like::class, 'likeable');
    }
}

class Like extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    public function likeable()
    {
        return $this->morphTo();
    }
}
