<?php

namespace Illuminate\Tests\View\Concerns;

use Illuminate\View\Concerns\ManagesStacks;
use PHPUnit\Framework\TestCase;

final class ManagesStacksTest extends TestCase
{
    public function testStackIsEmpty(): void
    {
        $this->assertTrue((new FakeViewFactory)->isStackEmpty('my-stack'));
    }

    public function testStackIsNotEmptyWithPushedContent(): void
    {
        $object = new FakeViewFactory;
        $object->startPush('my-stack', 'some pushed content');

        $this->assertFalse($object->isStackEmpty('my-stack'));
    }

    public function testStackIsNotEmptyWithPrependedContent(): void
    {
        $object = new FakeViewFactory;
        $object->startPrepend('my-stack', 'some prepended content');

        $this->assertFalse($object->isStackEmpty('my-stack'));
    }
}

class FakeViewFactory
{
    use ManagesStacks;

    protected int $renderCount = 0;
}
