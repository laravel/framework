<?php

namespace Illuminate\Tests\Integration\Http\Resources\JsonApi;

use Illuminate\Tests\Integration\Http\Resources\JsonApi\Fixtures\AttributelessPostResource;
use Illuminate\Tests\Integration\Http\Resources\JsonApi\Fixtures\Comment;
use Illuminate\Tests\Integration\Http\Resources\JsonApi\Fixtures\GuestPostResource;
use Illuminate\Tests\Integration\Http\Resources\JsonApi\Fixtures\Post;
use Illuminate\Tests\Integration\Http\Resources\JsonApi\Fixtures\User;

final class JsonApiRelationshipsInAttributesTest extends TestCase
{
    /** {@inheritdoc} */
    #[\Override]
    protected function defineRoutes($router): void
    {
        parent::defineRoutes($router);

        $router->get('guest/posts', fn () => GuestPostResource::collection(Post::all()));
        $router->get('guest/posts-paginated', fn () => GuestPostResource::collection(Post::paginate(5)));
        $router->get('guest/posts/{postId}', fn ($postId): GuestPostResource => new GuestPostResource(Post::find($postId)));
        $router->get('guest/posts-with-comments', fn () => GuestPostResource::collection(Post::with('comments')->get()));
        $router->get('attributeless/posts', fn () => AttributelessPostResource::collection(Post::all()));
        $router->get('attributeless/posts/{postId}', fn ($postId): AttributelessPostResource => new AttributelessPostResource(Post::find($postId)));
    }

    public function testCollectionDoesNotExposeIncludedRelationshipsInAttributes(): void
    {
        $this->createPostsWithComments();

        $this->getJson('/guest/posts?'.http_build_query(['include' => 'comments']))
            ->assertOk()
            ->assertJsonPath('data.0.relationships.comments.data', [])
            ->assertJsonMissingPath('data.0.attributes.comments')
            ->assertJsonMissingPath('data.1.attributes.comments')
            ->assertDontSee('secret comment');
    }

    public function testPaginatedCollectionDoesNotExposeIncludedRelationshipsInAttributes(): void
    {
        $this->createPostsWithComments();

        $this->getJson('/guest/posts-paginated?'.http_build_query(['include' => 'comments']))
            ->assertOk()
            ->assertJsonPath('data.0.relationships.comments.data', [])
            ->assertJsonMissingPath('data.0.attributes.comments')
            ->assertDontSee('secret comment');
    }

    public function testSingleResourceDoesNotExposeIncludedRelationshipsInAttributes(): void
    {
        [$post] = $this->createPostsWithComments();

        $this->getJson("/guest/posts/{$post->getKey()}?".http_build_query(['include' => 'comments']))
            ->assertOk()
            ->assertJsonPath('data.relationships.comments.data', [])
            ->assertJsonMissingPath('data.attributes.comments')
            ->assertDontSee('secret comment');
    }

    public function testCollectionDoesNotExposeNestedIncludedRelationshipsInAttributes(): void
    {
        $this->createPostsWithComments();

        $response = $this->getJson('/attributeless/posts?'.http_build_query(['include' => 'comments.commenter']))
            ->assertOk()
            ->assertJsonMissingPath('data.0.attributes.comments')
            ->assertJsonCount(4, 'included');

        $this->assertIncludedCommentsDoNotExposeCommenter($response->json('included'));
    }

    public function testSingleResourceDoesNotExposeNestedIncludedRelationshipsInAttributes(): void
    {
        [$post] = $this->createPostsWithComments();

        $response = $this->getJson("/attributeless/posts/{$post->getKey()}?".http_build_query(['include' => 'comments.commenter']))
            ->assertOk()
            ->assertJsonMissingPath('data.attributes.comments')
            ->assertJsonCount(2, 'included');

        $this->assertIncludedCommentsDoNotExposeCommenter($response->json('included'));
    }

    public function testRelationshipsLoadedByTheApplicationAreStillSerializedInAttributes(): void
    {
        $this->createPostsWithComments();

        $this->getJson('/guest/posts-with-comments')
            ->assertOk()
            ->assertJsonPath('data.0.attributes.comments.0.content', 'secret comment');

        $this->getJson('/guest/posts-with-comments?'.http_build_query(['include' => 'comments']))
            ->assertOk()
            ->assertJsonPath('data.0.relationships.comments.data', [])
            ->assertJsonPath('data.0.attributes.comments.0.content', 'secret comment');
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

            Comment::factory()->create(['post_id' => $post->getKey(), 'content' => 'secret comment']);

            return $post;
        })->all();
    }

    /**
     * Assert that the included comments do not expose their commenter in their attributes.
     *
     * @param  mixed[][]  $included
     */
    protected function assertIncludedCommentsDoNotExposeCommenter(array $included): void
    {
        $comments = array_values(array_filter($included, fn (array $resource): bool => $resource['type'] === 'comments'));

        $this->assertNotEmpty($comments);

        foreach ($comments as $comment) {
            $this->assertArrayHasKey('content', $comment['attributes']);
            $this->assertArrayNotHasKey('commenter', $comment['attributes']);
            $this->assertArrayHasKey('commenter', $comment['relationships']);
        }
    }
}
