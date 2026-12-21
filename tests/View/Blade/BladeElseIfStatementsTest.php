<?php

namespace Illuminate\Tests\View\Blade;

final class BladeElseIfStatementsTest extends AbstractBladeTestCase
{
    public function testElseIfStatementsAreCompiled(): void
    {
        $string = '@if(name(foo(bar)))
breeze
@elseif(boom(breeze))
boom
@endif';
        $expected = '<?php if(name(foo(bar))): ?>
breeze
<?php elseif(boom(breeze)): ?>
boom
<?php endif; ?>';
        $this->assertEquals($expected, $this->compiler->compileString($string));
    }
}
