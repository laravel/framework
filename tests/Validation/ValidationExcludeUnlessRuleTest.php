<?php

namespace Illuminate\Tests\Validation;

use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\ExcludeUnless;
use Illuminate\Validation\Validator;
use PHPUnit\Framework\TestCase;

final class ValidationExcludeUnlessRuleTest extends TestCase
{
    protected Translator $translator;

    protected function setUp(): void
    {
        $this->translator = new Translator(new ArrayLoader, 'en');
    }

    public function testInstanceOf(): void
    {
        $this->assertInstanceOf(ExcludeUnless::class, Rule::excludeUnless(true));
    }

    public function testBooleanConditionTrue(): void
    {
        $rule = Rule::excludeUnless(true);
        $this->assertSame('', (string) $rule);
    }

    public function testBooleanConditionFalse(): void
    {
        $rule = Rule::excludeUnless(false);
        $this->assertSame('exclude', (string) $rule);
    }

    public function testClosureConditionTrue(): void
    {
        $rule = Rule::excludeUnless(fn (): bool => true);
        $this->assertSame('', (string) $rule);
    }

    public function testClosureConditionFalse(): void
    {
        $rule = Rule::excludeUnless(fn (): bool => false);
        $this->assertSame('exclude', (string) $rule);
    }

    public function testFieldIsExcludedWhenConditionFalse(): void
    {
        $validator = new Validator(
            $this->translator,
            ['name' => 'Taylor', 'extra' => 'value'],
            [
                'name' => 'required|string',
                'extra' => [Rule::excludeUnless(false), 'string'],
            ],
        );

        $this->assertTrue($validator->passes());
        $this->assertArrayNotHasKey('extra', $validator->validated());
    }

    public function testFieldIsKeptWhenConditionTrue(): void
    {
        $validator = new Validator(
            $this->translator,
            ['name' => 'Taylor', 'extra' => 'value'],
            [
                'name' => 'required|string',
                'extra' => [Rule::excludeUnless(true), 'string'],
            ],
        );

        $this->assertTrue($validator->passes());
        $this->assertArrayHasKey('extra', $validator->validated());
    }

    public function testInvalidConditionThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Rule::excludeUnless('invalid');
    }
}
