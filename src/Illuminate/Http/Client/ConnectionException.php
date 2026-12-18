<?php

namespace Illuminate\Http\Client;

use Throwable;

class ConnectionException extends HttpClientException
{
    /**
     * The request instance.
     *
     * @var \Illuminate\Http\Client\Request
     */
    public $request;

    /**
     * Create a new exception instance.
     *
     * @param  \Illuminate\Http\Client\Request  $request
     * @param  \Throwable|null  $previous
     */
    public function __construct(Request $request, ?Throwable $previous = null)
    {
        $this->request = $request;

        parent::__construct($previous->getMessage(), 0, $previous);
    }
}
