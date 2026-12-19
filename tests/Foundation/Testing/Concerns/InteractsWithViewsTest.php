<?php

namespace Illuminate\Tests\Foundation\Testing\Concerns;

use Illuminate\Foundation\Testing\Concerns\InteractsWithViews;
use Illuminate\Testing\TestComponent;
use Illuminate\View\Component;
use Orchestra\Testbench\TestCase;

class InteractsWithViewsTest extends TestCase
{
    use InteractsWithViews;

    public function testBladeCorrectlyRendersString(): void
    {
        $string = (string) $this->blade('@if(true)test @endif');

        $this->assertSame('test ', $string);
    }

    public function testComponentCanAccessPublicProperties(): void
    {
        $exampleComponent = new class extends Component
        {
            public $foo = 'bar';

            public function speak(): string
            {
                return 'hello';
            }

            public function render(): string
            {
                return 'rendered content';
            }
        };

        $component = $this->component($exampleComponent::class);

        $this->assertSame('bar', $component->foo);
        $this->assertSame('hello', $component->speak());
        $component->assertSee('content');
    }

    public function testComponentMacroable(): void
    {
        TestComponent::macro('foo', fn (): string => 'bar');

        $exampleComponent = new class extends Component
        {
            public function render(): string
            {
                return 'rendered content';
            }
        };

        $component = $this->component($exampleComponent::class);

        $this->assertSame('bar', $component->foo());
    }
}
