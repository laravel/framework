<?php

namespace Illuminate\Tests\Support;

use Illuminate\Support\Traits\Tappable;
use PHPUnit\Framework\TestCase;

final class SupportTappableTest extends TestCase
{
    public function testTappableClassWithCallback(): void
    {
        $name = TappableClass::make()->tap(function ($tappable): void {
            $tappable->setName('MyName');
        })->getName();

        $this->assertSame('MyName', $name);
    }

    public function testTappableClassWithInvokableClass(): void
    {
        $name = TappableClass::make()->tap(new class
        {
            public function __invoke($tappable): void
            {
                $tappable->setName('MyName');
            }
        })->getName();

        $this->assertSame('MyName', $name);
    }

    public function testTappableClassWithNoneInvokableClass(): void
    {
        $this->expectException('Error');

        TappableClass::make()->tap(new class
        {
            public function setName($tappable): void
            {
                $tappable->setName('MyName');
            }
        })->getName();
    }

    public function testTappableClassWithoutCallback(): void
    {
        $name = TappableClass::make()->tap()->setName('MyName')->getName();

        $this->assertSame('MyName', $name);
    }
}

class TappableClass
{
    use Tappable;

    private $name;

    public static function make(): static
    {
        return new static;
    }

    public function setName($name): void
    {
        $this->name = $name;
    }

    public function getName()
    {
        return $this->name;
    }
}
