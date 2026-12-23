<?php

namespace Illuminate\Tests\Integration\View;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use InvalidArgumentException;
use Orchestra\Testbench\TestCase;

final class BladeAnonymousComponentTest extends TestCase
{
    public function test_anonymous_components_with_custom_paths_can_be_rendered(): void
    {
        Blade::anonymousComponentPath(__DIR__.'/Fixtures/anonymous-components-1', 'layouts');
        Blade::anonymousComponentPath(__DIR__.'/Fixtures/anonymous-components-2');

        $view = View::make('page')->render();

        $this->assertStringContainsString('Panel content.', $view);
        $this->assertStringContainsString('class="app-layout"', $view);
        $this->assertStringContainsString('class="danger-button"', $view);
    }

    public function test_anonymous_components_with_custom_paths_cant_be_rendered_as_normal_views(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Blade::anonymousComponentPath(__DIR__.'/Fixtures/anonymous-components-1', 'layouts');
        Blade::anonymousComponentPath(__DIR__.'/Fixtures/anonymous-components-2');

        View::make('layouts::app')->render();
    }

    public function test_anonymous_components_with_custom_paths_cant_be_rendered_as_normal_views_even_with_no_prefix(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Blade::anonymousComponentPath(__DIR__.'/Fixtures/anonymous-components-1', 'layouts');
        Blade::anonymousComponentPath(__DIR__.'/Fixtures/anonymous-components-2');

        View::make('panel')->render();
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('view.paths', [__DIR__.'/Fixtures/anonymous-components-templates']);
    }
}
