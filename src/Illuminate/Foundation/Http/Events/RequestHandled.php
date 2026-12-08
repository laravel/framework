<?php

namespace Illuminate\Foundation\Http\Events;

class RequestHandled
{
    /**
     * Create a new event instance.
     *
     * @param  \Illuminate\Http\Request  $request  The request instance.
     * @param  \Illuminate\Http\Response  $response  The response instance.
     */
    public function __construct(
        public $request,
        public $response,
    ) {
    }
}
