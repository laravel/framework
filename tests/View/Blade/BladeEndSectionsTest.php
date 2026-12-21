<?php

namespace Illuminate\Tests\View\Blade;

final class BladeEndSectionsTest extends AbstractBladeTestCase
{
    public function testEndSectionsAreCompiled(): void
    {
        $this->assertSame('<?php $__env->stopSection(); ?>', $this->compiler->compileString('@endsection'));
    }
}
