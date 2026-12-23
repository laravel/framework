<?php

namespace Illuminate\Tests\View\Blade;

final class BladeHasStackTest extends AbstractBladeTestCase
{
    public function testHasStackStatementsAreCompiled(): void
    {
        $string = '@hasStack("stack")
breeze
@endif';
        $expected = '<?php if (! $__env->isStackEmpty("stack")): ?>
breeze
<?php endif; ?>';
        $this->assertEquals($expected, $this->compiler->compileString($string));
    }
}
