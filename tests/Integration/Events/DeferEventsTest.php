<?php

namespace Illuminate\Tests\Integration\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Orchestra\Testbench\TestCase;

final class DeferEventsTest extends TestCase
{
    public function testDeferEvents(): void
    {
        unset($_SERVER['__event.test']);

        Event::listen('foo', function ($foo): void {
            $_SERVER['__event.test'] = $foo;
        });

        $response = Event::defer(function (): string {
            Event::dispatch('foo', ['bar']);

            $this->assertArrayNotHasKey('__event.test', $_SERVER);

            return 'callback_result';
        });

        $this->assertSame('callback_result', $response);
        $this->assertSame('bar', $_SERVER['__event.test']);
    }

    public function testDeferModelEvents(): void
    {
        $_SERVER['__model_event.test'] = [];

        TestModel::saved(function (): void {
            $_SERVER['__model_event.test'][] = 'saved';
        });

        $response = Event::defer(function (): string {
            $model = new TestModel();
            $model->fireModelEvent('saved', false);

            $this->assertSame([], $_SERVER['__model_event.test']);

            return 'model_event_response';
        });

        $this->assertSame('model_event_response', $response);
        $this->assertContains('saved', $_SERVER['__model_event.test']);
    }

    public function testDeferMultipleModelEvents(): void
    {
        $_SERVER['__model_events'] = [];

        TestModel::saved(function (): void {
            $_SERVER['__model_events'][] = 'saved:TestModel';
        });

        AnotherTestModel::created(function (): void {
            $_SERVER['__model_events'][] = 'created:AnotherTestModel';
        });

        $response = Event::defer(function (): string {
            $model1 = new TestModel();
            $model1->fireModelEvent('saved');

            $model2 = new AnotherTestModel();
            $model2->fireModelEvent('created');

            // Events should not have fired yet
            $this->assertSame([], $_SERVER['__model_events']);

            return 'multiple_models_response';
        });

        $this->assertSame('multiple_models_response', $response);
        $this->assertSame(['saved:TestModel', 'created:AnotherTestModel'], $_SERVER['__model_events']);
    }

    public function testDeferSpecificModelEvents(): void
    {
        $_SERVER['__model_events'] = [];

        TestModel::creating(function (): void {
            $_SERVER['__model_events'][] = 'creating';
        });

        TestModel::saved(function (): void {
            $_SERVER['__model_events'][] = 'saved';
        });

        $response = Event::defer(function (): string {
            $model = new TestModel();
            $model->fireModelEvent('creating');
            $model->fireModelEvent('saved');

            $this->assertSame(['creating'], $_SERVER['__model_events']);

            return 'specific_model_defer_result';
        }, ['eloquent.saved: '.TestModel::class]);

        $this->assertSame('specific_model_defer_result', $response);
        $this->assertSame(['creating', 'saved'], $_SERVER['__model_events']);
    }
}

class TestModel extends Model
{
    public function fireModelEvent($event, $halt = true)
    {
        return parent::fireModelEvent($event, $halt);
    }
}

class AnotherTestModel extends Model
{
    public function fireModelEvent($event, $halt = true)
    {
        return parent::fireModelEvent($event, $halt);
    }
}

class DeferTestEvent
{
}

class AnotherDeferTestEvent
{
}
