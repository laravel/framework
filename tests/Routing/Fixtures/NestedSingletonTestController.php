<?php

namespace Illuminate\Tests\Routing\Fixtures;

use Illuminate\Routing\Controller;

class NestedSingletonTestController extends Controller
{
    public function show($video): string
    {
        return "singleton show for $video";
    }

    public function edit($video): string
    {
        return "singleton edit for $video";
    }

    public function update($video): string
    {
        return "singleton update for $video";
    }

    public function destroy($video): string
    {
        return "singleton destroy for $video";
    }
}
