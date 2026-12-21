<?php

namespace Illuminate\Tests\Validation;

use Illuminate\Tests\Validation\Fixtures\IntegerStatus;
use Illuminate\Tests\Validation\Fixtures\PureEnum;
use Illuminate\Tests\Validation\Fixtures\StringStatus;
use Illuminate\Tests\Validation\Fixtures\Values;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\NotIn;
use Illuminate\Validation\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

include_once 'Fixtures/Enums.php';

final class ValidationNotInRuleTest extends TestCase
{
    public function testItCorrectlyFormatsAStringVersionOfTheRule(): void
    {
        $rule = new NotIn(['Laravel', 'Framework', 'PHP']);

        $this->assertSame('not_in:"Laravel","Framework","PHP"', (string) $rule);

        $rule = new NotIn(collect(['Taylor', 'Michael', 'Tim']));

        $this->assertSame('not_in:"Taylor","Michael","Tim"', (string) $rule);

        $rule = Rule::notIn(collect([1, 2, 3, 4]));

        $this->assertSame('not_in:"1","2","3","4"', (string) $rule);

        $rule = Rule::notIn(collect([1, 2, 3, 4]));

        $this->assertSame('not_in:"1","2","3","4"', (string) $rule);

        $rule = Rule::notIn([1, 2, 3, 4]);

        $this->assertSame('not_in:"1","2","3","4"', (string) $rule);

        $rule = Rule::notIn(collect([1, 2, 3, 4]));

        $this->assertSame('not_in:"1","2","3","4"', (string) $rule);

        $rule = Rule::notIn(new Values);

        $this->assertSame('not_in:"1","2","3","4"', (string) $rule);

        $rule = new NotIn(new Values);

        $this->assertSame('not_in:"1","2","3","4"', (string) $rule);

        $rule = Rule::notIn('1', '2', '3', '4');

        $this->assertSame('not_in:"1","2","3","4"', (string) $rule);

        $rule = new NotIn('1', '2', '3', '4');

        $this->assertSame('not_in:"1","2","3","4"', (string) $rule);

        $rule = Rule::notIn([StringStatus::done]);

        $this->assertSame('not_in:"done"', (string) $rule);

        $rule = Rule::notIn([IntegerStatus::done]);

        $this->assertSame('not_in:"2"', (string) $rule);

        $rule = Rule::notIn([PureEnum::one]);

        $this->assertSame('not_in:"one"', (string) $rule);
    }

    public function testNotInRuleValidation(): void
    {
        $trans = new Translator(new ArrayLoader, 'en');

        $v = new Validator($trans, ['x' => 'foo'], ['x' => Rule::notIn('bar', 'baz')]);
        $this->assertTrue($v->passes());

        $v = new Validator($trans, ['x' => 'foo'], ['x' => (string) Rule::notIn('bar', 'baz')]);
        $this->assertTrue($v->passes());

        $v = new Validator($trans, ['x' => 'foo'], ['x' => [Rule::notIn('foo', 'bar')]]);
        $this->assertFalse($v->passes());

        $v = new Validator($trans, ['x' => 'foo'], ['x' => ['required', Rule::notIn('bar', 'baz')]]);
        $this->assertTrue($v->passes());
    }

    #[DataProvider('numericallyEqualValuesProvider')]
    public function testNotInRuleRejectsNumericallyEqualValues(string|array $rule, string|int|float|bool $value): void
    {
        $trans = new Translator(new ArrayLoader, 'en');

        $v = new Validator($trans, ['x' => $value], ['x' => $rule]);

        $this->assertFalse($v->passes());
    }

    public static function numericallyEqualValuesProvider(): array
    {
        return [
            ['not_in:1', '1'],
            ['not_in:1', 1],
            ['not_in:1', 1.0],
            ['not_in:1', true],
            ['not_in:1', '+1'],
            ['not_in:1', '01'],
            ['not_in:1', '1.0'],
            ['not_in:1', '1e0'],
            ['not_in:1', ' 1'],
            ['not_in:1', "1\n"],
            ['integer|not_in:1', '+1'],
            ['numeric|not_in:1', '01'],
            ['numeric|not_in:1', '1.0'],
            ['integer|not_in:0', '-0'],
            ['numeric|not_in:1.5', '1.50'],
            [[Rule::notIn([1, 2])], '+2'],
        ];
    }

    #[DataProvider('differentValuesProvider')]
    public function testNotInRuleAcceptsValuesThatAreNotListed(string $rule, string $value): void
    {
        $trans = new Translator(new ArrayLoader, 'en');

        $v = new Validator($trans, ['x' => $value], ['x' => $rule]);

        $this->assertTrue($v->passes());
    }

    public static function differentValuesProvider(): array
    {
        return [
            ['not_in:1', '2'],
            ['not_in:1', '11'],
            ['not_in:1', '1a'],
            ['not_in:1', '0x1'],
            ['not_in:1', '1.01'],
            ['not_in:1', ''],
            ['not_in:abc', 'ABC'],
            ['not_in:0', 'abc'],
            ['not_in:0', ''],
            ['not_in:0e1', '0e2-'],
            ['integer|not_in:9007199254740992', '9007199254740993'],
        ];
    }

    public function testNotInRuleRejectsArraysContainingAListedValue(): void
    {
        $trans = new Translator(new ArrayLoader, 'en');

        $v = new Validator($trans, ['x' => ['user', 'admin']], ['x' => 'array|not_in:admin']);
        $this->assertFalse($v->passes());

        $v = new Validator($trans, ['x' => ['admin']], ['x' => 'array|not_in:admin']);
        $this->assertFalse($v->passes());

        $v = new Validator($trans, ['x' => ['admin']], ['x' => 'not_in:admin']);
        $this->assertFalse($v->passes());

        $v = new Validator($trans, ['x' => ['2', '+1']], ['x' => 'array|not_in:1']);
        $this->assertFalse($v->passes());

        $v = new Validator($trans, ['x' => ['user', 'guest']], ['x' => 'array|not_in:admin']);
        $this->assertTrue($v->passes());

        $v = new Validator($trans, ['x' => []], ['x' => 'array|not_in:admin']);
        $this->assertTrue($v->passes());

        $v = new Validator($trans, ['x' => [['admin']]], ['x' => 'array|not_in:admin']);
        $this->assertTrue($v->passes());
    }

    public function testInRuleRemainsStrict(): void
    {
        $trans = new Translator(new ArrayLoader, 'en');

        $v = new Validator($trans, ['x' => '+1'], ['x' => 'in:1']);
        $this->assertFalse($v->passes());

        $v = new Validator($trans, ['x' => '1'], ['x' => 'in:1']);
        $this->assertTrue($v->passes());
    }
}
