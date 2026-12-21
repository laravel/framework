<?php

namespace Illuminate\Tests\Validation;

use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Numeric;
use Illuminate\Validation\Validator;
use PHPUnit\Framework\TestCase;

final class ValidationNumericRuleTest extends TestCase
{
    public function testDefaultNumericRule(): void
    {
        $rule = Rule::numeric();
        $this->assertSame('numeric', (string) $rule);

        $rule = new Numeric();
        $this->assertSame('numeric', (string) $rule);
    }

    public function testStrictRule(): void
    {
        $rule = Rule::numeric(strict: true);
        $this->assertSame('numeric:strict', (string) $rule);

        $rule = new Numeric(strict: true);
        $this->assertSame('numeric:strict', (string) $rule);
    }

    public function testBetweenRule(): void
    {
        $rule = Rule::numeric()->between(1, 10);
        $this->assertSame('numeric|between:1,10', (string) $rule);

        $rule = Rule::numeric()->between(1.5, 10.5);
        $this->assertSame('numeric|between:1.5,10.5', (string) $rule);
    }

    public function testDecimalRule(): void
    {
        $rule = Rule::numeric()->decimal(2, 4);
        $this->assertSame('numeric|decimal:2,4', (string) $rule);

        $rule = Rule::numeric()->decimal(2);
        $this->assertSame('numeric|decimal:2', (string) $rule);
    }

    public function testDifferentRule(): void
    {
        $rule = Rule::numeric()->different('some_field');
        $this->assertSame('numeric|different:some_field', (string) $rule);
    }

    public function testDigitsRule(): void
    {
        $rule = Rule::numeric()->digits(10);
        $this->assertSame('numeric|integer|digits:10', (string) $rule);
    }

    public function testDigitsBetweenRule(): void
    {
        $rule = Rule::numeric()->digitsBetween(2, 10);
        $this->assertSame('numeric|integer|digits_between:2,10', (string) $rule);
    }

    public function testGreaterThanRule(): void
    {
        $rule = Rule::numeric()->greaterThan('some_field');
        $this->assertSame('numeric|gt:some_field', (string) $rule);
    }

    public function testGreaterThanOrEqualRule(): void
    {
        $rule = Rule::numeric()->greaterThanOrEqualTo('some_field');
        $this->assertSame('numeric|gte:some_field', (string) $rule);
    }

    public function testIntegerRule(): void
    {
        $rule = Rule::numeric()->integer();
        $this->assertSame('numeric|integer', (string) $rule);

        $rule = Rule::numeric()->integer(strict: true);
        $this->assertSame('numeric|integer:strict', (string) $rule);
    }

    public function testLessThanRule(): void
    {
        $rule = Rule::numeric()->lessThan('some_field');
        $this->assertSame('numeric|lt:some_field', (string) $rule);
    }

    public function testLessThanOrEqualRule(): void
    {
        $rule = Rule::numeric()->lessThanOrEqualTo('some_field');
        $this->assertSame('numeric|lte:some_field', (string) $rule);
    }

    public function testMaxRule(): void
    {
        $rule = Rule::numeric()->max(10);
        $this->assertSame('numeric|max:10', (string) $rule);

        $rule = Rule::numeric()->max(10.5);
        $this->assertSame('numeric|max:10.5', (string) $rule);
    }

    public function testMaxDigitsRule(): void
    {
        $rule = Rule::numeric()->maxDigits(10);
        $this->assertSame('numeric|max_digits:10', (string) $rule);
    }

    public function testMinRule(): void
    {
        $rule = Rule::numeric()->min(10);
        $this->assertSame('numeric|min:10', (string) $rule);

        $rule = Rule::numeric()->min(10.5);
        $this->assertSame('numeric|min:10.5', (string) $rule);
    }

    public function testMinDigitsRule(): void
    {
        $rule = Rule::numeric()->minDigits(10);
        $this->assertSame('numeric|min_digits:10', (string) $rule);
    }

    public function testMultipleOfRule(): void
    {
        $rule = Rule::numeric()->multipleOf(10);
        $this->assertSame('numeric|multiple_of:10', (string) $rule);
    }

    public function testSameRule(): void
    {
        $rule = Rule::numeric()->same('some_field');
        $this->assertSame('numeric|same:some_field', (string) $rule);
    }

    public function testSizeRule(): void
    {
        $rule = Rule::numeric()->exactly(10);
        $this->assertSame('numeric|integer|size:10', (string) $rule);
    }

    public function testChainedRules(): void
    {
        $rule = Rule::numeric()
            ->integer()
            ->multipleOf(10)
            ->lessThanOrEqualTo('some_field')
            ->max(100);
        $this->assertSame('numeric|integer|multiple_of:10|lte:some_field|max:100', (string) $rule);

        $rule = Rule::numeric()
            ->decimal(2)
            ->when(true, function ($rule): void {
                $rule->same('some_field');
            })
            ->unless(true, function ($rule): void {
                $rule->different('some_field_2');
            });
        $this->assertSame('numeric|decimal:2|same:some_field', (string) $rule);
    }

    public function testNumericValidation(): void
    {
        $trans = new Translator(new ArrayLoader, 'en');

        $rule = Rule::numeric();

        $validator = new Validator(
            $trans,
            ['numeric' => 'NaN'],
            ['numeric' => $rule]
        );

        $this->assertSame(
            $trans->get('validation.numeric'),
            $validator->errors()->first('numeric')
        );

        $validator = new Validator(
            $trans,
            ['numeric' => '100'],
            ['numeric' => $rule]
        );

        $this->assertEmpty($validator->errors()->first('numeric'));

        $rule = Rule::numeric()->between(10, 100);

        $validator = new Validator(
            $trans,
            ['numeric' => '50'],
            ['numeric' => (string) $rule]
        );

        $this->assertEmpty($validator->errors()->first('numeric'));

        $rule = Rule::numeric()->different('some_field');

        $validator = new Validator(
            $trans,
            ['numeric' => '50', 'some_field' => '100'],
            ['numeric' => (string) $rule]
        );

        $this->assertEmpty($validator->errors()->first('numeric'));

        $rule = Rule::numeric()->digits(2);

        $validator = new Validator(
            $trans,
            ['numeric' => '10'],
            ['numeric' => (string) $rule]
        );

        $this->assertEmpty($validator->errors()->first('numeric'));

        $rule = Rule::numeric()->digitsBetween(2, 4);

        $validator = new Validator(
            $trans,
            ['numeric' => '100'],
            ['numeric' => (string) $rule]
        );

        $this->assertEmpty($validator->errors()->first('numeric'));

        $rule = Rule::numeric()->greaterThan('some_field');

        $validator = new Validator(
            $trans,
            ['numeric' => '100', 'some_field' => '10'],
            ['numeric' => (string) $rule]
        );

        $this->assertEmpty($validator->errors()->first('numeric'));

        $rule = Rule::numeric()->greaterThanOrEqualTo('some_field');

        $validator = new Validator(
            $trans,
            ['numeric' => '100', 'some_field' => '100'],
            ['numeric' => (string) $rule]
        );

        $this->assertEmpty($validator->errors()->first('numeric'));

        $rule = Rule::numeric()->integer();

        $validator = new Validator(
            $trans,
            ['numeric' => '10'],
            ['numeric' => (string) $rule]
        );

        $this->assertEmpty($validator->errors()->first('numeric'));

        $rule = Rule::numeric()->lessThan('some_field');

        $validator = new Validator(
            $trans,
            ['numeric' => '100', 'some_field' => '150'],
            ['numeric' => (string) $rule]
        );

        $this->assertEmpty($validator->errors()->first('numeric'));

        $rule = Rule::numeric()->lessThanOrEqualTo('some_field');

        $validator = new Validator(
            $trans,
            ['numeric' => '100', 'some_field' => '100'],
            ['numeric' => (string) $rule]
        );

        $this->assertEmpty($validator->errors()->first('numeric'));

        $rule = Rule::numeric()->max(200);

        $validator = new Validator(
            $trans,
            ['numeric' => '200'],
            ['numeric' => (string) $rule]
        );

        $this->assertEmpty($validator->errors()->first('numeric'));

        $rule = Rule::numeric()->maxDigits(3);

        $validator = new Validator(
            $trans,
            ['numeric' => '100'],
            ['numeric' => (string) $rule]
        );

        $this->assertEmpty($validator->errors()->first('numeric'));

        $rule = Rule::numeric()->min(2);

        $validator = new Validator(
            $trans,
            ['numeric' => '10'],
            ['numeric' => (string) $rule]
        );

        $this->assertEmpty($validator->errors()->first('numeric'));

        $rule = Rule::numeric()->minDigits(2);

        $validator = new Validator(
            $trans,
            ['numeric' => '10'],
            ['numeric' => (string) $rule]
        );

        $this->assertEmpty($validator->errors()->first('numeric'));

        $rule = Rule::numeric()->multipleOf(10);

        $validator = new Validator(
            $trans,
            ['numeric' => '100'],
            ['numeric' => (string) $rule]
        );

        $this->assertEmpty($validator->errors()->first('numeric'));

        $rule = Rule::numeric()->same('some_field');

        $validator = new Validator(
            $trans,
            ['numeric' => '100', 'some_field' => '100'],
            ['numeric' => (string) $rule]
        );

        $this->assertEmpty($validator->errors()->first('numeric'));

        $rule = Rule::numeric()->exactly(10);

        $validator = new Validator(
            $trans,
            ['numeric' => '10'],
            ['numeric' => (string) $rule]
        );

        $this->assertEmpty($validator->errors()->first('numeric'));

        $rule = Rule::numeric()->exactly(10);

        $validator = new Validator(
            $trans,
            ['numeric' => 10],
            ['numeric' => [$rule]]
        );

        $this->assertEmpty($validator->errors()->first('numeric'));
    }

    public function testUniquenessValidation(): void
    {
        $rule = Rule::numeric()->integer()->digits(2)->exactly(2);
        $this->assertSame('numeric|integer|digits:2|size:2', (string) $rule);
    }
}
