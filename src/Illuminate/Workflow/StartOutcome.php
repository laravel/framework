<?php

namespace Illuminate\Workflow;

enum StartOutcome: string
{
    case New = 'new';
    case Existing = 'existing';
    case OnCommit = 'on_commit';
}
