<?php

namespace Illuminate\Tests\View\Blade;

class BladeClassTest extends AbstractBladeTestCase
{
    public function testClassesAreConditionallyCompiledFromArray()
    {
        $string = "<span @class(['font-bold', 'mt-4', 'ml-2' => true, 'mr-2' => false])></span>";
        $expected = "<span class=\"<?php echo e(\\Illuminate\\Support\\Arr::toCssClasses(['font-bold', 'mt-4', 'ml-2' => true, 'mr-2' => false])); ?>\"></span>";

        $this->assertEquals($expected, $this->compiler->compileString($string));
    }

    public function testClassValuesAreEscaped()
    {
        $string = "<span @class(['x\" onmouseover=\"alert(1)'])></span>";
        $compiled = $this->compiler->compileString($string);

        ob_start();
        eval('?>'.$compiled);
        $output = ob_get_clean();

        $this->assertStringContainsString('&quot;', $output);
        $this->assertStringNotContainsString('onmouseover="alert(1)"', $output);
    }
}
