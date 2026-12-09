<?php

namespace Illuminate\Tests\View;

use ArrayAccess;
use BadMethodCallException;
use Closure;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Contracts\View\Engine;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Illuminate\View\Factory;
use Illuminate\View\View;
use JMac\Testing\Double;
use JMac\Testing\Integrations\PHPUnit\VerifiesDoubles;
use JMac\Testing\Matching\Argument;
use PHPUnit\Framework\TestCase;

class ViewTest extends TestCase
{
    use VerifiesDoubles;

    public function testDataCanBeSetOnView(): void
    {
        $view = $this->getView();
        $view->with('foo', 'bar');
        $view->with(['baz' => 'boom']);
        $this->assertEquals(['foo' => 'bar', 'baz' => 'boom'], $view->getData());

        $view = $this->getView();
        $view->withFoo('bar')->withBaz('boom');
        $this->assertEquals(['foo' => 'bar', 'baz' => 'boom'], $view->getData());
    }

    public function testRenderProperlyRendersView(): void
    {
        $view = $this->getView(['foo' => 'bar']);
        $view->getFactory()->expects('incrementRender')->ordered();
        $view->getFactory()->expects('callComposer')->ordered()->with($view);
        $view->getFactory()->expects('getShared')->returns(['shared' => 'foo']);
        $view->getEngine()->expects('get')->with('path', ['shared' => 'foo', 'foo' => 'bar'])->returns('contents');
        $view->getFactory()->expects('decrementRender')->ordered();
        $view->getFactory()->expects('flushStateIfDoneRendering');

        $callback = function (View $rendered, $contents) use ($view): void {
            $this->assertEquals($view, $rendered);
            $this->assertSame('contents', $contents);
        };

        $this->assertSame('contents', $view->render($callback));
    }

    public function testRenderHandlingCallbackReturnValues(): void
    {
        $view = $this->getView();
        $view->getFactory()->expects('incrementRender')->times(3);
        $view->getFactory()->expects('callComposer')->times(3);
        $view->getFactory()->expects('getShared')->times(3)->returns(['shared' => 'foo']);
        $view->getEngine()->expects('get')->times(3)->returns('contents');
        $view->getFactory()->expects('decrementRender')->times(3);
        $view->getFactory()->expects('flushStateIfDoneRendering')->times(3);

        $this->assertSame('new contents', $view->render(function (): string {
            return 'new contents';
        }));

        $this->assertEmpty($view->render(function (): string {
            return '';
        }));

        $this->assertSame('contents', $view->render(function (): void {
            //
        }));
    }

    public function testRenderSectionsReturnsEnvironmentSections(): void
    {
        $view = Double::for(View::class)->passthru(new View(Double::for(Factory::class),
            Double::for(Engine::class),
            'view',
            'path',
            []));

        $view->expects('render')->with(Argument::type(Closure::class))->returns($sections = ['foo' => 'bar']);

        $this->assertEquals($sections, $view->renderSections());
    }

    public function testSectionsAreNotFlushedWhenNotDoneRendering(): void
    {
        $view = $this->getView(['foo' => 'bar']);
        $view->getFactory()->expects('incrementRender')->times(2);
        $view->getFactory()->expects('callComposer')->times(2)->with($view);
        $view->getFactory()->expects('getShared')->times(2)->returns(['shared' => 'foo']);
        $view->getEngine()->expects('get')->times(2)->with('path', ['shared' => 'foo', 'foo' => 'bar'])->returns('contents');
        $view->getFactory()->expects('decrementRender')->times(2);
        $view->getFactory()->expects('flushStateIfDoneRendering')->times(2);

        $this->assertSame('contents', $view->render());
        $this->assertSame('contents', (string) $view);
    }

    public function testViewNestBindsASubView(): void
    {
        $view = $this->getView();
        $view->getFactory()->expects('make')->with('foo', ['data']);
        $result = $view->nest('key', 'foo', ['data']);

        $this->assertInstanceOf(View::class, $result);
    }

    public function testViewAcceptsArrayableImplementations(): void
    {
        $arrayable = new class implements Arrayable
        {
            public function toArray()
            {
                return ['foo' => 'bar', 'baz' => ['qux', 'corge']];
            }
        };

        $view = $this->getView($arrayable);

        $this->assertSame('bar', $view->foo);
        $this->assertEquals(['qux', 'corge'], $view->baz);
    }

    public function testViewGettersSetters(): void
    {
        $view = $this->getView(['foo' => 'bar']);
        $this->assertSame('view', $view->name());
        $this->assertSame('path', $view->getPath());
        $data = $view->getData();
        $this->assertSame('bar', $data['foo']);
        $view->setPath('newPath');
        $this->assertSame('newPath', $view->getPath());
    }

    public function testViewArrayAccess(): void
    {
        $view = $this->getView(['foo' => 'bar']);
        $this->assertInstanceOf(ArrayAccess::class, $view);
        $this->assertTrue($view->offsetExists('foo'));
        $this->assertSame('bar', $view->offsetGet('foo'));
        $view->offsetSet('foo', 'baz');
        $this->assertSame('baz', $view->offsetGet('foo'));
        $view->offsetUnset('foo');
        $this->assertFalse($view->offsetExists('foo'));
    }

    public function testViewConstructedWithObjectData(): void
    {
        $view = $this->getView(new DataObjectStub);
        $this->assertInstanceOf(ArrayAccess::class, $view);
        $this->assertTrue($view->offsetExists('foo'));
        $this->assertSame('bar', $view->offsetGet('foo'));
        $view->offsetSet('foo', 'baz');
        $this->assertSame('baz', $view->offsetGet('foo'));
        $view->offsetUnset('foo');
        $this->assertFalse($view->offsetExists('foo'));
    }

    public function testViewMagicMethods(): void
    {
        $view = $this->getView(['foo' => 'bar']);
        $this->assertTrue(isset($view->foo));
        $this->assertSame('bar', $view->foo);
        $view->foo = 'baz';
        $this->assertSame('baz', $view->foo);
        $this->assertEquals($view['foo'], $view->foo);
        unset($view->foo);
        $this->assertFalse(isset($view->foo));
        $this->assertFalse($view->offsetExists('foo'));
    }

    public function testViewBadMethod(): void
    {
        $this->expectExceptionObject(new BadMethodCallException('Method Illuminate\View\View::badMethodCall does not exist.'));

        $view = $this->getView();
        $view->badMethodCall();
    }

    public function testViewGatherDataWithRenderable(): void
    {
        $view = $this->getView();
        $view->getFactory()->expects('incrementRender')->ordered();
        $view->getFactory()->expects('callComposer')->ordered()->with($view);
        $view->getFactory()->expects('getShared')->returns(['shared' => 'foo']);
        $view->getEngine()->expects('get')->returns('contents');
        $view->getFactory()->expects('decrementRender')->ordered();
        $view->getFactory()->expects('flushStateIfDoneRendering');

        $view->renderable = Double::for(Renderable::class);
        $view->renderable->expects('render')->returns('text');
        $this->assertSame('contents', $view->render());
    }

    public function testViewRenderSections(): void
    {
        $view = $this->getView();
        $view->getFactory()->expects('incrementRender')->ordered();
        $view->getFactory()->expects('callComposer')->ordered()->with($view);
        $view->getFactory()->expects('getShared')->returns(['shared' => 'foo']);
        $view->getEngine()->expects('get')->returns('contents');
        $view->getFactory()->expects('decrementRender')->ordered();
        $view->getFactory()->expects('flushStateIfDoneRendering');

        $view->getFactory()->expects('getSections')->returns(['foo', 'bar']);
        $sections = $view->renderSections();
        $this->assertSame('foo', $sections[0]);
        $this->assertSame('bar', $sections[1]);
    }

    public function testWithErrors(): void
    {
        $view = $this->getView();
        $errors = ['foo' => 'bar', 'qu' => 'ux'];
        $this->assertSame($view, $view->withErrors($errors));
        $this->assertInstanceOf(ViewErrorBag::class, $view->errors);
        $foo = $view->errors->get('foo');
        $this->assertSame('bar', $foo[0]);
        $qu = $view->errors->get('qu');
        $this->assertSame('ux', $qu[0]);
        $data = ['foo' => 'baz'];
        $this->assertSame($view, $view->withErrors(new MessageBag($data)));
        $foo = $view->errors->get('foo');
        $this->assertSame('baz', $foo[0]);
        $foo = $view->errors->getBag('default')->get('foo');
        $this->assertSame('baz', $foo[0]);
        $this->assertSame($view, $view->withErrors(new MessageBag($data), 'login'));
        $foo = $view->errors->getBag('login')->get('foo');
        $this->assertSame('baz', $foo[0]);
    }

    protected function getView($data = [])
    {
        return new View(
            Double::for(Factory::class),
            Double::for(Engine::class),
            'view',
            'path',
            $data
        );
    }
}

class DataObjectStub
{
    public $foo = 'bar';
}
