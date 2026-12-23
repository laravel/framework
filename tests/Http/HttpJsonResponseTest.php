<?php

namespace Illuminate\Tests\Http;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Contracts\Support\Jsonable;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use JsonSerializable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;

final class HttpJsonResponseTest extends TestCase
{
    #[DataProvider('setAndRetrieveDataProvider')]
    public function testSetAndRetrieveData($data): void
    {
        $response = new JsonResponse($data);

        $this->assertInstanceOf(stdClass::class, $response->getData());
        $this->assertSame('bar', $response->getData()->foo);
    }

    public static function setAndRetrieveDataProvider(): array
    {
        return [
            'Jsonable data' => [new JsonResponseTestJsonableObject],
            'JsonSerializable data' => [new JsonResponseTestJsonSerializeObject],
            'Arrayable data' => [new JsonResponseTestArrayableObject],
            'Array data' => [['foo' => 'bar']],
            'stdClass data' => [(object) ['foo' => 'bar']],
        ];
    }

    public function testGetOriginalContent(): void
    {
        $response = new JsonResponse(new JsonResponseTestArrayableObject);
        $this->assertInstanceOf(JsonResponseTestArrayableObject::class, $response->getOriginalContent());

        $response = new JsonResponse;
        $response->setData(new JsonResponseTestArrayableObject);
        $this->assertInstanceOf(JsonResponseTestArrayableObject::class, $response->getOriginalContent());
    }

    public function testSetAndRetrieveOptions(): void
    {
        $response = new JsonResponse(['foo' => 'bar']);
        $response->setEncodingOptions(JSON_PRETTY_PRINT);
        $this->assertSame(JSON_PRETTY_PRINT, $response->getEncodingOptions());
    }

    public function testSetAndRetrieveDefaultOptions(): void
    {
        $response = new JsonResponse(['foo' => 'bar']);
        $this->assertSame(0, $response->getEncodingOptions());
    }

    public function testSetAndRetrieveStatusCode(): void
    {
        $response = new JsonResponse(['foo' => 'bar'], 404);
        $this->assertSame(404, $response->getStatusCode());

        $response = new JsonResponse(['foo' => 'bar']);
        $response->setStatusCode(404);
        $this->assertSame(404, $response->getStatusCode());
    }

    #[DataProvider('jsonErrorDataProvider')]
    public function testInvalidArgumentExceptionOnJsonError($data): void
    {
        $this->expectException(InvalidArgumentException::class);

        new JsonResponse(['data' => $data]);
    }

    #[DataProvider('jsonErrorDataProvider')]
    public function testGracefullyHandledSomeJsonErrorsWithPartialOutputOnError($data): void
    {
        new JsonResponse(['data' => $data], 200, [], JSON_PARTIAL_OUTPUT_ON_ERROR);
    }

    public static function jsonErrorDataProvider(): array
    {
        // Resources can't be encoded
        $resource = tmpfile();

        // Recursion can't be encoded
        $recursiveObject = new stdClass;
        $objectB = new stdClass;
        $recursiveObject->b = $objectB;
        $objectB->a = $recursiveObject;

        // NAN or INF can't be encoded
        $nan = NAN;

        return [
            [$resource],
            [$recursiveObject],
            [$nan],
        ];
    }

    public function testFromJsonString(): void
    {
        $json_string = '{"foo":"bar"}';
        $response = JsonResponse::fromJsonString($json_string);

        $this->assertSame('bar', $response->getData()->foo);
    }

    public function testJsonResponseImplementsResponsable(): void
    {
        $this->assertInstanceOf(Responsable::class, new JsonResponse(['foo' => 'bar']));
    }

    public function testToResponseReturnsTheSameResponseWithoutChangingItsState(): void
    {
        $data = ['message' => 'Hello / world'];
        $response = new JsonResponse($data, 202, ['X-Custom-Header' => 'value'], JSON_UNESCAPED_SLASHES);
        $response->withCallback('handleResponse');
        $content = $response->getContent();
        $headers = $response->headers->all();

        $result = $response->toResponse(Request::create('/test', 'HEAD'));

        $this->assertSame($response, $result);
        $this->assertSame($content, $result->getContent());
        $this->assertSame(202, $result->getStatusCode());
        $this->assertSame($headers, $result->headers->all());
        $this->assertSame(JSON_UNESCAPED_SLASHES, $result->getEncodingOptions());
        $this->assertSame($data, $result->getOriginalContent());
    }

    public function testToResponseReturnsTheSameSubclassInstance(): void
    {
        $response = new class(['foo' => 'bar']) extends JsonResponse {
            //
        };

        $this->assertSame($response, $response->toResponse(Request::create('/test')));
    }
}

class JsonResponseTestJsonableObject implements Jsonable
{
    public function toJson($options = 0): string
    {
        return '{"foo":"bar"}';
    }
}

class JsonResponseTestJsonSerializeObject implements JsonSerializable
{
    public function jsonSerialize(): array
    {
        return ['foo' => 'bar'];
    }
}

class JsonResponseTestArrayableObject implements Arrayable
{
    public function toArray(): array
    {
        return ['foo' => 'bar'];
    }
}
