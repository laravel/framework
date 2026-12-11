<?php

namespace Illuminate\Workflow;

enum Resumed: string
{
    /**
     * The run was waiting for the value and will be advanced to read it.
     */
    case Delivered = 'delivered';

    /**
     * The run owns the token but is not waiting for this value, so it is kept until the run asks for it.
     */
    case Buffered = 'buffered';

    /**
     * No unfinished run owns the token.
     */
    case NotFound = 'not_found';
}
