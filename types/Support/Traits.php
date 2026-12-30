<?php

use Illuminate\Support\Enumerable;
use Illuminate\Support\Stringable;
use Illuminate\Support\Traits\Localizable;
use Illuminate\Support\UriQueryString;

use function PHPStan\Testing\assertType;

$localizable = new class
{
    use Localizable;

    public function useWithLocale(): void
    {
        assertType("'foo'", $this->withLocale('en', fn (): string => 'foo'));
    }
};

$conditionable = function (Stringable $string, bool $condition, ?int $nullable): void {
    assertType('Illuminate\Support\Stringable', $string->when($condition, function ($string): void {
        assertType('Illuminate\Support\Stringable', $string);
    }));
    assertType('Illuminate\Support\Stringable', $string->when($condition, fn ($string): null => null));
    assertType('Illuminate\Support\Stringable', $string->when($condition, fn ($string) => $string->append('foo')));
    assertType('1|Illuminate\Support\Stringable', $string->when($condition, fn ($string): int => 1));
    assertType('Illuminate\Support\Stringable|int', $string->when($condition, fn ($string): ?int => $nullable));
    assertType('1|Illuminate\Support\Stringable', $string->when($condition, function ($string): void {
    }, fn ($string): int => 1));

    assertType('Illuminate\Support\Stringable', $string->unless($condition, function ($string): void {
        assertType('Illuminate\Support\Stringable', $string);
    }));
    assertType('Illuminate\Support\Stringable', $string->unless($condition, fn ($string): null => null));
    assertType('Illuminate\Support\Stringable', $string->unless($condition, fn ($string) => $string->append('foo')));
    assertType('1|Illuminate\Support\Stringable', $string->unless($condition, fn ($string): int => 1));
    assertType('Illuminate\Support\Stringable|int', $string->unless($condition, fn ($string): ?int => $nullable));
    assertType('1|Illuminate\Support\Stringable', $string->unless($condition, function ($string): void {
    }, fn ($string): int => 1));
};

$conditionableEnumerable = function (Enumerable $enumerable, bool $condition): void {
    /** @var Enumerable<int, User> $enumerable */
    assertType('Illuminate\Support\Enumerable<int, User>', $enumerable->when($condition, function ($enumerable): void {
    }));
    assertType('1|Illuminate\Support\Enumerable<int, User>', $enumerable->when($condition, fn ($enumerable): int => 1));
    assertType('Illuminate\Support\Enumerable<int, User>', $enumerable->unless($condition, function ($enumerable): void {
    }));
    assertType('1|Illuminate\Support\Enumerable<int, User>', $enumerable->unless($condition, fn ($enumerable): int => 1));
    assertType('Illuminate\Support\Enumerable<int, User>', $enumerable->whenEmpty(function ($enumerable): void {
    }));
    assertType('1|Illuminate\Support\Enumerable<int, User>', $enumerable->whenEmpty(fn ($enumerable): int => 1));
    assertType('Illuminate\Support\Enumerable<int, User>', $enumerable->whenNotEmpty(function ($enumerable): void {
    }));
    assertType('1|Illuminate\Support\Enumerable<int, User>', $enumerable->whenNotEmpty(fn ($enumerable): int => 1));
    assertType('Illuminate\Support\Enumerable<int, User>', $enumerable->unlessEmpty(function ($enumerable): void {
    }));
    assertType('1|Illuminate\Support\Enumerable<int, User>', $enumerable->unlessEmpty(fn ($enumerable): int => 1));
    assertType('Illuminate\Support\Enumerable<int, User>', $enumerable->unlessNotEmpty(function ($enumerable): void {
    }));
    assertType('1|Illuminate\Support\Enumerable<int, User>', $enumerable->unlessNotEmpty(fn ($enumerable): int => 1));
};

$interactsWithData = function (UriQueryString $query): void {
    assertType('1|2|Illuminate\Support\UriQueryString', $query->whenEnum('foo', TestIntEnum::class, function ($enum): int {
        assertType('TestIntEnum', $enum);

        return 1;
    }, function (): int {
        return 2;
    }));

    assertType('3|Illuminate\Support\UriQueryString', $query->whenEnum('foo', TestIntEnum::class, function ($enum): int {
        return 3;
    }));

    assertType('1|2|Illuminate\Support\UriQueryString', $query->whenHas('foo', function ($value): int {
        assertType('mixed', $value);

        return 1;
    }, function (): int {
        return 2;
    }));

    assertType('3|Illuminate\Support\UriQueryString', $query->whenHas('foo', function ($value): int {
        return 3;
    }));

    assertType('1|2|Illuminate\Support\UriQueryString', $query->whenFilled('foo', function ($value): int {
        assertType('mixed', $value);

        return 1;
    }, function (): int {
        return 2;
    }));

    assertType('3|Illuminate\Support\UriQueryString', $query->whenFilled('foo', function ($value): int {
        return 3;
    }));

    assertType('1|2|Illuminate\Support\UriQueryString', $query->whenMissing('foo', function ($value): int {
        assertType('mixed', $value);

        return 1;
    }, function (): int {
        return 2;
    }));

    assertType('3|Illuminate\Support\UriQueryString', $query->whenMissing('foo', function ($value): int {
        return 3;
    }));

    assertType('Illuminate\Support\UriQueryString', $query->whenHas('foo', function (): void {
    }));
    assertType('Illuminate\Support\UriQueryString', $query->whenHas('foo', fn (): null => null));
    assertType('1|Illuminate\Support\UriQueryString', $query->whenHas('foo', function (): void {
    }, fn (): int => 1));
    assertType('Illuminate\Support\UriQueryString|null', $query->whenHas('foo', function (): void {
    }, function (): void {
    }));

    assertType('Illuminate\Support\UriQueryString', $query->whenFilled('foo', function (): void {
    }));
    assertType('Illuminate\Support\UriQueryString', $query->whenFilled('foo', fn (): null => null));
    assertType('1|Illuminate\Support\UriQueryString', $query->whenFilled('foo', function (): void {
    }, fn (): int => 1));
    assertType('Illuminate\Support\UriQueryString|null', $query->whenFilled('foo', function (): void {
    }, function (): void {
    }));

    assertType('Illuminate\Support\UriQueryString', $query->whenEnum('foo', TestIntEnum::class, function (): void {
    }));
    assertType('Illuminate\Support\UriQueryString', $query->whenEnum('foo', TestIntEnum::class, fn (): null => null));
    assertType('1|Illuminate\Support\UriQueryString', $query->whenEnum('foo', TestIntEnum::class, function (): void {
    }, fn (): int => 1));
    assertType('Illuminate\Support\UriQueryString|null', $query->whenEnum('foo', TestIntEnum::class, function (): void {
    }, function (): void {
    }));

    assertType('Illuminate\Support\UriQueryString', $query->whenMissing('foo', function (): void {
    }));
    assertType('Illuminate\Support\UriQueryString', $query->whenMissing('foo', fn (): null => null));
    assertType('1|Illuminate\Support\UriQueryString', $query->whenMissing('foo', function (): void {
    }, fn (): int => 1));
    assertType('Illuminate\Support\UriQueryString|null', $query->whenMissing('foo', function (): void {
    }, function (): void {
    }));
};

enum TestIntEnum: int
{
}
