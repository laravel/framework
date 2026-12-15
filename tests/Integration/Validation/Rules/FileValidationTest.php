<?php

namespace Illuminate\Tests\Integration\Validation\Rules;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use InvalidArgumentException;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\TestWith;

use function sprintf;

class FileValidationTest extends TestCase
{
    #[TestWith(['0'])]
    #[TestWith(['.'])]
    #[TestWith(['*'])]
    #[TestWith(['__asterisk__'])]
    public function test_it_can_validate_attribute_as_array(string $attribute): void
    {
        $file = UploadedFile::fake()->create('laravel.png', 1, 'image/png');

        $validator = Validator::make([
            'files' => [
                $attribute => $file,
            ],
        ], [
            'files.*' => ['required', File::types(['image/png', 'image/jpeg'])],
        ]);

        $this->assertTrue($validator->passes());
    }

    #[TestWith(['0'])]
    #[TestWith(['.'])]
    #[TestWith(['*'])]
    #[TestWith(['__asterisk__'])]
    public function test_it_can_validate_attribute_as_array_when_validation_should_fails(string $attribute): void
    {
        $file = UploadedFile::fake()->create('laravel.php', 1, 'image/php');

        $validator = Validator::make([
            'files' => [
                $attribute => $file,
            ],
        ], [
            'files.*' => ['required', File::types($mimes = ['image/png', 'image/jpeg'])],
        ]);

        $this->assertFalse($validator->passes());

        $this->assertSame([
            0 => __('validation.mimetypes', ['attribute' => sprintf('files.%s', str_replace('_', ' ', $attribute)), 'values' => implode(', ', $mimes)]),
        ], $validator->messages()->all());
    }

    public function test_file_custom_validation_messages()
    {
        $validator = Validator::make(
            [
                'one' => UploadedFile::fake()->create('photo', 1000),
                'two' => 'not-a-file',
            ],
            [
                'one' => [File::default()->max(50)],
                'two' => [File::default()->max(50)],
            ],
            [
                'one.max' => 'File one is too large',
                'one.file' => 'File one is not a file',
                'two.max' => 'File two is too large',
                'two.file' => 'File two is not a file',
            ]);

        $this->assertTrue($validator->fails());

        $this->assertSame([
            'File one is too large',
            'File two is not a file',
        ], $validator->messages()->all());
    }

    public function test_file_mimes_custom_validation_messages()
    {
        $validator = Validator::make(
            ['document' => UploadedFile::fake()->create('file.pdf')],
            ['document' => [File::types(['jpg', 'png'])]],
            ['document.mimes' => 'Wrong file type']
        );

        $this->assertTrue($validator->fails());
        $this->assertSame(['Wrong file type'], $validator->messages()->all());
    }

    public function test_file_min_size_custom_validation_messages()
    {
        $validator = Validator::make(
            ['upload' => UploadedFile::fake()->create('small.pdf', 50)],
            ['upload' => [File::types(['pdf'])->min(100)]],
            ['upload.min' => 'File too small']
        );

        $this->assertTrue($validator->fails());
        $this->assertSame(['File too small'], $validator->messages()->all());
    }

    public function test_file_max_size_custom_validation_messages()
    {
        $validator = Validator::make(
            ['upload' => UploadedFile::fake()->create('large.pdf', 2000)],
            ['upload' => [File::types(['pdf'])->max(1024)]],
            ['upload.max' => 'File exceeds limit']
        );

        $this->assertTrue($validator->fails());
        $this->assertSame(['File exceeds limit'], $validator->messages()->all());
    }

    public function test_file_dimension_custom_validation_messages()
    {
        $validator = Validator::make(
            ['image' => UploadedFile::fake()->image('foo.jpg', 100, 100)],
            ['image' => [File::image()->dimensions(Rule::dimensions()->width(50)->height(50))]],
            ['image.dimensions' => 'Invalid dimensions']
        );

        $this->assertTrue($validator->fails());
        $this->assertSame(['Invalid dimensions'], $validator->messages()->all());
    }

    public function test_file_between_custom_validation_messages()
    {
        $validator = Validator::make(
            ['file' => UploadedFile::fake()->create('foo.pdf', 10)],
            ['file' => [File::types(['pdf'])->between(100, 1000)]],
            ['file.between' => 'Size out of range']
        );

        $this->assertTrue($validator->fails());
        $this->assertSame(['Size out of range'], $validator->messages()->all());
    }

    public function test_image_custom_validation_messages()
    {
        $validator = Validator::make(
            ['avatar' => UploadedFile::fake()->create('foo.txt')],
            ['avatar' => [File::image()]],
            ['avatar.image' => 'Not an image']
        );

        $this->assertTrue($validator->fails());
        $this->assertSame(['Not an image'], $validator->messages()->all());
    }

    public function test_file_multiple_custom_validation_messages()
    {
        $validator = Validator::make(
            ['photo' => UploadedFile::fake()->create('foo.pdf', 5000)],
            ['photo' => [File::types(['jpg', 'png'])->max(1024)]],
            [
                'photo.mimes' => 'Invalid type',
                'photo.max' => 'Too large',
            ]
        );

        $this->assertTrue($validator->fails());

        $messages = $validator->messages()->all();

        $this->assertContains('Invalid type', $messages);
        $this->assertContains('Too large', $messages);
    }

    public function test_file_size_custom_validation_messages()
    {
        $validator = Validator::make(
            ['file' => UploadedFile::fake()->create('doc.pdf', 500)],
            ['file' => [File::types(['pdf'])->size(100)]],
            ['file.size' => 'File must be exactly 100KB']
        );

        $this->assertTrue($validator->fails());
        $this->assertSame(['File must be exactly 100KB'], $validator->messages()->all());
    }

    public function test_file_extensions_custom_validation_messages()
    {
        $validator = Validator::make(
            ['file' => UploadedFile::fake()->create('foo.pdf')],
            ['file' => [File::default()->extensions(['txt', 'doc'])]],
            ['file.extensions' => 'Invalid file extension']
        );

        $this->assertTrue($validator->fails());
        $this->assertSame(['Invalid file extension'], $validator->messages()->all());
    }

    public function test_file_encoding_custom_validation_messages()
    {
        $validator = Validator::make(
            ['file' => UploadedFile::fake()->createWithContent('foo.txt', "\xf0\x28\x8c\x28")],
            ['file' => [File::types(['txt'])->encoding('UTF-8')]],
            ['file.encoding' => 'Invalid file encoding']
        );

        $this->assertTrue($validator->fails());
        $this->assertSame(['Invalid file encoding'], $validator->messages()->all());
    }

    public function test_file_size_limits_in_bytes(): void
    {
        $file = UploadedFile::fake()->createWithContent('sample.txt', str_repeat('a', 1023));

        $passes = fn ($rule) => Validator::make(['file' => $file], ['file' => $rule])->passes();

        $this->assertTrue($passes(File::default()->size('1023B')));
        $this->assertFalse($passes(File::default()->size('1024B')));
        $this->assertTrue($passes(File::default()->min('1000b')));
        $this->assertFalse($passes(File::default()->min('1024B')));
        $this->assertTrue($passes(File::default()->max('1023B')));
        $this->assertFalse($passes(File::default()->max('1022B')));
        $this->assertTrue($passes(File::default()->between('1023B', '1kb')));
        $this->assertFalse($passes(File::default()->between('1B', '1022B')));
        $this->assertFalse($passes(File::default()->min(1)));
    }

    public function test_byte_limits_preserve_existing_megabyte_limits(): void
    {
        $file = UploadedFile::fake()->createWithContent('sample.txt', str_repeat('a', 1_000_000));

        $this->assertTrue(Validator::make(['file' => $file], ['file' => File::default()->min('1000000B')])->passes());
        $this->assertFalse(Validator::make(['file' => $file], ['file' => File::default()->min('1mb')])->passes());
    }

    #[TestWith(['1.5B'])]
    #[TestWith(['-1B'])]
    #[TestWith(['invalidB'])]
    public function test_invalid_byte_limits_are_rejected(string $limit): void
    {
        $this->expectException(InvalidArgumentException::class);

        File::default()->max($limit);
    }
}
