<?php

namespace Illuminate\Tests\Integration\Http\Resources\JsonApi;

use Illuminate\Tests\Integration\Http\Resources\JsonApi\Fixtures\AttributelessPostResource;
use Illuminate\Tests\Integration\Http\Resources\JsonApi\Fixtures\Comment;
use Illuminate\Tests\Integration\Http\Resources\JsonApi\Fixtures\Post;
use Illuminate\Tests\Integration\Http\Resources\JsonApi\Fixtures\User;

class JsonApiAttributesWithoutRelationshipsTest extends TestCase
{
    /** {@inheritdoc} */
    #[\Override]
    protected function defineRoutes($router)
    {
        parent::defineRoutes($router);

        $router->get('attributeless/posts', fn () => AttributelessPostResource::collection(Post::with('comments')->get()));
        $router->get('attributeless/posts/{postId}', fn ($postId) => new AttributelessPostResource(Post::with('comments')->find($postId)));
    }

    public function testCollectionAttributesDoNotContainLoadedRelationships()
    {
        $this->createPostsWithComments();

        $this->getJson('/attributeless/posts')
            ->assertOk()
            ->assertJsonPath('data.0.attributes.title', Post::first()->title)
            ->assertJsonMissingPath('data.0.attributes.comments')
            ->assertDontSee('a comment');
    }

    public function testSingleResourceAttributesDoNotContainLoadedRelationships()
    {
        [$post] = $this->createPostsWithComments();

        $this->getJson("/attributeless/posts/{$post->getKey()}")
            ->assertOk()
            ->assertJsonPath('data.attributes.title', $post->title)
            ->assertJsonMissingPath('data.attributes.comments')
            ->assertDontSee('a comment');
    }

    public function testIncludedRelationshipsAreOnlySerializedInRelationshipsAndIncluded()
    {
        $this->createPostsWithComments();

        $response = $this->getJson('/attributeless/posts?'.http_build_query(['include' => 'comments.commenter']))
            ->assertOk()
            ->assertJsonMissingPath('data.0.attributes.comments')
            ->assertJsonCount(1, 'data.0.relationships.comments.data')
            ->assertJsonCount(4, 'included');

        foreach ($response->json('included') as $included) {
            if ($included['type'] === 'comments') {
                $this->assertSame('a comment', $included['attributes']['content']);
                $this->assertArrayNotHasKey('commenter', $included['attributes']);
            }
        }
    }

    /**
     * Create two posts, each with a comment written by another user.
     *
     * @return array<int, \Illuminate\Tests\Integration\Http\Resources\JsonApi\Fixtures\Post>
     */
    protected function createPostsWithComments(): array
    {
        return User::factory()->times(2)->create()->map(function ($user) {
            $post = Post::factory()->create(['user_id' => $user->getKey()]);

            Comment::factory()->create(['post_id' => $post->getKey(), 'content' => 'a comment']);

            return $post;
        })->all();
    }
}
