<?php

namespace Illuminate\Workflow;

enum ClaimState
{
    case Claimed;
    case Held;
    case Ended;
}
