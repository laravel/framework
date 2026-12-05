<?php

namespace Illuminate\Tests\View\Blade;

class BladeStyleTest extends AbstractBladeTestCase
{
    public function testStylesAreConditionallyCompiledFromArray()
    {
        $string = "<span @style(['font-weight: bold', 'text-decoration: underline', 'color: red' => true, 'margin-top: 10px' => false])></span>";
        $expected = "<span style=\"<?php echo e(\\Illuminate\\Support\\Arr::toCssStyles(['font-weight: bold', 'text-decoration: underline', 'color: red' => true, 'margin-top: 10px' => false])); ?>\"></span>";

        $this->assertEquals($expected, $this->compiler->compileString($string));
    }

    public function testStyleValuesAreEscaped()
    {
        $string = "<span @style(['x\" onmouseover=\"alert(1)'])></span>";
        $compiled = $this->compiler->compileString($string);

        ob_start();
        eval('?>'.$compiled);
        $output = ob_get_clean();

        $this->assertStringContainsString('&quot;', $output);
        $this->assertStringNotContainsString('onmouseover="alert(1)"', $output);
    }
}
