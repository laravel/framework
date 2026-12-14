<?php

namespace Illuminate\Tests\Integration\Http\Resources\JsonApi\Fixtures;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\JsonApi\JsonApiResource;

class GuestPostResource extends JsonApiResource
{
    #[\Override]
    public function toType(Request $request): string
    {
        return 'posts';
    }

    #[\Override]
    public function toRelationships(Request $request): array
    {
        return [
            'comments' => fn () => $request->user() !== null
                ? AttributelessCommentResource::collection($this->comments)
                : new Collection,
        ];
    }
}
