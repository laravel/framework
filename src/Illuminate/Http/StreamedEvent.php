<?php

namespace Illuminate\Http;

class StreamedEvent
{
    /**
     * Create a new streamed event instance.
     *
     * @param  string  $event  The name of the event.
     * @param  mixed  $data  The data of the stream.
     */
    public function __construct(
        public string $event,
        public mixed $data,
    ) {
    }
}
