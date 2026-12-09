<?php

namespace Illuminate\Tests\Integration\Workflow\Fixtures;

use Illuminate\Workflow\Attributes\Name;
use Illuminate\Workflow\Run;
use Illuminate\Workflow\Workflow;

#[Name('discovered')]
class DiscoveredWorkflow extends Workflow
{
    public function handle(Run $run): void
    {
        //
    }
}
