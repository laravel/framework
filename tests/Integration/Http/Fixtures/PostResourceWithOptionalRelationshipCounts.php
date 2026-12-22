<?php

namespace Illuminate\Tests\Integration\Http\Fixtures;

class PostResourceWithOptionalRelationshipCounts extends PostResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'authors' => $this->whenCounted('authors_count'),
            'favourite_posts' => $this->whenCounted('favouritedPosts'),
            'comments' => $this->whenCounted('comments', function ($count): string {
                return "$count comments";
            }, 'None'),
        ];
    }
}
