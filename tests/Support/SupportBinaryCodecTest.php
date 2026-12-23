<?php

namespace Illuminate\Tests\Support;

use Illuminate\Support\BinaryCodec;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Uid\Ulid;

final class SupportBinaryCodecTest extends TestCase
{
    protected function tearDown(): void
    {
        $reflection = new \ReflectionClass(BinaryCodec::class);
        $property = $reflection->getProperty('customCodecs');
        $property->setValue(null, []);
    }

    public function testFormatsReturnsDefaultFormats(): void
    {
        $formats = BinaryCodec::formats();

        $this->assertContains('uuid', $formats);
        $this->assertContains('ulid', $formats);
    }

    public function testRegisterAddsCustomFormat(): void
    {
        BinaryCodec::register('hex', fn ($v): string => bin2hex($v ?? ''), fn ($v): string|false => hex2bin($v ?? ''));

        $this->assertContains('hex', BinaryCodec::formats());
    }

    public function testRegisterOverridesDefaultFormat(): void
    {
        BinaryCodec::register('uuid', fn ($v): string => 'custom-encode', fn ($v): string => 'custom-decode');

        $this->assertSame('custom-encode', BinaryCodec::encode('test', 'uuid'));
        $this->assertSame('custom-decode', BinaryCodec::decode('test', 'uuid'));
    }

    #[DataProvider('nullAndEmptyProvider')]
    public function testEncodeReturnsNullForNullAndEmpty(?string $value): void
    {
        $this->assertNull(BinaryCodec::encode($value, 'uuid'));
        $this->assertNull(BinaryCodec::encode($value, 'ulid'));
    }

    #[DataProvider('nullAndEmptyProvider')]
    public function testDecodeReturnsNullForNullAndEmpty(?string $value): void
    {
        $this->assertNull(BinaryCodec::decode($value, 'uuid'));
        $this->assertNull(BinaryCodec::decode($value, 'ulid'));
    }

    public static function nullAndEmptyProvider(): array
    {
        return [
            'null' => [null],
            'empty string' => [''],
        ];
    }

    public function testEncodeThrowsOnInvalidFormat(): void
    {
        $this->expectExceptionObject(new InvalidArgumentException('Format [invalid] is invalid.'));

        BinaryCodec::encode('value', 'invalid');
    }

    public function testDecodeThrowsOnInvalidFormat(): void
    {
        $this->expectExceptionObject(new InvalidArgumentException('Format [invalid] is invalid.'));

        BinaryCodec::decode('value', 'invalid');
    }

    public function testUuidEncodeFromString(): void
    {
        $uuid = '550e8400-e29b-41d4-a716-446655440000';

        $this->assertSame(Uuid::fromString($uuid)->getBytes(), BinaryCodec::encode($uuid, 'uuid'));
    }

    public function testUuidEncodeFromBinary(): void
    {
        $bytes = Uuid::fromString('550e8400-e29b-41d4-a716-446655440000')->getBytes();

        $this->assertSame($bytes, BinaryCodec::encode($bytes, 'uuid'));
    }

    public function testUuidEncodeFromInstance(): void
    {
        $uuid = Uuid::fromString('550e8400-e29b-41d4-a716-446655440000');

        $this->assertSame($uuid->getBytes(), BinaryCodec::encode($uuid, 'uuid'));
    }

    public function testUuidDecodeFromBinary(): void
    {
        $uuid = '550e8400-e29b-41d4-a716-446655440000';
        $bytes = Uuid::fromString($uuid)->getBytes();

        $this->assertSame($uuid, BinaryCodec::decode($bytes, 'uuid'));
    }

    public function testUuidDecodeFromString(): void
    {
        $uuid = '550e8400-e29b-41d4-a716-446655440000';

        $this->assertSame($uuid, BinaryCodec::decode($uuid, 'uuid'));
    }

    public function testUlidEncodeFromString(): void
    {
        $ulid = '01ARZ3NDEKTSV4RRFFQ69G5FAV';

        $this->assertSame(Ulid::fromString($ulid)->toBinary(), BinaryCodec::encode($ulid, 'ulid'));
    }

    public function testUlidEncodeFromBinary(): void
    {
        $bytes = Ulid::fromString('01ARZ3NDEKTSV4RRFFQ69G5FAV')->toBinary();

        $this->assertSame($bytes, BinaryCodec::encode($bytes, 'ulid'));
    }

    public function testUlidEncodeFromInstance(): void
    {
        $ulid = Ulid::fromString('01ARZ3NDEKTSV4RRFFQ69G5FAV');

        $this->assertSame($ulid->toBinary(), BinaryCodec::encode($ulid, 'ulid'));
    }

    public function testUlidDecodeFromBinary(): void
    {
        $ulid = '01ARZ3NDEKTSV4RRFFQ69G5FAV';
        $bytes = Ulid::fromString($ulid)->toBinary();

        $this->assertSame($ulid, BinaryCodec::decode($bytes, 'ulid'));
    }

    public function testUlidDecodeFromString(): void
    {
        $ulid = '01ARZ3NDEKTSV4RRFFQ69G5FAV';

        $this->assertSame($ulid, BinaryCodec::decode($ulid, 'ulid'));
    }

    public function testNilUuidBinaryRoundTrip(): void
    {
        $bytes = str_repeat("\0", 16);
        $uuid = '00000000-0000-0000-0000-000000000000';

        $this->assertSame($bytes, BinaryCodec::encode($bytes, 'uuid'));
        $this->assertSame($uuid, BinaryCodec::decode($bytes, 'uuid'));
        $this->assertSame($uuid, BinaryCodec::decode(BinaryCodec::encode($uuid, 'uuid'), 'uuid'));
    }

    public function testZeroUlidBinaryRoundTrip(): void
    {
        $bytes = str_repeat("\0", 16);
        $ulid = str_repeat('0', 26);

        $this->assertSame($bytes, BinaryCodec::encode($bytes, 'ulid'));
        $this->assertSame($ulid, BinaryCodec::decode($bytes, 'ulid'));
        $this->assertSame($ulid, BinaryCodec::decode(BinaryCodec::encode($ulid, 'ulid'), 'ulid'));
    }

    public function testIsBinary(): void
    {
        // Non-string values
        $this->assertFalse(BinaryCodec::isBinary(null));
        $this->assertFalse(BinaryCodec::isBinary(123));
        $this->assertFalse(BinaryCodec::isBinary([]));

        // Empty string
        $this->assertFalse(BinaryCodec::isBinary(''));

        // Valid UTF-8 strings
        $this->assertFalse(BinaryCodec::isBinary('hello'));
        $this->assertFalse(BinaryCodec::isBinary('héllo'));
        $this->assertFalse(BinaryCodec::isBinary('日本語'));

        // Binary data with null byte
        $this->assertTrue(BinaryCodec::isBinary("hello\0world"));
        $this->assertTrue(BinaryCodec::isBinary("\0"));

        // Invalid UTF-8 sequences
        $this->assertTrue(BinaryCodec::isBinary("\xFF\xFE"));
        $this->assertTrue(BinaryCodec::isBinary("\xE3\x81"));
    }
}
