<?php

use Illuminate\Validation\Validator;

use function PHPStan\Testing\assertType;

function test(Validator $validator): void
{
    assertType('Illuminate\Validation\Validator', $validator->whenPasses(function ($validator): void {
        assertType('Illuminate\Validation\Validator', $validator);
    }));
    assertType('1|Illuminate\Validation\Validator', $validator->whenPasses(fn ($validator): int => 1));
    assertType('1|Illuminate\Validation\Validator', $validator->whenPasses(function ($validator): void {
    }, fn ($validator): int => 1));

    assertType('Illuminate\Validation\Validator', $validator->whenFails(function ($validator): void {
        assertType('Illuminate\Validation\Validator', $validator);
    }));
    assertType('1|Illuminate\Validation\Validator', $validator->whenFails(fn ($validator): int => 1));
    assertType('1|Illuminate\Validation\Validator', $validator->whenFails(function ($validator): void {
    }, fn ($validator): int => 1));
}
