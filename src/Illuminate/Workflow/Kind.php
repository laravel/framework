<?php

namespace Illuminate\Workflow;

enum Kind: string
{
    case Token = 'token';
    case Step = 'step';
    case Sleep = 'sleep';
    case Wait = 'wait';
    case Inbox = 'inbox';
}
