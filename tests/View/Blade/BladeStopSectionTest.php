<?php

namespace Illuminate\Tests\View\Blade;

final class BladeStopSectionTest extends AbstractBladeTestCase
{
    public function testStopSectionsAreCompiled(): void
    {
        $this->assertSame('<?php $__env->stopSection(); ?>', $this->compiler->compileString('@stop'));
    }
}
