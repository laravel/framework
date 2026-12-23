<?php

namespace Illuminate\Tests\Validation;

use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;
use PHPUnit\Framework\TestCase;

final class ValidationExceptionTest extends TestCase
{
    public function testExceptionSummarizesZeroErrors(): void
    {
        $exception = $this->getException([], []);

        $this->assertSame('The given data was invalid.', $exception->getMessage());
    }

    public function testExceptionSummarizesOneError(): void
    {
        $exception = $this->getException([], ['foo' => 'required']);

        $this->assertSame('validation.required', $exception->getMessage());
    }

    public function testExceptionSummarizesTwoErrors(): void
    {
        $exception = $this->getException([], ['foo' => 'required', 'bar' => 'required']);

        $this->assertSame('validation.required (and 1 more error)', $exception->getMessage());
    }

    public function testExceptionSummarizesThreeOrMoreErrors(): void
    {
        $exception = $this->getException([], [
            'foo' => 'required',
            'bar' => 'required',
            'baz' => 'required',
        ]);

        $this->assertSame('validation.required (and 2 more errors)', $exception->getMessage());
    }

    public function testExceptionTranslatedSummarizesTwoErrors(): void
    {
        $translator = $this->getTranslator('uk', [
            '*' => [
                '*' => [
                    'uk' => [
                        '(and :count more error)' => '(та ще :count помилка)',
                        '(and :count more errors)' => '(та ще :count помилка)|(та ще :count помилки)|(та ще :count помилок)',
                    ],
                ],
            ],
        ]);

        $exception = $this->getException([], [
            'foo' => 'required',
            'bar' => 'required',
        ], $translator);

        $this->assertSame('validation.required (та ще 1 помилка)', $exception->getMessage());
    }

    public function testExceptionTranslatedSummarizesThreeOrMoreErrors(): void
    {
        $translator = $this->getTranslator('uk', [
            '*' => [
                '*' => [
                    'uk' => [
                        '(and :count more error)' => '(та ще :count помилка)',
                        '(and :count more errors)' => '(та ще :count помилка)|(та ще :count помилки)|(та ще :count помилок)',
                    ],
                ],
            ],
        ]);

        $exception = $this->getException([], [
            'foo' => 'required',
            'bar' => 'required',
            'baz' => 'required',
        ], $translator);

        $this->assertSame('validation.required (та ще 2 помилки)', $exception->getMessage());
    }

    public function testExceptionTranslatedSummarizesFiveOrMoreErrors(): void
    {
        $translator = $this->getTranslator('uk', [
            '*' => [
                '*' => [
                    'uk' => [
                        '(and :count more error)' => '(та ще :count помилка)',
                        '(and :count more errors)' => '(та ще :count помилка)|(та ще :count помилки)|(та ще :count помилок)',
                    ],
                ],
            ],
        ]);

        $exception = $this->getException([], [
            'foo' => 'required',
            'bar' => 'required',
            'baz' => 'required',
            'baq' => 'required',
            'baw' => 'required',
            'bae' => 'required',
        ], $translator);

        $this->assertSame('validation.required (та ще 5 помилок)', $exception->getMessage());
    }

    public function testExceptionErrorZeroErrors(): void
    {
        $exception = $this->getException([], []);

        $this->assertSame([], $exception->errors());
    }

    public function testExceptionErrorOneError(): void
    {
        $exception = $this->getException([], ['foo' => 'required']);

        $this->assertSame(['foo' => ['validation.required']], $exception->errors());
    }

    public function testExceptionStatusOneError(): void
    {
        $exception = $this->getException([], ['foo' => 'required']);
        $exception->status(500);

        $this->assertEquals(500, $exception->status);
    }

    public function testExceptionErrorBagOneError(): void
    {
        $exception = $this->getException([], ['foo' => 'required']);
        $exception->errorBag('milwad');

        $this->assertSame('milwad', $exception->errorBag);
    }

    public function testExceptionRedirectToOneError(): void
    {
        $exception = $this->getException([], ['foo' => 'required']);
        $exception->redirectTo('https://google.com');

        $this->assertSame('https://google.com', $exception->redirectTo);
    }

    public function testExceptionGetResponseOneError(): void
    {
        $exception = $this->getException([], ['foo' => 'required']);

        $this->assertNull($exception->getResponse());
    }

    public function testGetExceptionClassFromValidator(): void
    {
        $validator = $this->getValidator();

        $exception = $validator->getException();

        $this->assertEquals(ValidationException::class, $exception);
    }

    protected function getException($data = [], $rules = [], $translator = null): ValidationException
    {
        $validator = $this->getValidator($data, $rules, $translator);

        return new ValidationException($validator);
    }

    protected function getValidator($data = [], $rules = [], $translator = null): Validator
    {
        $translator ??= $this->getTranslator();

        return new Validator($translator, $data, $rules);
    }

    protected function getTranslator($locale = 'en', $loaded = [])
    {
        $translator ??= new Translator(new ArrayLoader, $locale);

        $translator->setLoaded($loaded);

        return $translator;
    }
}
