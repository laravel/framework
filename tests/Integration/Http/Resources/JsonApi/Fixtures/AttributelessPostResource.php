<?php

namespace Illuminate\Tests\Integration\Http\Resources\JsonApi\Fixtures;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\JsonApi\JsonApiResource;

class AttributelessPostResource extends JsonApiResource
{
    protected array $relationships = [
        'comments' => AttributelessCommentResource::class,
    ];

    #[\Override]
    public function toType(Request $request): string
    {
        return 'posts';
    }
}
