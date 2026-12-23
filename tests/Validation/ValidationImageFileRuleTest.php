<?php

namespace Illuminate\Tests\Validation;

use Illuminate\Container\Container;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Facade;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\Rules\ImageFile;
use Illuminate\Validation\ValidationServiceProvider;
use Illuminate\Validation\Validator;
use PHPUnit\Framework\TestCase;

use function is_object;

final class ValidationImageFileRuleTest extends TestCase
{
    public function testDimensions(): void
    {
        $this->fails(
            File::image()->dimensions(Rule::dimensions()->width(100)->height(100)),
            UploadedFile::fake()->image('foo.png', 101, 101),
            ['validation.dimensions'],
        );

        $this->passes(
            File::image()->dimensions(Rule::dimensions()->width(100)->height(100)),
            UploadedFile::fake()->image('foo.png', 100, 100),
        );
    }

    public function testDimensionsWithCustomImageSizeMethod(): void
    {
        $stream = tmpfile(); // To prevent PHP from deleting the temp file early.
        $path = stream_get_meta_data($stream)['uri'];

        $this->fails(
            File::image()->dimensions(Rule::dimensions()->width(100)->height(100)),
            new UploadedFileWithCustomImageSizeMethod($path, 'foo.png'),
            ['validation.dimensions'],
        );

        $this->passes(
            File::image()->dimensions(Rule::dimensions()->width(200)->height(200)),
            new UploadedFileWithCustomImageSizeMethod($path, 'foo.png'),
        );
    }

    public function testDimensionWithTheRatioMethod(): void
    {
        $this->fails(
            File::image()->dimensions(Rule::dimensions()->ratio(1)),
            UploadedFile::fake()->image('foo.png', 105, 100),
            ['validation.dimensions'],
        );

        $this->passes(
            File::image()->dimensions(Rule::dimensions()->ratio(1)),
            UploadedFile::fake()->image('foo.png', 100, 100),
        );
    }

    public function testDimensionWithTheMinRatioMethod(): void
    {
        $this->passes(
            File::image()->dimensions(Rule::dimensions()->minRatio(1 / 2)),
            UploadedFile::fake()->image('foo.png', 100, 100),
        );

        $this->passes(
            File::image()->dimensions(Rule::dimensions()->minRatio(2 / 3)),
            UploadedFile::fake()->image('foo.png', 200, 300),
        );

        $this->fails(
            File::image()->dimensions(Rule::dimensions()->minRatio(1 / 2)),
            UploadedFile::fake()->image('foo.png', 100, 300),
            ['validation.dimensions'],
        );
    }

    public function testDimensionWithTheMaxRatioMethod(): void
    {
        $this->passes(
            File::image()->dimensions(Rule::dimensions()->maxRatio(1 / 2)),
            UploadedFile::fake()->image('foo.png', 100, 300),
        );

        $this->passes(
            File::image()->dimensions(Rule::dimensions()->maxRatio(1 / 3)),
            UploadedFile::fake()->image('foo.png', 100, 300),
        );

        $this->fails(
            File::image()->dimensions(Rule::dimensions()->maxRatio(1 / 2)),
            UploadedFile::fake()->image('foo.png', 100, 100),
            ['validation.dimensions'],
        );
    }

    public function testDimensionWithTheRatioBetweenMethod(): void
    {
        $this->fails(
            File::image()->dimensions(Rule::dimensions()->ratioBetween(1 / 3, 1 / 2)),
            UploadedFile::fake()->image('foo.png', 100, 100),
            ['validation.dimensions'],
        );

        $this->passes(
            File::image()->dimensions(Rule::dimensions()->ratioBetween(1 / 3, 1 / 2)),
            UploadedFile::fake()->image('foo.png', 100, 200),
        );
    }

    public function testDefaultReturnsImageFileInstance(): void
    {
        $this->assertInstanceOf(ImageFile::class, ImageFile::default());

        $this->fails(
            ImageFile::default(),
            UploadedFile::fake()->createWithContent('foo.txt', 'Hello World!'),
            ['validation.image'],
        );

        $this->passes(
            ImageFile::default(),
            UploadedFile::fake()->image('foo.png'),
        );
    }

    public function testDimensionsWithSvg(): void
    {
        $svg = new UploadedFile(__DIR__.'/Fixtures/image.svg', 'image.svg', 'image/svg+xml', null, true);

        $this->fails(
            File::image()->dimensions(Rule::dimensions()->maxWidth(1)->maxHeight(1)),
            $svg,
            ['validation.image', 'validation.dimensions'],
        );

        $this->passes(
            File::image(true)->dimensions(Rule::dimensions()->maxWidth(1)->maxHeight(1)),
            $svg,
        );

        $this->passes(
            File::types(['svg'])->rules(Rule::dimensions()->maxWidth(1)->maxHeight(1)),
            $svg,
        );

        $this->fails(
            File::types(['png'])->rules(Rule::dimensions()->maxWidth(1)->maxHeight(1)),
            $svg,
            ['validation.mimes', 'validation.dimensions'],
        );
    }

    protected function fails($rule, $values, $messages): void
    {
        $this->assertValidationRules($rule, $values, false, $messages);
    }

    protected function assertValidationRules($rule, $values, $result, $messages): void
    {
        $values = Arr::wrap($values);

        foreach ($values as $value) {
            $v = new Validator(
                resolve('translator'),
                ['my_file' => $value],
                ['my_file' => is_object($rule) ? clone $rule : $rule]
            );

            $this->assertSame($result, $v->passes());

            $this->assertSame(
                $result ? [] : ['my_file' => $messages],
                $v->messages()->toArray()
            );
        }
    }

    protected function passes($rule, $values): void
    {
        $this->assertValidationRules($rule, $values, true, []);
    }

    protected function setUp(): void
    {
        $container = Container::getInstance();

        $container->bind('translator', function (): Translator {
            return new Translator(
                new ArrayLoader, 'en'
            );
        });

        Facade::setFacadeApplication($container);

        (new ValidationServiceProvider($container))->register();
    }

    protected function tearDown(): void
    {
        Container::setInstance(null);

        Facade::clearResolvedInstances();

        Facade::setFacadeApplication(null);
    }
}

class UploadedFileWithCustomImageSizeMethod extends UploadedFile
{
    public function isValid(): bool
    {
        return true;
    }

    public function guessExtension(): string
    {
        return 'png';
    }

    public function dimensions(): array
    {
        return [200, 200];
    }
}
