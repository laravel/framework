<?php

namespace Illuminate\Tests\Integration\Validation\Rules;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Orchestra\Testbench\TestCase;

class PasswordValidationTest extends TestCase
{
    /**
     * @dataProvider attributeKeys
     */
    public function test_it_can_validate_attribute_as_array(string $attribute)
    {
        $validator = Validator::make([
            'passwords' => [
                $attribute => 'secret',
            ],
        ], [
            'passwords.*' => ['required', Password::default()->min(6)],
        ]);

        $this->assertTrue($validator->passes());
    }

    /**
     * @dataProvider attributeKeys
     */
    public function test_it_can_validate_attribute_as_array_when_validation_should_fails(string $attribute)
    {
        $validator = Validator::make([
            'passwords' => [
                $attribute => 'secret',
            ],
        ], [
            'passwords.*' => ['required', Password::default()->min(8)],
        ]);

        $this->assertFalse($validator->passes());

        $this->assertSame([
            0 => sprintf('The passwords.%s must be at least 8 characters.', str_replace('_', ' ', $attribute)),
        ], $validator->messages()->all());
    }

    public static function attributeKeys()
    {
        return [
            ['0'],
            ['.'],
            ['*'],
            ['__asterisk__'],
        ];
    }
}
