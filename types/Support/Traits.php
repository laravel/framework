<?php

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
};

enum TestIntEnum: int
{
}
