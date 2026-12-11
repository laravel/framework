<?php

namespace Illuminate\Tests\Integration\Http\Fixtures;

class PostResourceWithOptionalRelationshipAggregates extends PostResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'average_rating' => $this->whenAggregated('comments', 'rating', 'avg'),
            'minimum_rating' => $this->whenAggregated('comments', 'rating', 'min'),
            'maximum_rating' => $this->whenAggregated('comments', 'rating', 'max', fn ($avg): string => "$avg ratings", 'Default Value'),
        ];
    }
}
