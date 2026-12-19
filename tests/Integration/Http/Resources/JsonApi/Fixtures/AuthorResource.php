<?php

namespace Illuminate\Tests\Integration\Http\Resources\JsonApi\Fixtures;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\JsonApi\JsonApiResource;

class AuthorResource extends JsonApiResource
{
    /**
     * The number of times the attributes have been resolved.
     */
    public static int $attributesResolutionCount = 0;

    protected array $relationships = [
        'comments',
        'profile',
        'chaperonePosts' => PostResource::class,
    ];

    #[\Override]
    public function toAttributes(Request $request): array
    {
        static::$attributesResolutionCount++;

        return [
            'name' => $this->name,
            'email' => $this->email,
        ];
    }
}
