<?php

namespace Illuminate\Tests\Validation;

use Illuminate\Tests\Validation\Fixtures\ArrayKeys;
use Illuminate\Tests\Validation\Fixtures\ArrayKeysBacked;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

include_once 'Fixtures/Enums.php';

final class ValidationRuleDoesntContainTest extends TestCase
{
    public function testItCorrectlyFormatsAStringVersionOfTheRule(): void
    {
        $rule = Rule::doesntContain('Taylor');
        $this->assertSame('doesnt_contain:"Taylor"', (string) $rule);

        $rule = Rule::doesntContain('Taylor', 'Abigail');
        $this->assertSame('doesnt_contain:"Taylor","Abigail"', (string) $rule);

        $rule = Rule::doesntContain(['Taylor', 'Abigail']);
        $this->assertSame('doesnt_contain:"Taylor","Abigail"', (string) $rule);

        $rule = Rule::doesntContain(collect(['Taylor', 'Abigail']));
        $this->assertSame('doesnt_contain:"Taylor","Abigail"', (string) $rule);

        $rule = Rule::doesntContain([ArrayKeys::key_1, ArrayKeys::key_2]);
        $this->assertSame('doesnt_contain:"key_1","key_2"', (string) $rule);

        $rule = Rule::doesntContain([ArrayKeysBacked::key_1, ArrayKeysBacked::key_2]);
        $this->assertSame('doesnt_contain:"key_1","key_2"', (string) $rule);

        $rule = Rule::doesntContain(['Taylor', 'Taylor']);
        $this->assertSame('doesnt_contain:"Taylor","Taylor"', (string) $rule);

        $rule = Rule::doesntContain([1, 2, 3]);
        $this->assertSame('doesnt_contain:"1","2","3"', (string) $rule);

        $rule = Rule::doesntContain(['"foo"', '"bar"', '"baz"']);
        $this->assertSame('doesnt_contain:"""foo""","""bar""","""baz"""', (string) $rule);
    }

    public function testDoesntContainValidation(): void
    {
        $trans = new Translator(new ArrayLoader, 'en');

        // Test fails when value is string
        $v = new Validator($trans, ['roles' => 'admin'], ['roles' => Rule::doesntContain('admin')]);
        $this->assertTrue($v->fails());

        // Test fails when array contains the value
        $v = new Validator($trans, ['roles' => ['admin', 'user']], ['roles' => Rule::doesntContain('admin')]);
        $this->assertTrue($v->fails());

        // Test fails when array contains all the values (using array argument)
        $v = new Validator($trans, ['roles' => ['admin', 'user']], ['roles' => Rule::doesntContain(['admin', 'editor'])]);
        $this->assertTrue($v->fails());

        // Test fails when array contains some of the values (using multiple arguments)
        $v = new Validator($trans, ['roles' => ['admin', 'user']], ['roles' => Rule::doesntContain('subscriber', 'admin')]);
        $this->assertTrue($v->fails());

        // Test passes when array does not contain any value
        $v = new Validator($trans, ['roles' => ['subscriber', 'guest']], ['roles' => Rule::doesntContain(['admin', 'editor'])]);
        $this->assertTrue($v->passes());

        // Test fails when array includes a value (using string-like format)
        $v = new Validator($trans, ['roles' => ['admin', 'user']], ['roles' => 'doesnt_contain:admin']);
        $this->assertTrue($v->fails());

        // Test passes when array doesn't include a value (using string-like format)
        $v = new Validator($trans, ['roles' => ['admin', 'user']], ['roles' => 'doesnt_contain:editor']);
        $this->assertTrue($v->passes());

        // Test fails when array doesn't contain the value
        $v = new Validator($trans, ['roles' => ['admin', 'user']], ['roles' => Rule::doesntContain('admin')]);
        $this->assertTrue($v->fails());

        // Test with empty array
        $v = new Validator($trans, ['roles' => []], ['roles' => Rule::doesntContain('admin')]);
        $this->assertTrue($v->passes());

        // Test with nullable field
        $v = new Validator($trans, ['roles' => null], ['roles' => ['nullable', Rule::doesntContain('admin')]]);
        $this->assertTrue($v->passes());
    }

    #[TestWith([['0e123'], true])]
    #[TestWith([['0'], false])]
    public function testDoesntContainRuleDoesNotUseLooseComparisons(array $value, bool $expectation): void
    {
        $trans = new Translator(new ArrayLoader, 'en');

        $v = new Validator($trans, ['x' => $value], ['x' => ['doesnt_contain:0']]);

        $this->assertSame($expectation, $v->passes());
    }

    #[TestWith([[1], 'doesnt_contain:1'])]
    #[TestWith([[1.0], 'doesnt_contain:1'])]
    #[TestWith([[true], 'doesnt_contain:1'])]
    #[TestWith([['2', 1], 'doesnt_contain:1'])]
    #[TestWith([[1.5], 'doesnt_contain:1.5'])]
    #[TestWith([[0], 'doesnt_contain:0'])]
    #[TestWith([[1], 'doesnt_contain:3,1'])]
    public function testDoesntContainRuleFailsForTypedValues(array $value, string $rule): void
    {
        $trans = new Translator(new ArrayLoader, 'en');

        $v = new Validator($trans, ['x' => $value], ['x' => ['array', $rule]]);

        $this->assertTrue($v->fails());
    }

    public function testDoesntContainRuleFailsForTypedValuesUsingRuleObject(): void
    {
        $trans = new Translator(new ArrayLoader, 'en');

        $v = new Validator($trans, ['x' => [1]], ['x' => ['array', Rule::doesntContain([1])]]);
        $this->assertTrue($v->fails());

        $v = new Validator($trans, ['x' => [2, 3]], ['x' => ['array', Rule::doesntContain([1])]]);
        $this->assertTrue($v->passes());
    }

    #[TestWith([[2], 'doesnt_contain:1'])]
    #[TestWith([[11], 'doesnt_contain:1'])]
    #[TestWith([[false], 'doesnt_contain:0'])]
    #[TestWith([[null], 'doesnt_contain:0'])]
    #[TestWith([[['1']], 'doesnt_contain:1'])]
    public function testDoesntContainRulePassesForTypedValuesThatAreNotListed(array $value, string $rule): void
    {
        $trans = new Translator(new ArrayLoader, 'en');

        $v = new Validator($trans, ['x' => $value], ['x' => ['array', $rule]]);

        $this->assertTrue($v->passes());
    }

    public function testDoesntContainRuleHandlesObjects(): void
    {
        $trans = new Translator(new ArrayLoader, 'en');

        $v = new Validator($trans, ['x' => [new \stdClass]], ['x' => ['array', 'doesnt_contain:1']]);
        $this->assertTrue($v->passes());

        $stringable = new class
        {
            public function __toString(): string
            {
                return 'admin';
            }
        };

        $v = new Validator($trans, ['x' => [$stringable]], ['x' => ['array', 'doesnt_contain:admin']]);
        $this->assertTrue($v->fails());
    }
}
