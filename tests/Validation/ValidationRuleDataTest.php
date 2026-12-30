<?php

namespace Illuminate\Tests\Validation;

use Illuminate\Container\Container;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Validator as ValidatorFacade;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Rules\Email;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationServiceProvider;
use Illuminate\Validation\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ValidationRuleDataTest extends TestCase
{
    protected function setUp(): void
    {
        $container = Container::getInstance();

        $container->bind('translator', fn () => new Translator(new ArrayLoader, 'en'));

        Facade::setFacadeApplication($container);

        (new ValidationServiceProvider($container))->register();
    }

    #[DataProvider('rules')]
    public function testNestedValidatorOnlyReceivesTheValidatedAttribute($rule, $value)
    {
        $data = ['users' => [
            ['name' => 'Taylor', 'field' => $value],
            ['name' => 'Abigail', 'field' => $value],
        ]];

        $this->assertSame([
            ['users' => [0 => ['field' => $value]]],
            ['users' => [1 => ['field' => $value]]],
        ], $this->nestedValidatorData($data, ['users.*.field' => $rule]));
    }

    #[DataProvider('rules')]
    public function testNestedValidatorReceivesAllOfTheDataWhenUsingCustomRules($rule, $value)
    {
        $data = ['field' => $value, 'other' => $value];

        $this->assertSame([$data], $this->nestedValidatorData($data, [
            'field' => (clone $rule)->rules('same:other'),
        ]));
    }

    #[DataProvider('rules')]
    public function testCustomRulesMayDependOnOtherFields($rule, $value)
    {
        $rules = ['field' => (clone $rule)->rules('same:other')];

        $this->assertTrue(ValidatorFacade::make(['field' => $value, 'other' => $value], $rules)->passes());
        $this->assertFalse(ValidatorFacade::make(['field' => $value, 'other' => 'different'], $rules)->passes());
    }

    public static function rules()
    {
        return [
            'email' => [new Email, 'taylor@laravel.com'],
            'file' => [File::types('pdf'), UploadedFile::fake()->create('invoice.pdf')],
            'password' => [Password::min(8), 'secret-password'],
        ];
    }

    protected function nestedValidatorData($data, $rules)
    {
        $received = [];

        $validator = ValidatorFacade::make($data, $rules);

        ValidatorFacade::resolver(function ($translator, $data, $rules, $messages, $attributes) use (&$received) {
            $received[] = $data;

            return new Validator($translator, $data, $rules, $messages, $attributes);
        });

        $this->assertTrue($validator->passes());

        return $received;
    }

    protected function tearDown(): void
    {
        Container::setInstance(null);

        Facade::clearResolvedInstances();

        Facade::setFacadeApplication(null);
    }
}
