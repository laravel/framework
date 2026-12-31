<?php

namespace Illuminate\Tests\Integration\Http\Resources\JsonApi\Fixtures;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\JsonApi\JsonApiResource;

class AttributelessCommentResource extends JsonApiResource
{
    protected array $relationships = [
        'commenter' => UserResource::class,
    ];

    #[\Override]
    public function toType(Request $request): string
    {
        return 'comments';
    }
}
