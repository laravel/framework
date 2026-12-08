<?php

namespace Illuminate\Http;

class StreamedEvent
{
    /**
     * Create a new streamed event instance.
     */
    public function __construct(
        public string $event,
        public mixed $data,
    ) {
    }
}
