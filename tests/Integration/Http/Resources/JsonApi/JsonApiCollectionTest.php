<?php

namespace Illuminate\Tests\Integration\Http\Resources\JsonApi;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Tests\Integration\Http\Resources\JsonApi\Fixtures\AuthorResource;
use Illuminate\Tests\Integration\Http\Resources\JsonApi\Fixtures\ObjectBackedJsonApiResource;
use Illuminate\Tests\Integration\Http\Resources\JsonApi\Fixtures\Post;
use Illuminate\Tests\Integration\Http\Resources\JsonApi\Fixtures\Profile;
use Illuminate\Tests\Integration\Http\Resources\JsonApi\Fixtures\Team;
use Illuminate\Tests\Integration\Http\Resources\JsonApi\Fixtures\User;
use Illuminate\Tests\Integration\Http\Resources\JsonApi\Fixtures\UserWithLazyTeamAttributeResource;

class JsonApiCollectionTest extends TestCase
{
    public function testItCanGenerateJsonApiResponse(): void
    {
        $users = User::factory()->times(5)->create();

        $this->getJson('/users')
            ->assertHeader('Content-type', 'application/vnd.api+json')
            ->assertJsonPath(
                'data',
                $users->transform(fn ($user): array => [
                    'id' => (string) $user->getKey(),
                    'type' => 'users',
                    'attributes' => [
                        'name' => $user->name,
                        'email' => $user->email,
                    ],
                ])->all()
            )->assertJsonMissing(['jsonapi', 'included']);
    }

    public function testItCanGenerateJsonApiResponseWithSparseFieldsets(): void
    {
        $users = User::factory()->times(5)->create();

        $this->getJson('/users/?'.http_build_query(['fields' => ['users' => 'name']]))
            ->assertHeader('Content-type', 'application/vnd.api+json')
            ->assertJsonPath(
                'data',
                $users->transform(fn ($user): array => [
                    'id' => (string) $user->getKey(),
                    'type' => 'users',
                    'attributes' => [
                        'name' => $user->name,
                    ],
                ])->all()
            )->assertJsonMissing(['jsonapi', 'included']);
    }

    public function testItCanGenerateJsonApiResponseWithEmptyRelationshipsUsingSparseIncluded(): void
    {
        $users = User::factory()->times(5)->create();

        $this->getJson('/users/?'.http_build_query(['include' => 'posts']))
            ->assertHeader('Content-type', 'application/vnd.api+json')
            ->assertJsonPath(
                'data',
                $users->transform(fn ($user): array => [
                    'id' => (string) $user->getKey(),
                    'type' => 'users',
                    'attributes' => [
                        'name' => $user->name,
                        'email' => $user->email,
                    ],
                    'relationships' => [
                        'posts' => [
                            'data' => [],
                        ],
                    ],
                ])->all()
            )->assertJsonMissing(['jsonapi', 'included']);
    }

    public function testItCanGenerateJsonApiResponseWithRelationshipsUsingSparseIncluded(): void
    {
        $now = $this->freezeSecond();

        $users = User::factory()->times(4)->create();
        $user = User::factory()->create();

        $profile = Profile::factory()->create([
            'user_id' => $user->getKey(),
            'date_of_birth' => '2011-06-09',
            'timezone' => 'America/Chicago',
        ]);

        $team = Team::factory()->create([
            'name' => 'Laravel Team',
        ]);

        $user->teams()->attach($team, ['role' => 'Admin']);
        $user->teams()->attach($team, ['role' => 'Member']);

        $posts = Post::factory()->times(2)->create([
            'user_id' => $user->getKey(),
        ]);

        $this->getJson('/users?'.http_build_query(['include' => 'profile,posts,teams']))
            ->assertHeader('Content-type', 'application/vnd.api+json')
            ->assertJsonPath(
                'data',
                [
                    ...$users->transform(fn ($user): array => [
                        'id' => (string) $user->getKey(),
                        'type' => 'users',
                        'attributes' => [
                            'name' => $user->name,
                            'email' => $user->email,
                        ],
                        'relationships' => [
                            'profile' => ['data' => null],
                            'posts' => ['data' => []],
                            'teams' => ['data' => []],
                        ],
                    ])->all(),
                    [
                        'id' => (string) $user->getKey(),
                        'type' => 'users',
                        'attributes' => [
                            'name' => $user->name,
                            'email' => $user->email,
                        ],
                        'relationships' => [
                            'profile' => [
                                'data' => [
                                    'id' => (string) $profile->getKey(),
                                    'type' => 'profiles',
                                ],
                            ],
                            'posts' => [
                                'data' => [
                                    ['id' => (string) $posts[0]->getKey(), 'type' => 'posts'],
                                    ['id' => (string) $posts[1]->getKey(), 'type' => 'posts'],
                                ],
                            ],
                            'teams' => [
                                'data' => [
                                    ['id' => (string) $team->getKey(), 'type' => 'teams'],
                                    ['id' => (string) $team->getKey(), 'type' => 'teams'],
                                ],
                            ],
                        ],
                    ],
                ]
            )->assertJsonPath(
                'included',
                [
                    [
                        'id' => (string) $profile->getKey(),
                        'type' => 'profiles',
                        'attributes' => [
                            'timezone' => 'America/Chicago',
                            'date_of_birth' => '2011-06-09',
                        ],
                    ],
                    [
                        'id' => (string) $posts[0]->getKey(),
                        'type' => 'posts',
                        'attributes' => [
                            'title' => $posts[0]->title,
                            'content' => $posts[0]->content,
                        ],
                    ],
                    [
                        'id' => (string) $posts[1]->getKey(),
                        'type' => 'posts',
                        'attributes' => [
                            'title' => $posts[1]->title,
                            'content' => $posts[1]->content,
                        ],
                    ],
                    [
                        'id' => (string) $team->getKey(),
                        'type' => 'teams',
                        'attributes' => [
                            'id' => $team->getKey(),
                            'user_id' => $team->user_id,
                            'name' => 'Laravel Team',
                            'personal_team' => true,
                            'membership' => [
                                'user_id' => $user->getKey(),
                                'team_id' => $team->getKey(),
                                'role' => 'Admin',
                                'created_at' => $now->toISOString(),
                                'updated_at' => $now->toISOString(),
                            ],
                        ],
                    ],
                    [
                        'id' => (string) $team->getKey(),
                        'type' => 'teams',
                        'attributes' => [
                            'id' => $team->getKey(),
                            'user_id' => $team->user_id,
                            'name' => 'Laravel Team',
                            'personal_team' => true,
                            'membership' => [
                                'user_id' => $user->getKey(),
                                'team_id' => $team->getKey(),
                                'role' => 'Member',
                                'created_at' => $now->toISOString(),
                                'updated_at' => $now->toISOString(),
                            ],
                        ],
                    ],
                ]
            );
    }

    public function testItIncludesIdenticalBelongsToManyResourcesOnce(): void
    {
        $users = User::factory()->times(2)->create();

        $team = Team::factory()->create([
            'name' => 'Laravel Team',
        ]);

        $users->each(fn ($user) => $user->teams()->attach($team, ['role' => 'Member']));

        $this->getJson('/users?'.http_build_query(['include' => 'teams', 'fields' => ['teams' => 'name']]))
            ->assertJsonPath('data.0.relationships.teams.data', [['id' => (string) $team->getKey(), 'type' => 'teams']])
            ->assertJsonPath('data.1.relationships.teams.data', [['id' => (string) $team->getKey(), 'type' => 'teams']])
            ->assertJsonPath('included', [
                [
                    'id' => (string) $team->getKey(),
                    'type' => 'teams',
                    'attributes' => [
                        'name' => 'Laravel Team',
                    ],
                ],
            ]);
    }

    public function testItIncludesIdenticalBelongsToManyResourcesWithLazyAttributesOnce(): void
    {
        $users = User::factory()->times(2)->create();

        $team = Team::factory()->create([
            'name' => 'Laravel Team',
        ]);

        $users->each(fn ($user) => $user->teams()->attach($team, ['role' => 'Member']));

        Route::get('users-with-lazy-team-attributes', function () {
            return UserWithLazyTeamAttributeResource::collection(User::all());
        });

        $this->getJson('/users-with-lazy-team-attributes?'.http_build_query(['include' => 'teams']))
            ->assertOk()
            ->assertJsonPath('included', [
                [
                    'id' => (string) $team->getKey(),
                    'type' => 'teams',
                    'attributes' => [
                        'name' => 'Laravel Team',
                        'tags' => ['php'],
                    ],
                ],
            ]);
    }

    public function testItEagerLoadsIncludesForAllResourcesAtOnce(): void
    {
        $users = User::factory()->times(3)->create();

        foreach ($users as $user) {
            Profile::factory()->create(['user_id' => $user->getKey()]);
            Post::factory()->create(['user_id' => $user->getKey()]);
        }

        DB::enableQueryLog();

        $this->getJson('/posts?'.http_build_query(['include' => 'author.profile']))
            ->assertOk()
            ->assertJsonCount(6, 'included');

        // One query for the count, one for the posts, one for the authors and one for their profiles...
        $this->assertCount(4, DB::getQueryLog());
    }

    public function testItResolvesModelsRelatedToManyResourcesOnce(): void
    {
        $user = User::factory()->create();

        $profile = Profile::factory()->create(['user_id' => $user->getKey()]);

        Post::factory()->times(3)->create(['user_id' => $user->getKey()]);

        AuthorResource::$attributesResolutionCount = 0;

        $response = $this->getJson('/posts?'.http_build_query(['include' => 'author.profile']))
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonCount(2, 'included')
            ->assertJsonPath('included.0.id', (string) $user->getKey())
            ->assertJsonPath('included.0.type', 'authors')
            ->assertJsonPath('included.0.attributes', ['name' => $user->name, 'email' => $user->email])
            ->assertJsonPath('included.0.relationships.profile.data', ['id' => (string) $profile->getKey(), 'type' => 'profiles'])
            ->assertJsonPath('included.1.id', (string) $profile->getKey())
            ->assertJsonPath('included.1.type', 'profiles');

        foreach ($response->json('data') as $post) {
            $this->assertSame(['id' => (string) $user->getKey(), 'type' => 'authors'], $post['relationships']['author']['data']);
        }

        $this->assertSame(1, AuthorResource::$attributesResolutionCount);
    }

    public function testItCanGenerateJsonApiResponseForObjectBackedResources(): void
    {
        Route::get('things', function () {
            return ObjectBackedJsonApiResource::collection([(object) ['id' => 99, 'name' => 'test']]);
        });

        $this->getJson('/things')
            ->assertHeader('Content-type', 'application/vnd.api+json')
            ->assertExactJson([
                'data' => [
                    [
                        'id' => '99',
                        'type' => 'things',
                        'attributes' => [
                            'name' => 'test',
                        ],
                    ],
                ],
            ]);
    }
}
