<?php

namespace Illuminate\Tests\Integration\Http\Fixtures;

class AuthorResourceWithOptionalRelationship extends PostResource
{
    public function toArray($request): array
    {
        return [
            'name' => $this->name,
            'posts_count' => $this->whenLoaded('posts', function (): string {
                return $this->posts->count().' posts';
            }, function (): string {
                return 'not loaded';
            }),
            'latest_post_title' => $this->whenLoaded('posts', function () {
                return $this->posts->first()?->title ?: 'no posts yet';
            }, 'not loaded'),
        ];
    }
}
