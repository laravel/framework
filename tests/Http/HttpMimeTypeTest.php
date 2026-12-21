<?php

namespace Illuminate\Tests\Http;

use Illuminate\Http\Testing\MimeType;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Mime\MimeTypesInterface;

final class HttpMimeTypeTest extends TestCase
{
    public function testMimeTypeFromFileNameExistsTrue(): void
    {
        $this->assertSame('image/jpeg', MimeType::from('foo.jpg'));
    }

    public function testMimeTypeFromFileNameExistsFalse(): void
    {
        $this->assertSame('application/octet-stream', MimeType::from('foo.bar'));
    }

    public function testMimeTypeFromExtensionExistsTrue(): void
    {
        $this->assertSame('image/jpeg', MimeType::get('jpg'));
    }

    public function testMimeTypeFromExtensionExistsFalse(): void
    {
        $this->assertSame('application/octet-stream', MimeType::get('bar'));
    }

    public function testMimeTypeSymfonyInstance(): void
    {
        $this->assertInstanceOf(MimeTypesInterface::class, MimeType::getMimeTypes());
    }

    public function testSearchExtensionFromMimeType(): void
    {
        $this->assertContains(MimeType::search('video/quicktime'), ['qt', 'mov']);
        $this->assertNull(MimeType::search('foo/bar'));
    }
}
