<?php

namespace Illuminate\Tests\View;

use Closure;
use Illuminate\Config\Repository as Config;
use Illuminate\Container\Container;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\Factory as FactoryContract;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\HtmlString;
use Illuminate\View\Component;
use Illuminate\View\ComponentSlot;
use Illuminate\View\Factory;
use Illuminate\View\RawTemplate;
use Illuminate\View\View;
use JMac\Testing\Double;
use JMac\Testing\Integrations\PHPUnit\VerifiesDoubles;
use PHPUnit\Framework\TestCase;

final class ComponentTest extends TestCase
{
    use VerifiesDoubles;

    private $viewFactory;

    private $config;

    protected function setUp(): void
    {
        $this->config = Double::for(Config::class);

        $container = new Container;

        $this->viewFactory = Double::for(Factory::class);

        $container->instance('view', $this->viewFactory);
        $container->alias('view', FactoryContract::class);
        $container->instance('config', $this->config);

        Container::setInstance($container);
        Facade::setFacadeApplication($container);
    }

    protected function tearDown(): void
    {
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        Container::setInstance(null);
        Component::flushCache();
        Component::forgetFactory();
        Component::resolveComponentsUsing(null);
    }

    public function testInlineViewsGetCreated()
    {
        $this->config->expects('get')->with('view.compiled')->returns('/tmp');
        $this->viewFactory->expects('exists')->returns(false);
        $this->viewFactory->expects('addNamespace')->with('__components', '/tmp');

        $component = new TestInlineViewComponent;
        $this->assertSame('__components::57b7a54afa0eb51fd9b88eec031c9e9e', $component->resolveView());
    }

    public function testRawTemplatesGetCreated()
    {
        $this->config->expects('get')->with('view.compiled')->returns('/tmp');
        $this->viewFactory->expects('exists')->never();
        $this->viewFactory->expects('addNamespace')->with('__components', '/tmp');

        $component = new TestRawTemplateComponent;

        $this->assertSame('__components::'.hash('xxh128', 'Hello {{ $title }}'), $component->resolveView());
    }

    public function testRawTemplatesAreNeverResolvedAsViewNames()
    {
        $this->config->expects('get')->with('view.compiled')->returns('/tmp');
        $this->viewFactory->expects('exists')->never();
        $this->viewFactory->expects('addNamespace')->with('__components', '/tmp');

        $component = new class extends Component
        {
            public function render(): RawTemplate
            {
                return new RawTemplate('alert');
            }
        };

        $viewPath = $component->resolveView();

        $this->assertSame('__components::'.hash('xxh128', 'alert'), $viewPath);
        $this->assertSame('alert', file_get_contents('/tmp/'.hash('xxh128', 'alert').'.blade.php'));
    }

    public function testRenderingRawTemplateClosureFromComponent()
    {
        $this->config->expects('get')->with('view.compiled')->returns('/tmp');
        $this->viewFactory->expects('exists')->never();
        $this->viewFactory->expects('addNamespace')->with('__components', '/tmp');

        $component = new class extends Component
        {
            public function render()
            {
                return function (array $data): RawTemplate {
                    return new RawTemplate('<p>Hello {{ $title }}</p>');
                };
            }
        };

        $closure = $component->resolveView();

        $this->assertInstanceOf(Closure::class, $closure);

        $viewPath = $closure([]);

        $hash = hash('xxh128', '<p>Hello {{ $title }}</p>');
        $this->assertSame("__components::{$hash}", $viewPath);
        $this->assertSame('<p>Hello {{ $title }}</p>', file_get_contents("/tmp/{$hash}.blade.php"));
    }

    public function testBladeViewCacheWithRawTemplateComponent()
    {
        $component = new TestRawTemplateComponent;

        $this->viewFactory->expects('exists')->never();
        $this->config->expects('get')->times(2)->with('view.compiled')->returns('/tmp');
        $this->viewFactory->expects('addNamespace')->with('__components', '/tmp')->times(2);

        $compiledViewName = '__components::'.hash('xxh128', 'Hello {{ $title }}');

        $this->assertSame($compiledViewName, $component->resolveView());
        $this->assertSame($compiledViewName, $component->resolveView());

        $cache = (fn () => $component::$rawTemplateViewCache)->call($component);
        $this->assertSame([$component::class.'::Hello {{ $title }}' => $compiledViewName], $cache);

        $component::flushCache();

        $cache = (fn () => $component::$rawTemplateViewCache)->call($component);
        $this->assertSame([], $cache);

        $this->assertSame($compiledViewName, $component->resolveView());
        $this->assertSame($compiledViewName, $component->resolveView());
    }

    public function testRawTemplatesDoNotShareCacheWithViewNames()
    {
        $this->viewFactory->expects('exists')->times(1)->with('alert')->returns(true);
        $this->config->expects('get')->with('view.compiled')->returns('/tmp');
        $this->viewFactory->expects('addNamespace')->with('__components', '/tmp');

        $this->assertSame('alert', (new TestViewNameOrRawTemplateComponent('alert'))->resolveView());

        $this->assertSame(
            '__components::'.hash('xxh128', 'alert'),
            (new TestViewNameOrRawTemplateComponent(new RawTemplate('alert')))->resolveView()
        );
    }

    public function testRegularViewsGetReturnedUsingViewHelper()
    {
        $view = Double::for(View::class);
        $this->viewFactory->expects('make')->with('alert', [], [])->returns($view);

        $component = new TestRegularViewComponentUsingViewHelper;

        $this->assertSame($view, $component->resolveView());
    }

    public function testRenderingStringClosureFromComponent()
    {
        $this->config->expects('get')->with('view.compiled')->returns('/tmp');
        $this->viewFactory->expects('exists')->returns(false);
        $this->viewFactory->expects('addNamespace')->with('__components', '/tmp');

        $component = new class() extends Component
        {
            public function __construct(protected $title = 'World')
            {
            }

            public function render()
            {
                return function (array $data): string {
                    return "<p>Hello {$this->title}</p>";
                };
            }
        };

        $closure = $component->resolveView();

        $viewPath = $closure([]);

        $this->assertInstanceOf(Closure::class, $closure);
        $this->assertSame('__components::9cc08f5001b343c093ee1a396da820dc', $viewPath);

        $hash = str_replace('__components::', '', $viewPath);
        $this->assertSame('<p>Hello World</p>', file_get_contents("/tmp/{$hash}.blade.php"));
    }

    public function testRegularViewsGetReturnedUsingViewMethod()
    {
        $view = Double::for(View::class);
        $this->viewFactory->expects('make')->with('alert', [], [])->returns($view);

        $component = new TestRegularViewComponentUsingViewMethod;

        $this->assertSame($view, $component->resolveView());
    }

    public function testRegularViewNamesGetReturned()
    {
        $this->viewFactory->expects('exists')->returns(true);
        $this->viewFactory->expects('addNamespace')->never();

        $component = new TestRegularViewNameViewComponent;

        $this->assertSame('alert', $component->resolveView());
    }

    public function testHtmlableGetReturned()
    {
        $component = new TestHtmlableReturningViewComponent;

        $view = $component->resolveView();

        $this->assertInstanceOf(Htmlable::class, $view);
        $this->assertSame('<p>Hello foo</p>', $view->toHtml());
    }

    public function testResolveWithUnresolvableDependency()
    {
        $this->expectExceptionObject(new BindingResolutionException('Unresolvable dependency resolving'));

        TestInlineViewComponentWhereRenderDependsOnProps::resolve([]);
    }

    public function testResolveDependenciesWithoutContainer()
    {
        $component = TestInlineViewComponentWhereRenderDependsOnProps::resolve(['content' => 'foo']);
        $this->assertSame('foo', $component->render());

        $component = new class extends Component
        {
            public $content;

            public function __construct($a = null, $b = null)
            {
                $this->content = $a.$b;
            }

            public function render()
            {
                return $this->content;
            }
        };

        $component = $component::resolve(['a' => 'a', 'b' => 'b']);
        $component = $component::resolve(['b' => 'b', 'a' => 'a']);
        $this->assertSame('ab', $component->render());
    }

    public function testResolveDependenciesWithContainerIfNecessary()
    {
        $component = TestInlineViewComponentWithContainerDependencies::resolve([]);
        $this->assertSame($this->viewFactory, $component->dependency);

        $component = TestInlineViewComponentWithContainerDependenciesAndProps::resolve(['content' => 'foo']);
        $this->assertSame($this->viewFactory, $component->dependency);
        $this->assertSame('foo', $component->render());
    }

    public function testResolveComponentsUsing()
    {
        $component = new TestInlineViewComponent;

        Component::resolveComponentsUsing(function ($class, $data) use ($component) {
            $this->assertSame(Component::class, $class, 'It takes the component class name as the first parameter.');
            $this->assertSame(['foo' => 'bar'], $data, 'It takes the given data as the second parameter.');

            return $component;
        });

        $this->assertSame($component, Component::resolve(['foo' => 'bar']));
    }

    public function testBladeViewCacheWithRegularViewNameViewComponent()
    {
        $component = new TestRegularViewNameViewComponent;

        $this->viewFactory->expects('exists')->times(2)->returns(true);

        $this->assertSame('alert', $component->resolveView());
        $this->assertSame('alert', $component->resolveView());
        $this->assertSame('alert', $component->resolveView());
        $this->assertSame('alert', $component->resolveView());

        $cache = (fn () => $component::$bladeViewCache)->call($component);
        $this->assertSame([$component::class.'::alert' => 'alert'], $cache);

        $component::flushCache();

        $cache = (fn () => $component::$bladeViewCache)->call($component);
        $this->assertSame([], $cache);

        $this->assertSame('alert', $component->resolveView());
        $this->assertSame('alert', $component->resolveView());
        $this->assertSame('alert', $component->resolveView());
        $this->assertSame('alert', $component->resolveView());
    }

    public function testBladeViewCacheWithInlineViewComponent()
    {
        $component = new TestInlineViewComponent;

        $this->viewFactory->expects('exists')->times(2)->returns(false);

        $this->config->expects('get')->times(2)->with('view.compiled')->returns('/tmp');

        $this->viewFactory->expects('addNamespace')
            ->with('__components', '/tmp')
            ->times(2);

        $compiledViewName = '__components::57b7a54afa0eb51fd9b88eec031c9e9e';
        $contents = '::Hello {{ $title }}';
        $cacheKey = $component::class.$contents;

        $this->assertSame($compiledViewName, $component->resolveView());
        $this->assertSame($compiledViewName, $component->resolveView());
        $this->assertSame($compiledViewName, $component->resolveView());
        $this->assertSame($compiledViewName, $component->resolveView());

        $cache = (fn () => $component::$bladeViewCache)->call($component);
        $this->assertSame([$cacheKey => $compiledViewName], $cache);

        $component::flushCache();

        $cache = (fn () => $component::$bladeViewCache)->call($component);
        $this->assertSame([], $cache);

        $this->assertSame($compiledViewName, $component->resolveView());
        $this->assertSame($compiledViewName, $component->resolveView());
        $this->assertSame($compiledViewName, $component->resolveView());
        $this->assertSame($compiledViewName, $component->resolveView());
    }

    public function testBladeViewCacheWithInlineViewComponentWhereRenderDependsOnProps()
    {
        $componentA = new TestInlineViewComponentWhereRenderDependsOnProps('A');
        $componentB = new TestInlineViewComponentWhereRenderDependsOnProps('B');

        $this->viewFactory->expects('exists')->times(2)->returns(false);

        $this->config->expects('get')->times(2)->with('view.compiled')->returns('/tmp');

        $this->viewFactory->expects('addNamespace')
            ->with('__components', '/tmp')
            ->times(2);

        $compiledViewNameA = '__components::9b0498cbe3839becd0d496e05c553485';
        $compiledViewNameB = '__components::9d1b9bc4078a3e7274d3766ca02423f3';
        $cacheAKey = $componentA::class.'::A';
        $cacheBKey = $componentB::class.'::B';

        $this->assertSame($compiledViewNameA, $componentA->resolveView());
        $this->assertSame($compiledViewNameA, $componentA->resolveView());
        $this->assertSame($compiledViewNameB, $componentB->resolveView());
        $this->assertSame($compiledViewNameB, $componentB->resolveView());

        $cacheA = (fn () => $componentA::$bladeViewCache)->call($componentA);
        $cacheB = (fn () => $componentB::$bladeViewCache)->call($componentB);
        $this->assertSame($cacheA, $cacheB);
        $this->assertSame([
            $cacheAKey => $compiledViewNameA,
            $cacheBKey => $compiledViewNameB,
        ], $cacheA);

        $componentA::flushCache();

        $cacheA = (fn () => $componentA::$bladeViewCache)->call($componentA);
        $cacheB = (fn () => $componentB::$bladeViewCache)->call($componentB);
        $this->assertSame($cacheA, $cacheB);
        $this->assertSame([], $cacheA);
    }

    public function testFactoryGetsSharedBetweenComponents()
    {
        $regular = new TestRegularViewNameViewComponent;
        $inline = new TestInlineViewComponent;

        $getFactory = fn ($component) => (fn () => $component->factory())->call($component);

        $this->assertSame($this->viewFactory, $getFactory($regular));

        Container::getInstance()->instance('view', 'foo');
        $this->assertSame($this->viewFactory, $getFactory($inline));

        Component::forgetFactory();
        $this->assertNotSame($this->viewFactory, $getFactory($inline));
    }

    public function testComponentSlotIsEmpty()
    {
        $slot = new ComponentSlot();

        $this->assertTrue((bool) $slot->isEmpty());
    }

    public function testComponentSlotSanitizedEmpty()
    {
        // default sanitizer should remove all html tags
        $slot = new ComponentSlot('<!-- test -->');

        $linebreakingSlot = new ComponentSlot("\n  \t");

        $moreComplexSlot = new ComponentSlot('<!--
        <p>commented HTML</p>
        <img border="0" src="" alt="">
        -->');

        $this->assertFalse((bool) $slot->hasActualContent());
        $this->assertFalse((bool) $linebreakingSlot->hasActualContent('trim'));
        $this->assertFalse((bool) $moreComplexSlot->hasActualContent());
    }

    public function testComponentSlotSanitizedNotEmpty()
    {
        // default sanitizer should remove all html tags
        $slot = new ComponentSlot('<!-- test -->not empty');

        $linebreakingSlot = new ComponentSlot("\ntest  \t");

        $moreComplexSlot = new ComponentSlot('before<!--
        <p>commented HTML</p>
        <img border="0" src="" alt="">
        -->after');

        $this->assertTrue((bool) $slot->hasActualContent());
        $this->assertTrue((bool) $linebreakingSlot->hasActualContent('trim'));
        $this->assertTrue((bool) $moreComplexSlot->hasActualContent());
    }

    public function testComponentSlotIsNotEmpty()
    {
        $slot = new ComponentSlot('test');

        $anotherSlot = new ComponentSlot('test<!-- test -->');

        $moreComplexSlot = new ComponentSlot('t<!--
        <p>Look at this cool image:</p>
        <img border="0" src="pic_trulli.jpg" alt="Trulli">
        -->est');

        $this->assertTrue((bool) $slot->hasActualContent());
        $this->assertTrue((bool) $anotherSlot->hasActualContent());
        $this->assertTrue((bool) $moreComplexSlot->hasActualContent());
    }

    public function testDataOnlyIncludesNonStaticNonIgnoredPublicProperties(): void
    {
        $component = new TestComponentWithStaticAndIgnoredProperties;

        $data = $component->data();

        $this->assertSame('bar', $data['visible']);
        $this->assertArrayNotHasKey('staticProp', $data);
        $this->assertArrayNotHasKey('__hidden', $data);
    }

    public function testDataDoesNotIncludeTheComponentsOwnMethods(): void
    {
        $component = new TestComponentWithStaticAndIgnoredProperties;

        $this->assertSame(['visible', 'componentName', 'attributes'], array_keys($component->data()));
    }
}

class TestComponentWithStaticAndIgnoredProperties extends Component
{
    public static $staticProp = 'static';

    public $__hidden = 'hidden';

    public $visible = 'bar';

    public function render(): string
    {
        return 'Hello';
    }
}

class TestInlineViewComponent extends Component
{
    public function __construct(public $title = 'foo')
    {
    }

    public function render(): string
    {
        return 'Hello {{ $title }}';
    }
}

class TestRawTemplateComponent extends Component
{
    public function __construct(public $title = 'foo')
    {
    }

    public function render(): RawTemplate
    {
        return new RawTemplate('Hello {{ $title }}');
    }
}

class TestViewNameOrRawTemplateComponent extends Component
{
    public function __construct(protected $view)
    {
    }

    public function render()
    {
        return $this->view;
    }
}

class TestInlineViewComponentWithContainerDependencies extends Component
{
    /**
     * @var FactoryContract
     */
    public $dependency;

    public function __construct(FactoryContract $dependency)
    {
        $this->dependency = $dependency;
    }

    public function render(): string
    {
        return '';
    }
}

class TestInlineViewComponentWithContainerDependenciesAndProps extends Component
{
    public $content;

    /**
     * @var FactoryContract
     */
    public $dependency;

    public function __construct(FactoryContract $dependency, $content)
    {
        $this->content = $content;
        $this->dependency = $dependency;
    }

    public function render()
    {
        return $this->content;
    }
}

class TestInlineViewComponentWhereRenderDependsOnProps extends Component
{
    public function __construct(public $content)
    {
    }

    public function render()
    {
        return $this->content;
    }
}

class TestRegularViewComponentUsingViewHelper extends Component
{
    public function __construct(public $title = 'foo')
    {
    }

    public function render()
    {
        return view('alert');
    }
}

class TestRegularViewComponentUsingViewMethod extends Component
{
    public function __construct(public $title = 'foo')
    {
    }

    public function render()
    {
        return $this->view('alert');
    }
}

class TestRegularViewNameViewComponent extends Component
{
    public function __construct(public $title = 'foo')
    {
    }

    public function render(): string
    {
        return 'alert';
    }
}

class TestHtmlableReturningViewComponent extends Component
{
    public function __construct(protected $title = 'foo')
    {
    }

    public function render(): HtmlString
    {
        return new HtmlString("<p>Hello {$this->title}</p>");
    }
}
