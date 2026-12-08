<?php

namespace Illuminate\Workflow;

enum Resumed: string
{
    case Delivered = 'delivered';
    case NotFound = 'not_found';
    case OnCommit = 'on_commit';
}
