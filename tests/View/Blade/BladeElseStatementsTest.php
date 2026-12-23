<?php

namespace Illuminate\Tests\View\Blade;

final class BladeElseStatementsTest extends AbstractBladeTestCase
{
    public function testElseStatementsAreCompiled(): void
    {
        $string = '@if (name(foo(bar)))
breeze
@else
boom
@endif';
        $expected = '<?php if(name(foo(bar))): ?>
breeze
<?php else: ?>
boom
<?php endif; ?>';
        $this->assertEquals($expected, $this->compiler->compileString($string));
    }
}
