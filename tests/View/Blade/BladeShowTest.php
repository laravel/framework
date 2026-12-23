<?php

namespace Illuminate\Tests\View\Blade;

final class BladeShowTest extends AbstractBladeTestCase
{
    public function testShowsAreCompiled(): void
    {
        $this->assertSame('<?php echo $__env->yieldSection(); ?>', $this->compiler->compileString('@show'));
    }
}
