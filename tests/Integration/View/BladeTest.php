<?php

namespace Illuminate\Tests\Integration\View;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\View;
use Illuminate\View\Component;
use Illuminate\View\ComponentAttributeBag;
use Illuminate\View\DynamicComponent;
use Illuminate\View\RawTemplate;
use Illuminate\View\ViewException;
use InvalidArgumentException;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\RequiresOperatingSystem;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use ReflectionProperty;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Finder\SplFileInfo;

use function Illuminate\Filesystem\join_paths;
use function ini_get;
use function Orchestra\Testbench\artisan;
use function Orchestra\Testbench\phpunit_version_compare;

final class BladeTest extends TestCase
{
    protected function tearDown(): void
    {
        artisan($this, 'view:clear');

        parent::tearDown();
    }

    public function test_rendering_blade_string(): void
    {
        $this->assertSame('Hello Taylor', Blade::render('Hello {{ $name }}', ['name' => 'Taylor']));
    }

    public function test_class_directive_escapes_attribute_value(): void
    {
        $html = Blade::render('<div @class(["bg-$theme-500" => true, "font-bold"])></div>', [
            'theme' => '"><script>alert(1)</script>',
        ]);

        $this->assertSame('<div class="bg-&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;-500 font-bold"></div>', $html);
    }

    public function test_class_directive_does_not_double_encode_escaped_values(): void
    {
        $html = Blade::render('<div @class([e($theme)])></div>', ['theme' => 'a&b']);

        $this->assertSame('<div class="a&amp;b"></div>', $html);
    }

    public function test_style_directive_escapes_attribute_value(): void
    {
        $html = Blade::render('<div @style(["background-color: $color"])></div>', [
            'color' => '"><script>alert(1)</script>',
        ]);

        $this->assertSame('<div style="background-color: &quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;;"></div>', $html);
    }

    public function test_style_directive_keeps_quoted_values_inside_attribute(): void
    {
        $html = Blade::render(<<<'BLADE'
<div @style(['font-family: "Fira Code", monospace'])></div>
BLADE);

        $this->assertSame('<div style="font-family: &quot;Fira Code&quot;, monospace;"></div>', $html);
    }

    public function test_method_directive_escapes_attribute_value(): void
    {
        $this->assertSame(
            '<input type="hidden" name="_method" value="PUT">',
            Blade::render('@method("PUT")')
        );

        $this->assertSame(
            '<input type="hidden" name="_method" value="&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;">',
            Blade::render('@method($method)', ['method' => '"><script>alert(1)</script>'])
        );
    }

    public function test_rendering_blade_long_maxpathlen_string(): void
    {
        $longString = str_repeat('a', PHP_MAXPATHLEN);

        $result = Blade::render($longString.'{{ $name }}', ['name' => 'a']);

        $this->assertSame($longString.'a', $result);
    }

    #[RunInSeparateProcess]
    public function test_rendering_blade_long_maxpathlen_string_with_exact_length(): void
    {
        // The PHP_MAXPATHLEN restriction is only active, if
        // open_basedir is set and active. Otherwise, the check
        // for the PHP_MAXPATHLEN is not active.
        if (ini_get('open_basedir') === '' && phpunit_version_compare('12.1.0', '<')) {
            $openBaseDir = explode(DIRECTORY_SEPARATOR, __DIR__)[0].DIRECTORY_SEPARATOR.PATH_SEPARATOR.sys_get_temp_dir();
            $iniSet = ini_set(
                'open_basedir',
                $openBaseDir
            );

            $this->assertNotFalse($iniSet, 'Could not set config for open_basedir.');
        }

        for ($i = PHP_MAXPATHLEN - 200; $i <= PHP_MAXPATHLEN + 1; $i++) {
            $longString = str_repeat('x', $i);

            $result = Blade::render($longString);

            $this->assertSame($longString, $result);
        }
    }

    public function test_rendering_blade_component_instance(): void
    {
        $component = new HelloComponent('Taylor');

        $this->assertSame('Hello Taylor', Blade::renderComponent($component));
    }

    public function test_rendering_raw_template_component_instance(): void
    {
        $component = new RawTemplateHelloComponent('Taylor');

        $this->assertSame('Hello Taylor', Blade::renderComponent($component));
    }

    public function test_rendering_raw_template_closure_component_instance(): void
    {
        $component = new RawTemplateClosureComponent('Taylor');

        $this->assertSame('Hello Taylor', Blade::renderComponent($component));
    }

    public function test_raw_template_is_never_resolved_as_a_view_name(): void
    {
        $this->assertTrue(View::exists('hello'));

        $component = new RawTemplateViewNameComponent;

        $this->assertSame('hello', Blade::renderComponent($component));
    }

    public function test_basic_blade_rendering(): void
    {
        $view = View::make('hello', ['name' => 'Taylor'])->render();

        $this->assertSame('Hello Taylor', trim($view));
    }

    public function test_rendering_a_component(): void
    {
        $view = View::make('uses-panel', ['name' => 'Taylor'])->render();

        $this->assertSame('<div class="ml-2">
    Hello Taylor
</div>', trim($view));
    }

    public function test_rendering_a_dynamic_component(): void
    {
        $view = View::make('uses-panel-dynamically', ['name' => 'Taylor'])->render();

        $this->assertSame('<div class="ml-2" wire:model="foo" wire:model.lazy="bar">
    Hello Taylor
</div>', trim($view));
    }

    public function test_rendering_the_same_dynamic_component_with_different_attributes(): void
    {
        $view = View::make('varied-dynamic-calls')->render();

        $this->assertSame('<span class="text-medium">
    Hello Taylor
</span>
<span >
    Hello Samuel
</span>', trim($view));
    }

    public function test_inline_link_type_attributes_dont_add_extra_spacing_at_end(): void
    {
        $view = View::make('uses-link')->render();

        $this->assertSame('This is a sentence with a <a href="https://laravel.com">link</a>.', trim($view));
    }

    public function test_appendable_attributes(): void
    {
        $view = View::make('uses-appendable-panel', ['name' => 'Taylor', 'withInjectedValue' => true])->render();

        $this->assertSame('<div class="mt-4 bg-gray-100" data-controller="inside-controller outside-controller" foo="bar">
    Hello Taylor
</div>', trim($view));

        $view = View::make('uses-appendable-panel', ['name' => 'Taylor', 'withInjectedValue' => false])->render();

        $this->assertSame('<div class="mt-4 bg-gray-100" data-controller="inside-controller" foo="bar">
    Hello Taylor
</div>', trim($view));
    }

    public function tested_nested_anonymous_attribute_proxying_works_correctly(): void
    {
        $view = View::make('uses-child-input')->render();

        $this->assertSame('<input class="disabled-class" foo="bar" type="text" disabled />', trim($view));
    }

    public function test_consume_defaults(): void
    {
        $view = View::make('consume')->render();

        $this->assertSame('<h1>Menu</h1>
<div>Slot: A, Color: orange, Default: foo</div>
<div>Slot: B, Color: red, Default: foo</div>
<div>Slot: C, Color: blue, Default: foo</div>
<div>Slot: D, Color: red, Default: foo</div>
<div>Slot: E, Color: red, Default: foo</div>
<div>Slot: F, Color: yellow, Default: foo</div>', trim($view));
    }

    public function test_consume_with_props(): void
    {
        $view = View::make('consume', ['color' => 'rebeccapurple'])->render();

        $this->assertSame('<h1>Menu</h1>
<div>Slot: A, Color: orange, Default: foo</div>
<div>Slot: B, Color: rebeccapurple, Default: foo</div>
<div>Slot: C, Color: blue, Default: foo</div>
<div>Slot: D, Color: rebeccapurple, Default: foo</div>
<div>Slot: E, Color: rebeccapurple, Default: foo</div>
<div>Slot: F, Color: yellow, Default: foo</div>', trim($view));
    }

    public function test_name_attribute_can_be_used_if_using_short_slot_names(): void
    {
        $content = Blade::render('<x-input-with-slot>
    <x-slot:input name="my_form_field" class="text-input-lg" data-test="data">Test</x-slot:input>
</x-input-with-slot>');

        $this->assertSame('<div>
    <input type="text" class="input text-input-lg" data-test="data" name="my_form_field" />
</div>', trim($content));
    }

    public function test_name_attribute_cant_be_used_if_not_using_short_slot_names(): void
    {
        $content = Blade::render('<x-input-with-slot>
    <x-slot name="input" class="text-input-lg" data-test="data">Test</x-slot>
</x-input-with-slot>');

        $this->assertSame('<div>
    <input type="text" class="input text-input-lg" data-test="data" />
</div>', trim($content));
    }

    public function test_bound_name_attribute_can_be_used_if_using_short_slot_names(): void
    {
        $content = Blade::render('<x-input-with-slot>
    <x-slot:input :name="\'my_form_field\'" class="text-input-lg" data-test="data">Test</x-slot:input>
</x-input-with-slot>');

        $this->assertSame('<div>
    <input type="text" class="input text-input-lg" data-test="data" name="my_form_field" />
</div>', trim($content));
    }

    public function test_bound_name_attribute_can_be_used_if_using_short_slot_names_and_not_first_attribute(): void
    {
        $content = Blade::render('<x-input-with-slot>
    <x-slot:input class="text-input-lg" :name="\'my_form_field\'" data-test="data">Test</x-slot:input>
</x-input-with-slot>');

        $this->assertSame('<div>
    <input type="text" class="input text-input-lg" name="my_form_field" data-test="data" />
</div>', trim($content));
    }

    public function test_dynamic_component_slot_attributes_are_not_compiled_as_blade(): void
    {
        $payload = '{{ 7191 * 2 }}';

        $static = Blade::render('<x-input-with-slot>
    <x-slot:input :data-x="$payload">Test</x-slot:input>
</x-input-with-slot>', ['payload' => $payload]);

        $dynamic = Blade::render('<x-dynamic-component component="input-with-slot">
    <x-slot:input :data-x="$payload">Test</x-slot:input>
</x-dynamic-component>', ['payload' => $payload]);

        $this->assertStringContainsString('data-x="{{ 7191 * 2 }}"', $static);
        $this->assertStringNotContainsString('14382', $dynamic);
        $this->assertSame(trim($static), trim($dynamic));
    }

    public function test_dynamic_component_renders_bound_attributes_like_class_component_tag(): void
    {
        Blade::component('attributes-hello', AttributesHelloComponent::class);
        (new ReflectionProperty(DynamicComponent::class, 'compiler'))->setValue(null, null);

        $data = [
            'name' => 'Taylor & Co',
            'title' => '"Quotes" & <tags>',
            'bag' => new ComponentAttributeBag(['class' => 'a&amp;b']),
        ];

        foreach ([':title="$title"', 'title="{{ $title }}"', ':class="$title" :attributes="$bag"'] as $attributes) {
            $static = Blade::render('<x-attributes-hello :name="$name" '.$attributes.' />', $data);
            $dynamic = Blade::render('<x-dynamic-component component="attributes-hello" :name="$name" '.$attributes.' />', $data);

            $this->assertSame(trim($static), trim($dynamic));
        }

        $this->assertSame(
            '<div title="&quot;Quotes&quot; &amp; &lt;tags&gt;">Hello Taylor &amp; Co</div>',
            trim(Blade::render('<x-dynamic-component component="attributes-hello" :name="$name" :title="$title" />', $data))
        );
    }

    public function test_dynamic_component_names_are_not_compiled_as_blade(): void
    {
        $cases = [
            ['<x-dynamic-component :component="$payload" />', 'mail::a{{ 7191 * 2 }}'],
            ['<x-dynamic-component component="link" href="#"><x-slot :name="$payload">inner</x-slot></x-dynamic-component>', 'h"><?php echo 7191 * 2; ?>'],
            ['<x-dynamic-component component="link" :attributes="new \Illuminate\View\ComponentAttributeBag([\'href\' => \'#\', $payload => 1])" />', "y'])?><?=7191*2?><?php if(0):?>"],
        ];

        foreach ($cases as [$template, $payload]) {
            ob_start();

            try {
                Blade::render($template, ['payload' => $payload]);
                $this->fail('Expected the invalid name to be rejected.');
            } catch (ViewException $e) {
                $this->assertInstanceOf(InvalidArgumentException::class, $e->getPrevious());
            } finally {
                $this->assertStringNotContainsString('14382', ob_get_clean());
            }
        }
    }

    public function test_no_name_passed_to_slot_uses_default_name(): void
    {
        $content = Blade::render('<x-link href="#"><x-slot>default slot</x-slot></x-link>');

        $this->assertSame('<a href="#">default slot</a>', trim($content));
    }

    public function testViewCacheCommandHandlesConfiguredBladeExtensions(): void
    {
        View::addExtension('sh', 'blade');
        $this->artisan('view:cache');

        $compiledFiles = Finder::create()->in(Config::get('view.compiled'))->files();
        $found = collect($compiledFiles)
            ->contains(fn (SplFileInfo $file): bool => str_contains($file->getContents(), 'echo "<?php echo e($scriptMessage); ?>" > output.log'));
        $this->assertTrue($found);
    }

    public function test_include_scoped_does_not_inherit_parent_scope(): void
    {
        // Regular @include passes parent scope variables
        $regularInclude = View::make('uses-include-regular', [
            'parentVar' => 'parent-value',
            'explicitVar' => 'explicit-value',
        ])->render();

        $this->assertSame('Parent: parent-value, Explicit: explicit-value', trim($regularInclude));

        // @includeIsolated does NOT pass parent scope variables
        $scopedInclude = View::make('uses-include-scoped', [
            'parentVar' => 'parent-value',
            'explicitVar' => 'explicit-value',
        ])->render();

        $this->assertSame('Parent: undefined, Explicit: explicit-value', trim($scopedInclude));
    }

    public function test_view_cache_command_deduplicates_paths_before_compiling(): void
    {
        View::addNamespace('templates', join_paths(__DIR__, 'Fixtures', 'templates'));
        View::addNamespace('components', join_paths(__DIR__, 'Fixtures', 'templates', 'components'));

        Blade::partialMock()->expects('compile')->with(realpath(__DIR__.'/Fixtures/templates/components/panel.blade.php'));

        $this->artisan('view:cache');
    }

    #[RequiresOperatingSystem('Linux|Darwin')]
    public function test_view_cache_command_compiles_namespaced_views_at_the_path_they_render_from(): void
    {
        View::addNamespace('components', join_paths(__DIR__, 'Fixtures', 'templates', 'components', '..', 'components'));

        $this->artisan('view:cache');

        $this->assertFileExists(Blade::getCompiledPath(View::getFinder()->find('components::panel')));
    }

    /** {@inheritdoc} */
    #[\Override]
    protected function defineEnvironment($app): void
    {
        $app['config']->set('view.paths', [__DIR__.'/Fixtures/templates']);
    }
}

class HelloComponent extends Component
{
    /**
     * @var string
     */
    public $name;

    public function __construct(string $name)
    {
        $this->name = $name;
    }

    public function render(): string
    {
        return 'Hello {{ $name }}';
    }
}

class AttributesHelloComponent extends Component
{
    public function __construct(public string $name)
    {
    }

    public function render(): string
    {
        return '<div {{ $attributes }}>Hello {{ $name }}</div>';
    }
}

class RawTemplateHelloComponent extends Component
{
    public function __construct(public string $name)
    {
    }

    public function render(): RawTemplate
    {
        return new RawTemplate('Hello {{ $name }}');
    }
}

class RawTemplateClosureComponent extends Component
{
    public function __construct(public string $name)
    {
    }

    public function render()
    {
        return function (array $data): RawTemplate {
            return new RawTemplate('Hello {{ $name }}');
        };
    }
}

class RawTemplateViewNameComponent extends Component
{
    public function render(): RawTemplate
    {
        return new RawTemplate('hello');
    }
}
