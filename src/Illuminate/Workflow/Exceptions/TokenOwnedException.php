<?php

namespace Illuminate\Workflow\Exceptions;

class TokenOwnedException extends WorkflowException
{
    /**
     * Create a new token ownership conflict exception.
     */
    public function __construct(public string $token, public string $owner)
    {
        parent::__construct("The unfinished run [{$owner}] owns the token [{$token}].");
    }
}
