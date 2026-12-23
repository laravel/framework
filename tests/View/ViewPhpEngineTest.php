<?php

namespace Illuminate\Tests\View;

use Illuminate\Filesystem\Filesystem;
use Illuminate\View\Engines\PhpEngine;
use PHPUnit\Framework\TestCase;

final class ViewPhpEngineTest extends TestCase
{
    public function testViewsMayBeProperlyRendered(): void
    {
        $engine = new PhpEngine(new Filesystem);
        $this->assertSame('Hello World
', $engine->get(__DIR__.'/Fixtures/basic.php'));
    }
}
