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
     */
    public function __construct(Request $request, string $message = "", int $code = 0, ?Throwable $previous = null)
    {
        $this->request = $request;

        parent::__construct($message, $code, $previous);
    }
}
