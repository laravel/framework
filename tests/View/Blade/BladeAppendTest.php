<?php

namespace Illuminate\Tests\View\Blade;

final class BladeAppendTest extends AbstractBladeTestCase
{
    public function testAppendSectionsAreCompiled(): void
    {
        $this->assertSame('<?php $__env->appendSection(); ?>', $this->compiler->compileString('@append'));
    }
}
