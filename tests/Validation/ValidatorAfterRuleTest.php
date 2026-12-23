<?php

namespace Illuminate\Tests\Validation;

use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Validator;
use PHPUnit\Framework\TestCase;

final class ValidatorAfterRuleTest extends TestCase
{
    public function testAfterAcceptsArrayOfRules(): void
    {
        $validator = new Validator(new Translator(new ArrayLoader, 'en'), [], []);

        $validator->after([
            fn ($validator) => $validator->errors()->add('closure', 'true'),
            new InvokableAfterRule,
            new AfterMethodRule,
        ])->messages()->messages();

        $this->assertSame([
            'closure' => ['true'],
            'invokableAfterRule' => ['true'],
            'afterMethodRule' => ['true'],
        ], $validator->messages()->messages());
    }
}

class InvokableAfterRule
{
    public function __invoke($validator): void
    {
        $validator->errors()->add('invokableAfterRule', 'true');
    }
}

class AfterMethodRule
{
    public function __invoke(): void
    {
        //
    }

    public function after($validator): void
    {
        $validator->errors()->add('afterMethodRule', 'true');
    }
}
