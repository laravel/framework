<?php

namespace Illuminate\Tests\Support;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\Support\Jsonable;
use Illuminate\Support\Js;
use Illuminate\Tests\Support\Fixtures\IntBackedEnum;
use Illuminate\Tests\Support\Fixtures\StringBackedEnum;
use JsonSerializable;
use PHPUnit\Framework\TestCase;

final class SupportJsTest extends TestCase
{
    public function testScalars(): void
    {
        $this->assertSame('false', (string) Js::from(false));
        $this->assertSame('true', (string) Js::from(true));
        $this->assertSame('1', (string) Js::from(1));
        $this->assertSame('1.1', (string) Js::from(1.1));
        $this->assertSame('[]', (string) Js::from([]));
        $this->assertSame('[]', (string) Js::from(collect()));
        $this->assertSame('null', (string) Js::from(null));
        $this->assertSame("'Hello world'", (string) Js::from('Hello world'));
        $this->assertSame("'Hèlló world'", (string) Js::from('Hèlló world'));
        $this->assertSame(
            "'\\u003Cdiv class=\\u0022foo\\u0022\\u003E\\u0027quoted html\\u0027\\u003C\\/div\\u003E'",
            (string) Js::from('<div class="foo">\'quoted html\'</div>')
        );
    }

    public function testArrays(): void
    {
        $this->assertSame(
            "JSON.parse('[\\u0022hello\\u0022,\\u0022world\\u0022]')",
            (string) Js::from(['hello', 'world'])
        );

        $this->assertSame(
            "JSON.parse('{\\u0022foo\\u0022:\\u0022hello\\u0022,\\u0022bar\\u0022:\\u0022world\\u0022}')",
            (string) Js::from(['foo' => 'hello', 'bar' => 'world'])
        );
    }

    public function testObjects(): void
    {
        $this->assertSame(
            "JSON.parse('{\\u0022foo\\u0022:\\u0022hello\\u0022,\\u0022bar\\u0022:\\u0022world\\u0022}')",
            (string) Js::from((object) ['foo' => 'hello', 'bar' => 'world'])
        );
    }

    public function testJsonSerializable(): void
    {
        // JsonSerializable should take precedence over Arrayable, so we'll
        // implement both and make sure the correct data is used.
        $data = new class() implements JsonSerializable, Arrayable
        {
            public $foo = 'not hello';

            public $bar = 'not world';

            public function jsonSerialize(): mixed
            {
                return ['foo' => 'hello', 'bar' => 'world'];
            }

            public function toArray(): array
            {
                return ['foo' => 'not hello', 'bar' => 'not world'];
            }
        };

        $this->assertSame(
            "JSON.parse('{\\u0022foo\\u0022:\\u0022hello\\u0022,\\u0022bar\\u0022:\\u0022world\\u0022}')",
            (string) Js::from($data)
        );
    }

    public function testJsonable(): void
    {
        // Jsonable should take precedence over JsonSerializable and Arrayable, so we'll
        // implement all three and make sure the correct data is used.
        $data = new class() implements Jsonable, JsonSerializable, Arrayable
        {
            public $foo = 'not hello';

            public $bar = 'not world';

            public function toJson($options = 0): string|false
            {
                return json_encode(['foo' => 'hello', 'bar' => 'world'], $options);
            }

            public function jsonSerialize(): mixed
            {
                return ['foo' => 'not hello', 'bar' => 'not world'];
            }

            public function toArray(): array
            {
                return ['foo' => 'not hello', 'bar' => 'not world'];
            }
        };

        $this->assertSame(
            "JSON.parse('{\\u0022foo\\u0022:\\u0022hello\\u0022,\\u0022bar\\u0022:\\u0022world\\u0022}')",
            (string) Js::from($data)
        );
    }

    public function testArrayable(): void
    {
        $data = new class() implements Arrayable
        {
            public $foo = 'not hello';

            public $bar = 'not world';

            public function toArray(): array
            {
                return ['foo' => 'hello', 'bar' => 'world'];
            }
        };

        $this->assertSame(
            "JSON.parse('{\\u0022foo\\u0022:\\u0022hello\\u0022,\\u0022bar\\u0022:\\u0022world\\u0022}')",
            (string) Js::from($data)
        );
    }

    public function testHtmlable(): void
    {
        $data = new class implements Htmlable
        {
            public function toHtml(): string
            {
                return '<p>Hello, World!</p>';
            }
        };

        $this->assertSame("'\u003Cp\u003EHello, World!\u003C\/p\u003E'", (string) Js::from($data));

        $data = new class implements Htmlable, Arrayable
        {
            public function toHtml(): string
            {
                return '<p>Hello, World!</p>';
            }

            public function toArray(): array
            {
                return ['foo' => 'hello', 'bar' => 'world'];
            }
        };

        $this->assertSame(
            "JSON.parse('{\\u0022foo\\u0022:\\u0022hello\\u0022,\\u0022bar\\u0022:\\u0022world\\u0022}')",
            (string) Js::from($data)
        );

        $data = new class implements Htmlable, Jsonable
        {
            public function toHtml(): string
            {
                return '<p>Hello, World!</p>';
            }

            public function toJson($options = 0): string|false
            {
                return json_encode(['foo' => 'hello', 'bar' => 'world'], $options);
            }
        };

        $this->assertSame(
            "JSON.parse('{\\u0022foo\\u0022:\\u0022hello\\u0022,\\u0022bar\\u0022:\\u0022world\\u0022}')",
            (string) Js::from($data)
        );

        $data = new class implements Htmlable, JsonSerializable
        {
            public function toHtml(): string
            {
                return '<p>Hello, World!</p>';
            }

            public function jsonSerialize(): mixed
            {
                return ['foo' => 'hello', 'bar' => 'world'];
            }
        };

        $this->assertSame(
            "JSON.parse('{\\u0022foo\\u0022:\\u0022hello\\u0022,\\u0022bar\\u0022:\\u0022world\\u0022}')",
            (string) Js::from($data)
        );
    }

    public function testBackedEnums(): void
    {
        $this->assertSame('2', (string) Js::from(IntBackedEnum::TWO));
        $this->assertSame("'Hello world'", (string) Js::from(StringBackedEnum::HELLO_WORLD));
    }
}
