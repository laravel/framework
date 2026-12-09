<?php

namespace Illuminate\Tests\View;

use Illuminate\Filesystem\Filesystem;
use Illuminate\View\FileViewFinder;
use InvalidArgumentException;
use JMac\Testing\Double;
use JMac\Testing\Integrations\PHPUnit\VerifiesDoubles;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ViewFileViewFinderTest extends TestCase
{
    use VerifiesDoubles;

    public function testBasicViewFinding(): void
    {
        $finder = $this->getFinder();
        $finder->getFilesystem()->expects('exists')->with(__DIR__.'/foo.blade.php')->returns(true);

        $this->assertEquals(__DIR__.'/foo.blade.php', $finder->find('foo'));
    }

    public function testCascadingFileLoading(): void
    {
        $finder = $this->getFinder();
        $finder->getFilesystem()->expects('exists')->with(__DIR__.'/foo.blade.php')->returns(false);
        $finder->getFilesystem()->expects('exists')->with(__DIR__.'/foo.php')->returns(true);

        $this->assertEquals(__DIR__.'/foo.php', $finder->find('foo'));
    }

    public function testDirectoryCascadingFileLoading(): void
    {
        $finder = $this->getFinder();
        $finder->addLocation(__DIR__.'/nested');
        $finder->getFilesystem()->expects('exists')->with(__DIR__.'/foo.blade.php')->returns(false);
        $finder->getFilesystem()->expects('exists')->with(__DIR__.'/foo.php')->returns(false);
        $finder->getFilesystem()->expects('exists')->with(__DIR__.'/foo.css')->returns(false);
        $finder->getFilesystem()->expects('exists')->with(__DIR__.'/foo.html')->returns(false);
        $finder->getFilesystem()->expects('exists')->with(__DIR__.'/nested/foo.blade.php')->returns(true);

        $this->assertEquals(__DIR__.'/nested/foo.blade.php', $finder->find('foo'));
    }

    public function testNamespacedBasicFileLoading(): void
    {
        $finder = $this->getFinder();
        $finder->addNamespace('foo', __DIR__.'/foo');
        $finder->getFilesystem()->expects('exists')->with(__DIR__.'/foo/bar/baz.blade.php')->returns(true);

        $this->assertEquals(__DIR__.'/foo/bar/baz.blade.php', $finder->find('foo::bar.baz'));
    }

    public function testCascadingNamespacedFileLoading(): void
    {
        $finder = $this->getFinder();
        $finder->addNamespace('foo', __DIR__.'/foo');
        $finder->getFilesystem()->expects('exists')->with(__DIR__.'/foo/bar/baz.blade.php')->returns(false);
        $finder->getFilesystem()->expects('exists')->with(__DIR__.'/foo/bar/baz.php')->returns(true);

        $this->assertEquals(__DIR__.'/foo/bar/baz.php', $finder->find('foo::bar.baz'));
    }

    public function testDirectoryCascadingNamespacedFileLoading(): void
    {
        $finder = $this->getFinder();
        $finder->addNamespace('foo', [__DIR__.'/foo', __DIR__.'/bar']);
        $finder->getFilesystem()->expects('exists')->with(__DIR__.'/foo/bar/baz.blade.php')->returns(false);
        $finder->getFilesystem()->expects('exists')->with(__DIR__.'/foo/bar/baz.php')->returns(false);
        $finder->getFilesystem()->expects('exists')->with(__DIR__.'/foo/bar/baz.css')->returns(false);
        $finder->getFilesystem()->expects('exists')->with(__DIR__.'/foo/bar/baz.html')->returns(false);
        $finder->getFilesystem()->expects('exists')->with(__DIR__.'/bar/bar/baz.blade.php')->returns(true);

        $this->assertEquals(__DIR__.'/bar/bar/baz.blade.php', $finder->find('foo::bar.baz'));
    }

    public function testExceptionThrownWhenViewNotFound(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $finder = $this->getFinder();
        $finder->getFilesystem()->expects('exists')->with(__DIR__.'/foo.blade.php')->returns(false);
        $finder->getFilesystem()->expects('exists')->with(__DIR__.'/foo.php')->returns(false);
        $finder->getFilesystem()->expects('exists')->with(__DIR__.'/foo.css')->returns(false);
        $finder->getFilesystem()->expects('exists')->with(__DIR__.'/foo.html')->returns(false);

        $finder->find('foo');
    }

    public function testExceptionThrownOnInvalidViewName(): void
    {
        $this->expectExceptionObject(new InvalidArgumentException('No hint path defined for [name].'));

        $finder = $this->getFinder();
        $finder->find('name::');
    }

    public function testExceptionThrownWhenNoHintPathIsRegistered(): void
    {
        $this->expectExceptionObject(new InvalidArgumentException('No hint path defined for [name].'));

        $finder = $this->getFinder();
        $finder->find('name::foo');
    }

    public function testAddingExtensionPrependsNotAppends(): void
    {
        $finder = $this->getFinder();
        $finder->addExtension('baz');
        $extensions = $finder->getExtensions();
        $this->assertSame('baz', reset($extensions));
    }

    public function testAddingExtensionsReplacesOldOnes(): void
    {
        $finder = $this->getFinder();
        $finder->addExtension('baz');
        $finder->addExtension('baz');

        $this->assertCount(5, $finder->getExtensions());
    }

    public function testPassingViewWithHintReturnsTrue(): void
    {
        $finder = $this->getFinder();

        $this->assertTrue($finder->hasHintInformation('hint::foo.bar'));
    }

    public function testPassingViewWithoutHintReturnsFalse(): void
    {
        $finder = $this->getFinder();

        $this->assertFalse($finder->hasHintInformation('foo.bar'));
    }

    public function testPassingViewWithFalseHintReturnsFalse(): void
    {
        $finder = $this->getFinder();

        $this->assertFalse($finder->hasHintInformation('::foo.bar'));
    }

    public static function pathsProvider()
    {
        return [
            ['incorrect_path', 'incorrect_path'],
        ];
    }

    #[DataProvider('pathsProvider')]
    public function testNormalizedPaths($originalPath, $exceptedPath): void
    {
        $finder = $this->getFinder();
        $finder->prependLocation($originalPath);
        $normalizedPath = $finder->getPaths()[0];
        $this->assertSame($exceptedPath, $normalizedPath);
    }

    public function testNormalizedNamespaceHints(): void
    {
        $finder = $this->getFinder();
        $finder->addNamespace('foo', __DIR__.'/Fixtures/../Fixtures/nested');
        $finder->prependNamespace('foo', 'incorrect_path');
        $finder->replaceNamespace('bar', [__DIR__.'/Fixtures/nested/../namespaced']);

        $this->assertSame(['incorrect_path', realpath(__DIR__.'/Fixtures/nested')], $finder->getHints()['foo']);
        $this->assertSame([realpath(__DIR__.'/Fixtures/namespaced')], $finder->getHints()['bar']);
    }

    protected function getFinder()
    {
        return new FileViewFinder(Double::for(Filesystem::class), [__DIR__]);
    }
}
