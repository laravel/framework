<?php

namespace Illuminate\Tests\Integration\Validation;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Orchestra\Testbench\TestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile as SymfonyUploadedFile;

final class RequestValidationTest extends TestCase
{
    public function testValidateMacro(): void
    {
        $request = Request::create('/', 'GET', ['name' => 'Taylor']);

        $validated = $request->validate(['name' => 'string']);

        $this->assertSame(['name' => 'Taylor'], $validated);
    }

    public function testValidateMacroWhenItFails(): void
    {
        $this->expectException(ValidationException::class);

        $request = Request::create('/', 'GET', ['name' => null]);

        $request->validate(['name' => 'string']);
    }

    public function testValidateWithBagMacro(): void
    {
        $request = Request::create('/', 'GET', ['name' => 'Taylor']);

        $validated = $request->validateWithBag('some_bag', ['name' => 'string']);

        $this->assertSame(['name' => 'Taylor'], $validated);
    }

    public function testValidateWithBagMacroWhenItFails(): void
    {
        $request = Request::create('/', 'GET', ['name' => null]);

        try {
            $request->validateWithBag('some_bag', ['name' => 'string']);
        } catch (ValidationException $validationException) {
            $this->assertSame('some_bag', $validationException->errorBag);
        }
    }

    public function testValidateFileWithEmptyTextFieldDoesNotBypassValidation(): void
    {
        // This is the security fix for SECO-675: an empty text field should not
        // shadow an uploaded file, allowing it to bypass validation rules like
        // 'nullable', 'image', 'mimes', 'max', etc.
        $file = new SymfonyUploadedFile(__FILE__, 'avatar.jpg');

        $request = Request::create('/', 'POST', ['avatar' => ''], [], ['avatar' => $file]);

        // The validation data should contain the file, not the empty string,
        // so the 'image' rule will properly validate it
        $validationData = $request->all();

        $this->assertInstanceOf(UploadedFile::class, $validationData['avatar']);

        // Now let's verify that validation works correctly
        $this->expectException(ValidationException::class);

        // This should fail because the file is not a valid image
        $request->validate(['avatar' => 'required|image']);
    }

    public function testValidateNullableFileWithEmptyTextFieldAllowsFile(): void
    {
        $file = new SymfonyUploadedFile(__FILE__, 'document.pdf');

        $request = Request::create('/', 'POST', ['document' => ''], [], ['document' => $file]);

        // With an empty text field, the file should not be shadowed
        $validationData = $request->all();
        $this->assertInstanceOf(UploadedFile::class, $validationData['document']);

        // Validation should check the actual file, not the empty string
        try {
            $request->validate(['document' => 'nullable|image']);
            $this->fail('Expected ValidationException for file that is not an image');
        } catch (ValidationException $e) {
            // The document file should fail the 'image' rule
            $this->assertArrayHasKey('document', $e->errors());
        }
    }

    public function testValidateNullableFileWithNoInputAllowsFile(): void
    {
        $file = new SymfonyUploadedFile(__FILE__, 'avatar.jpg');

        $request = Request::create('/', 'POST', [], [], ['avatar' => $file]);

        $validationData = $request->all();
        $this->assertInstanceOf(UploadedFile::class, $validationData['avatar']);
    }

    public function testValidatePreservesNonEmptyInputOverFile(): void
    {
        $file = new SymfonyUploadedFile(__FILE__, 'avatar.jpg');

        $request = Request::create('/', 'POST', ['field' => 'text-value'], [], ['field' => $file]);

        $validationData = $request->all();

        // Non-empty text input should still win over files
        $this->assertSame('text-value', $validationData['field']);
        // But the file should still be accessible via file()
        $this->assertInstanceOf(UploadedFile::class, $request->file('field'));
    }

    public function testWildcardFileRulesCannotBeBypassedWithNonEmptyScalarInput(): void
    {
        $file = new SymfonyUploadedFile(__FILE__, 'marker.html');

        $request = Request::create('/', 'POST', ['files' => 'x'], [], ['files' => [$file]]);

        // Nested files take precedence over scalar input with the same key...
        $this->assertInstanceOf(UploadedFile::class, $request->all()['files'][0]);

        try {
            $request->validate(['files.*' => 'required|file|mimes:jpg,png']);
            $this->fail('Expected ValidationException for input shadowing uploaded files.');
        } catch (ValidationException $e) {
            $this->assertSame(['The files failed to upload.'], $e->errors()['files']);
        }
    }

    public function testWildcardFileRulesCannotBeBypassedWithNonEmptyInputInsideArray(): void
    {
        $file = new SymfonyUploadedFile(__FILE__, 'marker.html');

        $request = Request::create('/', 'POST', ['files' => ['x', 'y']], [], ['files' => [$file]]);

        try {
            $request->validate(['files.*' => 'required|string']);
            $this->fail('Expected ValidationException for input shadowing uploaded files.');
        } catch (ValidationException $e) {
            $this->assertSame(['files.0' => ['The files.0 failed to upload.']], $e->errors());
        }
    }

    public function testValidateWithBagFailsOnInputShadowingUploadedFile(): void
    {
        $file = new SymfonyUploadedFile(__FILE__, 'avatar.jpg');

        $request = Request::create('/', 'POST', ['avatar' => 'text-value'], [], ['avatar' => $file]);

        try {
            $request->validateWithBag('some_bag', ['avatar' => 'required|string|max:10']);
            $this->fail('Expected ValidationException for input shadowing an uploaded file.');
        } catch (ValidationException $e) {
            $this->assertSame('some_bag', $e->errorBag);
            $this->assertArrayHasKey('avatar', $e->errors());
        }
    }

    public function testValidatePassesWhenInputAndFilesDoNotCollide(): void
    {
        $file = UploadedFile::fake()->create('avatar.jpg');

        $request = Request::create('/', 'POST', [
            'name' => 'Taylor',
            'avatar' => '',
            'profile' => ['bio' => 'Hello'],
        ], [], [
            'avatar' => $file,
            'profile' => ['photo' => $file],
        ]);

        $this->assertSame([], $request->inputFileCollisions());

        $validated = $request->validate([
            'name' => 'required|string',
            'avatar' => 'required|file',
            'profile.bio' => 'required|string',
            'profile.photo' => 'required|file',
        ]);

        $this->assertSame('Taylor', $validated['name']);
        $this->assertInstanceOf(UploadedFile::class, $validated['avatar']);
    }

    public function testFormRequestFailsOnInputShadowingUploadedFiles(): void
    {
        $file = new SymfonyUploadedFile(__FILE__, 'marker.html');

        $request = RequestValidationTestFormRequestStub::createFrom(
            Request::create('/', 'POST', ['files' => 'x'], [], ['files' => [$file]])
        );

        $request->setContainer($this->app)->setRedirector($this->app['redirect']);

        try {
            $request->validateResolved();
            $this->fail('Expected ValidationException for input shadowing uploaded files.');
        } catch (ValidationException $e) {
            $this->assertSame(['The files failed to upload.'], $e->errors()['files']);
        }
    }

    public function testValidatesRequestsTraitFailsOnInputShadowingUploadedFiles(): void
    {
        $file = new SymfonyUploadedFile(__FILE__, 'marker.html');

        $request = Request::create('/', 'POST', ['files' => 'x'], [], ['files' => [$file]]);

        $controller = new class
        {
            use ValidatesRequests;
        };

        foreach ([
            fn () => $controller->validate($request, ['files.*' => 'required|file|mimes:jpg,png']),
            fn () => $controller->validateWith(['files.*' => 'required|file|mimes:jpg,png'], $request),
        ] as $callback) {
            try {
                $callback();
                $this->fail('Expected ValidationException for input shadowing uploaded files.');
            } catch (ValidationException $e) {
                $this->assertSame(['The files failed to upload.'], $e->errors()['files']);
            }
        }
    }

    public function testValidateNullableNestedFileWithNonEmptyScalarInputFails(): void
    {
        $file = new SymfonyUploadedFile(__FILE__, 'avatar.jpg');

        $request = Request::create('/', 'POST', ['user' => '1'], [], [
            'user' => ['avatar' => $file],
        ]);

        $validationData = $request->all();
        $this->assertInstanceOf(UploadedFile::class, $validationData['user']['avatar']);

        try {
            $request->validate(['user.avatar' => 'nullable|image']);
            $this->fail('Expected ValidationException for file that is not an image');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('user.avatar', $e->errors());
        }
    }
}

class RequestValidationTestFormRequestStub extends FormRequest
{
    public function rules(): array
    {
        return ['files.*' => 'required|file|mimes:jpg,png'];
    }
}
