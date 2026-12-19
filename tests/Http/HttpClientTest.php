<?php

namespace Illuminate\Tests\Http;

use Closure;
use Exception;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\NetworkException;
use GuzzleHttp\Exception\RequestException as GuzzleRequestException;
use GuzzleHttp\Exception\ResponseException;
use GuzzleHttp\Exception\TooManyRedirectsException;
use GuzzleHttp\Middleware;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Promise\RejectedPromise;
use GuzzleHttp\Psr7\NoSeekStream;
use GuzzleHttp\Psr7\Request as GuzzleRequest;
use GuzzleHttp\Psr7\Response as Psr7Response;
use GuzzleHttp\Psr7\Utils;
use GuzzleHttp\TransferStats;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Events\Dispatcher;
use Illuminate\Http\Client\Batch;
use Illuminate\Http\Client\BatchInProgressException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Events\RequestSending;
use Illuminate\Http\Client\Events\ResponseReceived;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Client\ResponseSequence;
use Illuminate\Http\Client\StrayRequestException;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Defer\DeferredCallback;
use Illuminate\Support\Fluent;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use Illuminate\Support\Stringable;
use Illuminate\Support\Testing\Fakes\EventFake;
use Illuminate\Support\Uri;
use InvalidArgumentException;
use JsonSerializable;
use OutOfBoundsException;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;
use stdClass;
use Symfony\Component\VarDumper\VarDumper;
use Throwable;
use WeakReference;

use function array_key_exists;
use function count;
use function sprintf;

class HttpClientTest extends TestCase
{
    /**
     * @var \Illuminate\Http\Client\Factory
     */
    protected $factory;

    protected function setUp(): void
    {
        $this->factory = new Factory;

        RequestException::truncate();
    }

    protected function tearDown(): void
    {
        Response::flushState();
    }

    public function testStubbedResponsesAreReturnedAfterFaking(): void
    {
        $this->factory->fake();

        $response = $this->factory->post('http://laravel.com/test-missing-page');

        $this->assertTrue($response->ok());
    }

    public function testCreatedRequest(): void
    {
        $this->factory->fake([
            'vapor.laravel.com' => $this->factory::response('', HttpResponse::HTTP_CREATED),
            'forge.laravel.com' => $this->factory::response('', HttpResponse::HTTP_OK),
        ]);

        $response = $this->factory->post('http://vapor.laravel.com');
        $this->assertTrue($response->created());

        $response = $this->factory->post('http://forge.laravel.com');
        $this->assertFalse($response->created());
    }

    public function testFakeResponseHeaderValuesAreSerialized(): void
    {
        $response = $this->factory::response('OK', 200, [
            'X-Int' => 123,
            'X-Null' => null,
            'X-False' => false,
            'X-Empty' => [],
            'X-Laravel-Stringable' => new Stringable('laravel stringable'),
            'X-Multiple' => ['first', 123, true, false, null],
        ])->wait();

        $this->assertSame(['123'], $response->getHeader('X-Int'));
        $this->assertSame([''], $response->getHeader('X-Null'));
        $this->assertSame([''], $response->getHeader('X-False'));
        $this->assertSame([''], $response->getHeader('X-Empty'));
        $this->assertSame(['laravel stringable'], $response->getHeader('X-Laravel-Stringable'));
        $this->assertSame(['first', '123', '1', '', ''], $response->getHeader('X-Multiple'));
    }

    public function testFakeResponseHeaderValuesNormalizeNonFiniteFloats(): void
    {
        $response = $this->factory::response('OK', 200, [
            'X-Nan' => NAN,
            'X-Inf' => INF,
            'X-Negative-Inf' => -INF,
            'X-Multiple' => [NAN, INF, -INF],
        ])->wait();

        $this->assertSame(['NAN'], $response->getHeader('X-Nan'));
        $this->assertSame(['INF'], $response->getHeader('X-Inf'));
        $this->assertSame(['-INF'], $response->getHeader('X-Negative-Inf'));
        $this->assertSame(['NAN', 'INF', '-INF'], $response->getHeader('X-Multiple'));
    }

    #[DataProvider('invalidFakeResponseHeaderValuesProvider')]
    public function testInvalidFakeResponseHeaderValuesAreRejected($value): void
    {
        $this->expectExceptionObject(new InvalidArgumentException('HTTP fake response header values must be scalar, null, Laravel Stringable, or arrays of scalar, null, or Laravel Stringable values.'));

        $this->factory::response('OK', 200, ['X-Test' => $value]);
    }

    public function testStatusCodeShorthand(): void
    {
        $this->factory->fake([
            'forge.laravel.com' => 204,
            'vapor.laravel.com' => HttpResponse::HTTP_CREATED,
        ]);

        $response = $this->factory->post('http://forge.laravel.com');
        $this->assertTrue($response->noContent());

        $response = $this->factory->post('http://vapor.laravel.com');
        $this->assertTrue($response->created());
    }

    public function testBodyShorthands(): void
    {
        $this->factory->fake([
            'google.com' => 'Hello World',
            'github.com' => ['foo' => 'bar'],
        ]);

        $response = $this->factory->get('http://google.com');
        $this->assertTrue($response->ok());
        $this->assertSame('Hello World', $response->body());

        $response = $this->factory->post('http://github.com');
        $this->assertTrue($response->ok());
        $this->assertSame('{"foo":"bar"}', $response->body());
        $this->assertSame(['foo' => 'bar'], $response->json());
    }

    public function testFakeResponseSupportsPsr7StreamBody(): void
    {
        $stream = Utils::streamFor('Hello World');

        $response = $this->factory::response($stream)->wait();

        $this->assertSame($stream, $response->getBody());
        $this->assertSame('Hello World', (string) $response->getBody());
    }

    public function testFakeResponseSupportsResourceBody(): void
    {
        $resource = fopen('php://temp', 'w+');
        fwrite($resource, 'Hello World');
        rewind($resource);

        $response = $this->factory::response($resource)->wait();

        $this->assertSame('Hello World', (string) $response->getBody());
    }

    public function testFakeResponseRejectsUnsupportedBody(): void
    {
        $this->expectExceptionObject(new InvalidArgumentException('HTTP fake response body must be a string, array, stream resource, Psr\Http\Message\StreamInterface, or null.'));

        $this->factory::response(new stdClass);
    }

    public function testFakeResponseRejectsNonStreamResourceBody(): void
    {
        $this->expectExceptionObject(new InvalidArgumentException('HTTP fake response body must be a string, array, stream resource, Psr\Http\Message\StreamInterface, or null.'));

        $this->factory::response(stream_context_create());
    }

    public function testAcceptedRequest(): void
    {
        $this->factory->fake([
            'vapor.laravel.com' => $this->factory::response('', HttpResponse::HTTP_ACCEPTED),
            'forge.laravel.com' => $this->factory::response('', HttpResponse::HTTP_OK),
        ]);

        $response = $this->factory->post('http://vapor.laravel.com');
        $this->assertTrue($response->accepted());

        $response = $this->factory->post('http://forge.laravel.com');
        $this->assertFalse($response->accepted());
    }

    public function testMovedPermanentlyRequest(): void
    {
        $this->factory->fake([
            'vapor.laravel.com' => $this->factory::response('', HttpResponse::HTTP_MOVED_PERMANENTLY),
            'forge.laravel.com' => $this->factory::response('', HttpResponse::HTTP_OK),
        ]);

        $response = $this->factory->post('http://vapor.laravel.com');
        $this->assertTrue($response->movedPermanently());

        $response = $this->factory->post('http://forge.laravel.com');
        $this->assertFalse($response->movedPermanently());
    }

    public function testNoContentRequest(): void
    {
        $this->factory->fake([
            'vapor.laravel.com' => $this->factory::response('', HttpResponse::HTTP_NO_CONTENT),
            'forge.laravel.com' => $this->factory::response('', HttpResponse::HTTP_OK),
        ]);

        $response = $this->factory->post('http://vapor.laravel.com');
        $this->assertTrue($response->noContent());

        $response = $this->factory->post('http://forge.laravel.com');
        $this->assertFalse($response->noContent());
    }

    public function testFoundRequest(): void
    {
        $this->factory->fake([
            'vapor.laravel.com' => $this->factory::response('', HttpResponse::HTTP_FOUND),
            'forge.laravel.com' => $this->factory::response('', HttpResponse::HTTP_OK),
        ]);

        $response = $this->factory->post('http://vapor.laravel.com');
        $this->assertTrue($response->found());

        $response = $this->factory->post('http://forge.laravel.com');
        $this->assertFalse($response->found());
    }

    public function testNotModifiedRequest(): void
    {
        $this->factory->fake([
            'vapor.laravel.com' => $this->factory::response('', HttpResponse::HTTP_NOT_MODIFIED),
            'forge.laravel.com' => $this->factory::response('', HttpResponse::HTTP_OK),
        ]);

        $response = $this->factory->post('https://vapor.laravel.com');
        $this->assertTrue($response->notModified());

        $response = $this->factory->post('https://forge.laravel.com');
        $this->assertFalse($response->notModified());
    }

    public function testBadRequestRequest(): void
    {
        $this->factory->fake([
            'vapor.laravel.com' => $this->factory::response('', HttpResponse::HTTP_BAD_REQUEST),
            'forge.laravel.com' => $this->factory::response('', HttpResponse::HTTP_OK),
        ]);

        $response = $this->factory->post('http://vapor.laravel.com');
        $this->assertTrue($response->badRequest());

        $response = $this->factory->post('http://forge.laravel.com');
        $this->assertFalse($response->badRequest());
    }

    public function testPaymentRequiredRequest(): void
    {
        $this->factory->fake([
            'vapor.laravel.com' => $this->factory::response('', HttpResponse::HTTP_PAYMENT_REQUIRED),
            'forge.laravel.com' => $this->factory::response('', HttpResponse::HTTP_OK),
        ]);

        $response = $this->factory->post('http://vapor.laravel.com');
        $this->assertTrue($response->paymentRequired());

        $response = $this->factory->post('http://forge.laravel.com');
        $this->assertFalse($response->paymentRequired());
    }

    public function testRequestTimeoutRequest(): void
    {
        $this->factory->fake([
            'vapor.laravel.com' => $this->factory::response('', HttpResponse::HTTP_REQUEST_TIMEOUT),
            'forge.laravel.com' => $this->factory::response('', HttpResponse::HTTP_OK),
        ]);

        $response = $this->factory->post('http://vapor.laravel.com');
        $this->assertTrue($response->requestTimeout());

        $response = $this->factory->post('http://forge.laravel.com');
        $this->assertFalse($response->requestTimeout());
    }

    public function testConflictResponseRequest(): void
    {
        $this->factory->fake([
            'vapor.laravel.com' => $this->factory::response('', HttpResponse::HTTP_CONFLICT),
            'forge.laravel.com' => $this->factory::response('', HttpResponse::HTTP_OK),
        ]);

        $response = $this->factory->post('http://vapor.laravel.com');
        $this->assertTrue($response->conflict());

        $response = $this->factory->post('http://forge.laravel.com');
        $this->assertFalse($response->conflict());
    }

    public function testUnprocessableContentRequest(): void
    {
        $this->factory->fake([
            'vapor.laravel.com' => $this->factory::response('', HttpResponse::HTTP_UNPROCESSABLE_ENTITY),
            'forge.laravel.com' => $this->factory::response('', HttpResponse::HTTP_OK),
        ]);

        $response = $this->factory->post('http://vapor.laravel.com');
        $this->assertTrue($response->unprocessableContent());

        $response = $this->factory->post('http://forge.laravel.com');
        $this->assertFalse($response->unprocessableContent());
    }

    public function testUnprocessableEntityRequest(): void
    {
        $this->factory->fake([
            'vapor.laravel.com' => $this->factory::response('', HttpResponse::HTTP_UNPROCESSABLE_ENTITY),
            'forge.laravel.com' => $this->factory::response('', HttpResponse::HTTP_OK),
        ]);

        $response = $this->factory->post('http://vapor.laravel.com');
        $this->assertTrue($response->unprocessableEntity());

        $response = $this->factory->post('http://forge.laravel.com');
        $this->assertFalse($response->unprocessableEntity());
    }

    public function testTooManyRequestsRequest(): void
    {
        $this->factory->fake([
            'vapor.laravel.com' => $this->factory::response('', HttpResponse::HTTP_TOO_MANY_REQUESTS),
            'forge.laravel.com' => $this->factory::response('', HttpResponse::HTTP_OK),
        ]);

        $response = $this->factory->post('http://vapor.laravel.com');
        $this->assertTrue($response->tooManyRequests());

        $response = $this->factory->post('http://forge.laravel.com');
        $this->assertFalse($response->tooManyRequests());
    }

    public function testUnauthorizedRequest(): void
    {
        $this->factory->fake([
            'laravel.com' => $this->factory::response('', 401),
        ]);

        $response = $this->factory->post('http://laravel.com');

        $this->assertTrue($response->unauthorized());
    }

    public function testForbiddenRequest(): void
    {
        $this->factory->fake([
            'laravel.com' => $this->factory::response('', 403),
        ]);

        $response = $this->factory->post('http://laravel.com');

        $this->assertTrue($response->forbidden());
    }

    public function testNotFoundResponse(): void
    {
        $this->factory->fake([
            'laravel.com' => $this->factory::response('', 404),
        ]);

        $response = $this->factory->post('http://laravel.com');

        $this->assertTrue($response->notFound());
    }

    public function testResponseBodyCasting(): void
    {
        $this->factory->fake([
            '*' => ['result' => ['foo' => 'bar']],
        ]);

        $response = $this->factory->get('http://foo.com/api');

        $this->assertSame('{"result":{"foo":"bar"}}', $response->body());
        $this->assertSame('{"result":{"foo":"bar"}}', (string) $response);
        $this->assertIsArray($response->json());
        $this->assertSame(['foo' => 'bar'], $response->json()['result']);
        $this->assertSame(['foo' => 'bar'], $response->json('result'));
        $this->assertSame('bar', $response->json('result.foo'));
        $this->assertSame('default', $response->json('missing_key', 'default'));
        $this->assertSame(['foo' => 'bar'], $response['result']);
    }

    public function testResponseObjectAsArray(): void
    {
        $this->factory->fake([
            '*' => [['foo' => 'bar'], ['bar' => 'foo']],
        ]);

        $response = $this->factory->get('http://foo.com/api');

        $this->assertSame('[{"foo":"bar"},{"bar":"foo"}]', $response->body());
        $this->assertSame('[{"foo":"bar"},{"bar":"foo"}]', (string) $response);
        $this->assertIsArray($response->object());
        $this->assertSame('bar', $response->object()[0]->foo);
    }

    public function testResponseObjectAsObject(): void
    {
        $this->factory->fake([
            '*' => ['result' => ['foo' => 'bar']],
        ]);

        $response = $this->factory->get('http://foo.com/api');

        $this->assertIsObject($response->object());
        $this->assertSame('bar', $response->object()->result->foo);
    }

    public function testResponseObjectIsTappable(): void
    {
        $bar = null;
        $this->factory->fake([
            '*' => ['result' => ['foo' => 'bar']],
        ]);

        $this->factory->get('http://foo.com/api')
            ->tap(function (Response $response) use (&$bar): void {
                $bar = $response['result']['foo'];
            });

        $this->assertSame('bar', $bar);
    }

    public function testResponseObjectIsMacroable(): void
    {
        Response::macro('movieFields', function () {
            return $this->collect()
                ->mapWithKeys(fn ($field, $key): array => [strtolower($key) => $field])
                ->toArray();
        });

        $response = $this->factory->fake([
            '*' => [
                'Title' => 'The Godfather',
                'Year' => 1972,
                'Rated' => 'R',
                'Runtime' => '175 min',
                'Director' => 'Francis Ford Coppola',
            ],
        ]);

        $response = $this->factory->get('http://www.omdbapi.com/?apikey=test_api_key&i=test_imdb_id');

        $this->assertIsArray($response->movieFields());
        $this->assertSame([
            'title' => 'The Godfather',
            'year' => 1972,
            'rated' => 'R',
            'runtime' => '175 min',
            'director' => 'Francis Ford Coppola',
        ], $response->movieFields());
    }

    public function testResponseCanBeReturnedAsResource(): void
    {
        $this->factory->fake([
            '*' => ['result' => ['foo' => 'bar']],
        ]);

        $response = $this->factory->get('http://foo.com/api');

        $this->assertIsResource($response->resource());
        $this->assertSame('{"result":{"foo":"bar"}}', stream_get_contents($response->resource()));
    }

    public function testResponseCanBeReturnedAsCollection(): void
    {
        $this->factory->fake([
            '*' => ['result' => ['foo' => 'bar']],
        ]);

        $response = $this->factory->get('http://foo.com/api');

        $this->assertInstanceOf(Collection::class, $response->collect());
        $this->assertEquals(collect(['result' => ['foo' => 'bar']]), $response->collect());
        $this->assertEquals(collect(['foo' => 'bar']), $response->collect('result'));
        $this->assertEquals(collect(['bar']), $response->collect('result.foo'));
        $this->assertEquals(collect(), $response->collect('missing_key'));
    }

    public function testResponseCanBeReturnedAsFluent(): void
    {
        $this->factory->fake([
            '*' => ['result' => ['foo' => 'bar']],
        ]);

        $response = $this->factory->get('http://foo.com/api');

        $this->assertInstanceOf(Fluent::class, $response->fluent());
        $this->assertEquals(new Fluent(['result' => ['foo' => 'bar']]), $response->fluent());
        $this->assertEquals(new Fluent(['foo' => 'bar']), $response->fluent('result'));
        $this->assertEquals(new Fluent(['bar']), $response->fluent('result.foo'));
        $this->assertEquals(new Fluent([]), $response->fluent('missing_key'));
    }

    public function testSendRequestBodyAsJsonByDefault(): void
    {
        $body = '{"test":"phpunit"}';

        $fakeRequest = function (Request $request) use ($body): array {
            $this->assertSame($body, $request->body());
            $this->assertContains('application/json', $request->header('Content-Type'));

            return ['my' => 'response'];
        };

        $this->factory->fake($fakeRequest);

        $this->factory->withBody($body)->send('get', 'http://foo.com/api');
    }

    public function testSendRequestBodyWithManyAmpersands(): void
    {
        $body = str_repeat('A thousand &. ', 1000);

        $fakeRequest = function (Request $request) use ($body): array {
            $this->assertSame($body, $request->body());
            $this->assertContains('text/plain', $request->header('Content-Type'));

            return ['my' => 'response'];
        };

        $this->factory->fake($fakeRequest);

        $this->factory->withBody($body, 'text/plain')->send('post', 'http://foo.com/api');
    }

    public function testSendStreamRequestBody(): void
    {
        $string = 'Look at me, i am a stream!!';
        $resource = fopen('php://temp', 'w');
        fwrite($resource, $string);
        rewind($resource);
        $body = Utils::streamFor($resource);

        $fakeRequest = function (Request $request) use ($string): array {
            $this->assertSame($string, $request->body());
            $this->assertContains('text/plain', $request->header('Content-Type'));

            return ['my' => 'response'];
        };

        $this->factory->fake($fakeRequest);

        $this->factory->withBody($body, 'text/plain')->send('post', 'http://foo.com/api');
    }

    public function testUrlsCanBeStubbedByPath(): void
    {
        $this->factory->fake([
            'foo.com/*' => ['page' => 'foo'],
            'bar.com/*' => ['page' => 'bar'],
            '*' => ['page' => 'fallback'],
        ]);

        $fooResponse = $this->factory->post('http://foo.com/test');
        $barResponse = $this->factory->post('http://bar.com/test');
        $fallbackResponse = $this->factory->post('http://fallback.com/test');

        $this->assertSame('foo', $fooResponse['page']);
        $this->assertSame('bar', $barResponse['page']);
        $this->assertSame('fallback', $fallbackResponse['page']);

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'http://foo.com/test' &&
                   $request->hasHeader('Content-Type', 'application/json');
        });
    }

    public function testCanSendJsonData(): void
    {
        $this->factory->fake();

        $this->factory->withHeaders([
            'X-Test-Header' => 'foo',
            'X-Test-ArrayHeader' => ['bar', 'baz'],
        ])->post('http://foo.com/json', [
            'name' => 'Taylor',
        ]);

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'http://foo.com/json' &&
                   $request->hasHeader('Content-Type', 'application/json') &&
                   $request->hasHeader('X-Test-Header', 'foo') &&
                   $request->hasHeader('X-Test-ArrayHeader', ['bar', 'baz']) &&
                   $request['name'] === 'Taylor';
        });
    }

    public function testCanSendFormData(): void
    {
        $this->factory->fake();

        $this->factory->asForm()->post('http://foo.com/form', [
            'name' => 'Taylor',
            'title' => 'Laravel Developer',
        ]);

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'http://foo.com/form' &&
                   $request->hasHeader('Content-Type', 'application/x-www-form-urlencoded') &&
                   $request['name'] === 'Taylor';
        });
    }

    public function testCanSendJsonDataWithQueryMethod(): void
    {
        $this->factory->fake();

        $this->factory->query('http://foo.com/search', [
            'filter' => 'active',
        ]);

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'http://foo.com/search' &&
                   $request->method() === 'QUERY' &&
                   $request->hasHeader('Content-Type', 'application/json') &&
                   $request['filter'] === 'active';
        });
    }

    public function testCanSendFormDataWithQueryMethod(): void
    {
        $this->factory->fake();

        $this->factory->asForm()->query('http://foo.com/search', [
            'filter' => 'active',
        ]);

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'http://foo.com/search' &&
                   $request->method() === 'QUERY' &&
                   $request->hasHeader('Content-Type', 'application/x-www-form-urlencoded') &&
                   $request['filter'] === 'active';
        });
    }

    public function testQueryParametersNormalizeNonFiniteFloats(): void
    {
        $this->factory->fake();

        $this->factory->get('https://laravel.com/search', [
            'nan' => NAN,
            'inf' => INF,
            'negative_inf' => -INF,
            'nested' => ['value' => NAN],
        ]);

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'https://laravel.com/search?nan=NAN&inf=INF&negative_inf=-INF&nested%5Bvalue%5D=NAN';
        });
    }

    public function testFormParamsNormalizeNonFiniteFloats(): void
    {
        $this->factory->fake();

        $this->factory->asForm()->post('http://foo.com/form', [
            'nan' => NAN,
            'inf' => INF,
            'negative_inf' => -INF,
            'nested' => ['value' => NAN],
        ]);

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'http://foo.com/form'
                && $request->body() === 'nan=NAN&inf=INF&negative_inf=-INF&nested%5Bvalue%5D=NAN';
        });
    }

    #[DataProvider('methodsReceivingArrayableDataProvider')]
    public function testCanSendArrayableFormData(string $method): void
    {
        $this->factory->fake();

        $this->factory->asForm()->{$method}('http://foo.com/form', new Fluent([
            'name' => 'Taylor',
            'title' => 'Laravel Developer',
        ]));

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'http://foo.com/form' &&
                   $request->hasHeader('Content-Type', 'application/x-www-form-urlencoded') &&
                   $request['name'] === 'Taylor';
        });
    }

    #[DataProvider('methodsReceivingArrayableDataProvider')]
    public function testCanSendJsonSerializableData(string $method): void
    {
        $this->factory->fake();

        $this->factory->asJson()->{$method}('http://foo.com/form', new class implements JsonSerializable
        {
            public function jsonSerialize(): mixed
            {
                return [
                    'name' => 'Taylor',
                    'title' => 'Laravel Developer',
                ];
            }
        });

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'http://foo.com/form' &&
                $request->hasHeader('Content-Type', 'application/json') &&
                $request['name'] === 'Taylor';
        });
    }

    #[DataProvider('methodsReceivingArrayableDataProvider')]
    public function testPrefersJsonSerializableOverArrayableData(string $method): void
    {
        $this->factory->fake();

        $this->factory->asJson()->{$method}('http://foo.com/form', new class implements JsonSerializable, Arrayable
        {
            public function jsonSerialize(): mixed
            {
                return [
                    'attributes' => (object) [],
                ];
            }

            public function toArray(): array
            {
                return [
                    'attributes' => [],
                ];
            }
        });

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'http://foo.com/form' &&
                $request->hasHeader('Content-Type', 'application/json') &&
                $request->body() === '{"attributes":{}}';
        });
    }

    public function testCanSendJsonDataWithStringable(): void
    {
        $this->factory->fake();

        $this->factory->withHeaders([
            'X-Test-Header' => 'foo',
            'X-Test-ArrayHeader' => ['bar', 'baz'],
        ])->post('http://foo.com/json', [
            'name' => new Stringable('Taylor'),
        ]);

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'http://foo.com/json' &&
                   $request->hasHeader('Content-Type', 'application/json') &&
                   $request->hasHeader('X-Test-Header', 'foo') &&
                   $request->hasHeader('X-Test-ArrayHeader', ['bar', 'baz']) &&
                   $request['name'] === 'Taylor';
        });
    }

    public function testHeaderValuesAreSerialized(): void
    {
        $this->factory->fake();

        $this->factory->withHeaders([
            'X-Int' => 123,
            'X-Float' => 1.5,
            'X-Null' => null,
            'X-True' => true,
            'X-False' => false,
            'X-Nan' => NAN,
            'X-Inf' => INF,
            'X-Negative-Inf' => -INF,
            'X-Laravel-Stringable' => new Stringable('laravel stringable'),
            'X-Multiple' => ['first', 123, true, false, null, NAN, INF, -INF],
            'X-Empty' => [],
        ])->post('http://foo.com/json');

        $this->factory->assertSent(function (Request $request): bool {
            return $request->hasHeader('X-Int', '123')
                && $request->hasHeader('X-Float', '1.5')
                && $request->hasHeader('X-Null', '')
                && $request->hasHeader('X-True', '1')
                && $request->hasHeader('X-False', '')
                && $request->hasHeader('X-Nan', 'NAN')
                && $request->hasHeader('X-Inf', 'INF')
                && $request->hasHeader('X-Negative-Inf', '-INF')
                && $request->hasHeader('X-Laravel-Stringable', 'laravel stringable')
                && $request->hasHeader('X-Multiple', ['first', '123', '1', '', '', 'NAN', 'INF', '-INF'])
                && $request->hasHeader('X-Empty', '');
        });
    }

    #[DataProvider('invalidHeaderValuesProvider')]
    public function testInvalidHeaderValuesAreRejected($value): void
    {
        $this->factory->fake();

        $this->expectExceptionObject(new InvalidArgumentException('HTTP header values must be scalar, null, Laravel Stringable, or arrays of scalar, null, or Laravel Stringable values.'));

        $this->factory->withHeaders(['X-Test' => $value])->post('http://foo.com/json');
    }

    public function testHeaderValuesProvidedThroughOptionsAreSerialized(): void
    {
        $this->factory->fake();

        $this->factory->withOptions([
            'headers' => ['X-Test' => 123, 'X-Null' => null, 'X-Nan' => NAN],
        ])->post('http://foo.com/json');

        $this->factory->assertSent(function (Request $request): bool {
            return $request->hasHeader('X-Test', '123')
                && $request->hasHeader('X-Null', '')
                && $request->hasHeader('X-Nan', 'NAN');
        });
    }

    public function testRequestHeadersAreCheckedCaseInsensitively(): void
    {
        $this->factory->fake();

        $this->factory->withHeaders([
            'foo' => 'Bar',
        ])->post('http://foo.com/json');

        $this->factory->assertSent(function (Request $request): bool {
            return $request->hasHeader('Foo')
                && $request->hasHeader('Foo', 'Bar')
                && $request->header('Foo') === ['Bar'];
        });
    }

    public function testContentTypeHeadersAreCheckedCaseInsensitively(): void
    {
        $this->factory->fake();

        $this->factory->send('POST', 'http://foo.com/json', [
            'headers' => ['content-type' => 'application/json'],
            'body' => '{"name":"Taylor"}',
        ]);

        $this->factory->assertSent(function (Request $request): bool {
            return $request->hasHeader('Content-Type')
                && $request->header('Content-Type') === ['application/json']
                && $request->isJson();
        });
    }

    public function testCanSendFormDataWithStringable(): void
    {
        $this->factory->fake();

        $this->factory->asForm()->post('http://foo.com/form', [
            'name' => new Stringable('Taylor'),
            'title' => 'Laravel Developer',
        ]);

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'http://foo.com/form' &&
                   $request->hasHeader('Content-Type', 'application/x-www-form-urlencoded') &&
                   $request['name'] === 'Taylor';
        });
    }

    public function testCanSendFormDataWithStringableInArrays(): void
    {
        $this->factory->fake();

        $this->factory->asForm()->post('http://foo.com/form', [
            'posts' => [['title' => new Stringable('Taylor')]],
        ]);

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'http://foo.com/form' &&
                   $request->hasHeader('Content-Type', 'application/x-www-form-urlencoded') &&
                   $request['posts'][0]['title'] === 'Taylor';
        });
    }

    public function testRecordedCallsAreEmptiedWhenFakeIsCalled(): void
    {
        $this->factory->fake([
            'http://foo.com/*' => ['page' => 'foo'],
        ]);

        $this->factory->get('http://foo.com/test');

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'http://foo.com/test';
        });

        $this->factory->fake();

        $this->factory->assertNothingSent();
    }

    public function testSpecificRequestIsNotBeingSent(): void
    {
        $this->factory->fake();

        $this->factory->post('http://foo.com/form', [
            'name' => 'Taylor',
        ]);

        $this->factory->assertNotSent(function (Request $request): bool {
            return $request->url() === 'http://foo.com/form' &&
                $request['name'] === 'Peter';
        });
    }

    public function testNoRequestIsNotBeingSent(): void
    {
        $this->factory->fake();

        $this->factory->assertNothingSent();
    }

    public function testRequestCount(): void
    {
        $this->factory->fake();
        $this->factory->assertSentCount(0);

        $this->factory->post('http://foo.com/form', [
            'name' => 'Taylor',
        ]);

        $this->factory->assertSentCount(1);

        $this->factory->post('http://foo.com/form', [
            'name' => 'Jim',
        ]);

        $this->factory->assertSentCount(2);
    }

    public function testCanSendMultipartData(): void
    {
        $this->factory->fake();

        $this->factory->asMultipart()->post('http://foo.com/multipart', [
            [
                'name' => 'foo',
                'contents' => 'data',
                'headers' => ['X-Test-Header' => 'foo'],
            ],
        ]);

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'http://foo.com/multipart' &&
                   Str::startsWith($request->header('Content-Type')[0], 'multipart') &&
                   $request[0]['name'] === 'foo';
        });
    }

    public function testFilesCanBeAttached(): void
    {
        $this->factory->fake();

        $this->factory->attach('foo', 'data', 'file.txt', ['X-Test-Header' => 'foo'])
            ->post('http://foo.com/file');

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'http://foo.com/file' &&
                   Str::startsWith($request->header('Content-Type')[0], 'multipart') &&
                   $request[0]['name'] === 'foo' &&
                   $request->hasFile('foo', 'data', 'file.txt');
        });
    }

    public function testAttachPreservesEmptyContents(): void
    {
        $this->factory->fake();

        $this->factory->attach('file')->post('http://foo.com/file');

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'http://foo.com/file'
                && $request->isMultipart()
                && $request[0]['name'] === 'file'
                && array_key_exists('contents', $request[0])
                && $request[0]['contents'] === '';
        });
    }

    public function testAttachPreservesFalseyStringContentsAndName(): void
    {
        $this->factory->fake();

        $this->factory->attach('0', '0')->post('http://foo.com/file');

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'http://foo.com/file'
                && $request->isMultipart()
                && $request[0]['name'] === '0'
                && $request[0]['contents'] === '0';
        });
    }

    public function testAttachHeaderValuesAreSerialized(): void
    {
        $this->factory->fake();

        $this->factory->attach('file', 'data', 'file.txt', ['X-Part' => 123, 'X-Null' => null, 'X-Nan' => NAN])->post('http://foo.com/file');

        $this->factory->assertSent(function (Request $request): bool {
            return $request[0]['headers']['X-Part'] === '123'
                && $request[0]['headers']['X-Null'] === ''
                && $request[0]['headers']['X-Nan'] === 'NAN';
        });
    }

    public function testMultipartHeaderValuesAreSerialized(): void
    {
        $this->factory->fake();

        $this->factory->asMultipart()->post('http://foo.com/multipart', [
            [
                'name' => 'file',
                'contents' => 'data',
                'headers' => [
                    'X-Part' => 123,
                    'X-Null' => null,
                    'X-Nan' => NAN,
                    'X-Inf' => INF,
                    'X-Negative-Inf' => -INF,
                    'X-Empty' => [],
                    'X-Laravel-Stringable' => new Stringable('laravel stringable'),
                ],
            ],
        ]);

        $this->factory->assertSent(function (Request $request): bool {
            return $request[0]['headers']['X-Part'] === '123'
                && $request[0]['headers']['X-Null'] === ''
                && $request[0]['headers']['X-Nan'] === 'NAN'
                && $request[0]['headers']['X-Inf'] === 'INF'
                && $request[0]['headers']['X-Negative-Inf'] === '-INF'
                && $request[0]['headers']['X-Empty'] === ''
                && $request[0]['headers']['X-Laravel-Stringable'] === 'laravel stringable';
        });
    }

    #[DataProvider('invalidMultipartHeaderValuesProvider')]
    public function testInvalidMultipartHeaderValuesAreRejected($value): void
    {
        $this->factory->fake();

        $this->expectExceptionObject(new InvalidArgumentException('Multipart header values must be scalar, null, or Laravel Stringable.'));

        $this->factory->asMultipart()->post('http://foo.com/multipart', [
            [
                'name' => 'file',
                'contents' => 'data',
                'headers' => ['X-Part' => $value],
            ],
        ]);
    }

    public function testCanSendMultipartDataWithSimplifiedParameters(): void
    {
        $this->factory->fake();

        $this->factory->asMultipart()->post('http://foo.com/multipart', [
            'foo' => 'bar',
        ]);

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'http://foo.com/multipart' &&
                Str::startsWith($request->header('Content-Type')[0], 'multipart') &&
                $request[0]['name'] === 'foo' &&
                $request[0]['contents'] === 'bar';
        });
    }

    public function testCanSendMultipartDataWithBothSimplifiedAndExtendedParameters(): void
    {
        $this->factory->fake();

        $this->factory->asMultipart()->post('http://foo.com/multipart', [
            'foo' => 'bar',
            [
                'name' => 'foobar',
                'contents' => 'data',
                'headers' => ['X-Test-Header' => 'foo'],
            ],
        ]);

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'http://foo.com/multipart' &&
                Str::startsWith($request->header('Content-Type')[0], 'multipart') &&
                $request[0]['name'] === 'foo' &&
                $request[0]['contents'] === 'bar' &&
                $request[1]['name'] === 'foobar' &&
                $request[1]['contents'] === 'data' &&
                $request[1]['headers']['X-Test-Header'] === 'foo';
        });
    }

    public function testCanSendMultipartDataWithArrayValues(): void
    {
        $this->factory->fake();

        $this->factory->asMultipart()->post('http://foo.com/multipart', [
            'name' => 'Steve',
            'roles' => ['Network Administrator', 'Janitor'],
        ]);

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'http://foo.com/multipart' &&
                Str::startsWith($request->header('Content-Type')[0], 'multipart') &&
                $request[0]['name'] === 'name' &&
                $request[0]['contents'] === 'Steve' &&
                $request[1]['name'] === 'roles' &&
                $request[1]['contents'] === ['Network Administrator', 'Janitor'];
        });
    }

    public function testMultipartContentsNormalizeNonFiniteFloats(): void
    {
        $this->factory->fake();

        $this->factory->asMultipart()->post('http://foo.com/multipart', [
            'nan' => NAN,
            'inf' => INF,
            'negative_inf' => -INF,
            'nested' => ['value' => NAN],
        ]);

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'http://foo.com/multipart'
                && $request->isMultipart()
                && $request[0]['contents'] === 'NAN'
                && $request[1]['contents'] === 'INF'
                && $request[2]['contents'] === '-INF'
                && $request[3]['contents'] === ['value' => 'NAN'];
        });
    }

    public function testCanSendMultipartDataWithFileAndArrayValues(): void
    {
        $this->factory->fake();

        $this->factory
            ->attach('attachment', 'photo_content', 'photo.jpg', ['Content-Type' => 'image/jpeg'])
            ->post('http://foo.com/multipart', [
                'name' => 'Steve',
                'roles' => ['Network Administrator', 'Janitor'],
            ]);

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'http://foo.com/multipart' &&
                Str::startsWith($request->header('Content-Type')[0], 'multipart') &&
                $request[0]['name'] === 'name' &&
                $request[0]['contents'] === 'Steve' &&
                $request[1]['name'] === 'roles' &&
                $request[1]['contents'] === ['Network Administrator', 'Janitor'] &&
                $request[2]['name'] === 'attachment' &&
                $request[2]['contents'] === 'photo_content' &&
                $request[2]['filename'] === 'photo.jpg';
        });
    }

    public function testItCanSendToken(): void
    {
        $this->factory->fake();

        $this->factory->withToken('token')->post('http://foo.com/json');

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'http://foo.com/json' &&
                $request->hasHeader('Authorization', 'Bearer token');
        });
    }

    public function testItCanSendUserAgent(): void
    {
        $this->factory->fake();

        $this->factory->withUserAgent('Laravel')->post('http://foo.com/json');

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'http://foo.com/json' &&
                $request->hasHeader('User-Agent', 'Laravel');
        });
    }

    public function testItOnlySendsOneUserAgentHeader(): void
    {
        $this->factory->fake();

        $this->factory->withUserAgent('Laravel')
            ->withUserAgent('FooBar')
            ->post('http://foo.com/json');

        $this->factory->assertSent(function (Request $request): bool {
            $userAgent = $request->header('User-Agent');

            return $request->url() === 'http://foo.com/json' &&
                count($userAgent) === 1 &&
                $userAgent[0] === 'FooBar';
        });
    }

    public function testSequenceBuilder(): void
    {
        $this->factory->fake([
            '*' => $this->factory->sequence()
                ->push('Ok', 201)
                ->push(['fact' => 'Cats are great!'])
                ->pushFile(__DIR__.'/Fixtures/test.txt')
                ->pushStatus(403),
        ]);

        $response = $this->factory->get('https://example.com');
        $this->assertSame('Ok', $response->body());
        $this->assertSame(201, $response->status());

        $response = $this->factory->get('https://example.com');
        $this->assertSame(['fact' => 'Cats are great!'], $response->json());
        $this->assertSame('application/json', $response->header('Content-Type'));
        $this->assertSame(200, $response->status());

        $response = $this->factory->get('https://example.com');
        $this->assertSame(
            "This is a story about something that happened long ago when your grandfather was a child.\n",
            str_replace("\r\n", "\n", $response->body())
        );
        $this->assertSame(200, $response->status());

        $response = $this->factory->get('https://example.com');
        $this->assertSame('', $response->body());
        $this->assertSame(403, $response->status());

        $this->expectException(OutOfBoundsException::class);

        // The sequence is empty, it should throw an exception.
        $this->factory->get('https://example.com');
    }

    public function testSequenceBuilderCanKeepGoingWhenEmpty(): void
    {
        $this->factory->fake([
            '*' => $this->factory->sequence()
                ->dontFailWhenEmpty()
                ->push('Ok'),
        ]);

        $response = $this->factory->get('https://laravel.com');
        $this->assertSame('Ok', $response->body());

        // The sequence is empty, but it should not fail.
        $this->factory->get('https://laravel.com');
    }

    public function testAssertSequencesAreEmpty(): void
    {
        $this->factory->fake([
            '*' => $this->factory->sequence()
                ->push('1')
                ->push('2'),
        ]);

        $this->factory->get('https://example.com');
        $this->factory->get('https://example.com');

        $this->factory->assertSequencesAreEmpty();
    }

    public function testFakeSequence(): void
    {
        $this->factory->fakeSequence()
            ->pushStatus(201)
            ->pushStatus(301);

        $this->assertSame(201, $this->factory->get('https://example.com')->status());
        $this->assertSame(301, $this->factory->get('https://example.com')->status());
    }

    public function testWithCookies(): void
    {
        $this->factory->fakeSequence()->pushStatus(200);

        $response = $this->factory->withCookies(
            ['foo' => 'bar'], 'https://laravel.com'
        )->get('https://laravel.com');

        $this->assertCount(1, $response->cookies()->toArray());

        $responseCookie = $response->cookies()->toArray()[0];

        $this->assertSame('foo', $responseCookie['Name']);
        $this->assertSame('bar', $responseCookie['Value']);
        $this->assertSame('https://laravel.com', $responseCookie['Domain']);
    }

    public function testWithQueryParameters(): void
    {
        $this->factory->fake();

        $this->factory->withQueryParameters(
            ['foo' => 'bar']
        )->get('https://laravel.com');

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'https://laravel.com?foo=bar';
        });
    }

    public function testWithArrayQueryParameters(): void
    {
        $this->factory->fake();

        $this->factory->withQueryParameters(
            ['foo' => ['bar', 'baz']],
        )->get('https://laravel.com');

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'https://laravel.com?foo%5B0%5D=bar&foo%5B1%5D=baz';
        });
    }

    public function testWithQueryParametersAllowsAddingMoreOnRequest(): void
    {
        $this->factory->fake();

        $this->factory->withQueryParameters(
            ['foo' => 'bar']
        )->get('https://laravel.com', [
            'baz' => 'qux',
        ]);

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'https://laravel.com?foo=bar&baz=qux';
        });
    }

    public function testWithQueryParametersAllowsOverridingParameterOnRequest(): void
    {
        $this->factory->fake();

        $this->factory->withQueryParameters([
            'foo' => 'bar',
            'baz' => 'baz',
        ])->get('https://laravel.com', [
            // Override the previously set value
            'baz' => 'qux',
        ]);

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'https://laravel.com?foo=bar&baz=qux';
        });
    }

    public function testWithStringableQueryParameters(): void
    {
        $this->factory->fake();

        $this->factory->withQueryParameters(
            ['foo' => new Stringable('bar')]
        )->get('https://laravel.com');

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'https://laravel.com?foo=bar';
        });
    }

    public function testWithArrayStringableQueryParameters(): void
    {
        $this->factory->fake();

        $this->factory->withQueryParameters(
            ['foo' => ['bar', new Stringable('baz')]],
        )->get('https://laravel.com');

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'https://laravel.com?foo%5B0%5D=bar&foo%5B1%5D=baz';
        });
    }

    public function testGetWithArrayQueryParam(): void
    {
        $this->factory->fake();

        $this->factory->get('http://foo.com/get', ['foo' => 'bar']);

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'http://foo.com/get?foo=bar'
                && $request['foo'] === 'bar';
        });
    }

    public function testGetWithArrayableQueryParam(): void
    {
        $this->factory->fake();

        $this->factory->get('http://foo.com/get', new Fluent(['foo' => 'bar']));

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'http://foo.com/get?foo=bar'
                && $request['foo'] === 'bar';
        });
    }

    public function testGetWithStringQueryParam(): void
    {
        $this->factory->fake();

        $this->factory->get('http://foo.com/get', 'foo=bar');

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'http://foo.com/get?foo=bar'
                && $request['foo'] === 'bar';
        });
    }

    public function testRequestUriMethod(): void
    {
        $this->factory->fake();

        $this->factory->get('http://foo.com/get?foo=bar&page=1');

        $this->factory->assertSent(function (Request $request): bool {
            return $request->uri() instanceof Uri
                && (string) $request->uri() === 'http://foo.com/get?foo=bar&page=1';
        });
    }

    public function testGetWithQuery(): void
    {
        $this->factory->fake();

        $this->factory->get('http://foo.com/get?foo=bar&page=1');

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'http://foo.com/get?foo=bar&page=1'
                && $request['foo'] === 'bar'
                && $request['page'] === '1';
        });
    }

    public function testGetWithQueryWontEncode(): void
    {
        $this->factory->fake();

        $this->factory->get('http://foo.com/get?foo;bar;1;5;10&page=1');

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'http://foo.com/get?foo;bar;1;5;10&page=1'
                && ! isset($request['foo'])
                && ! isset($request['bar'])
                && $request['page'] === '1';
        });
    }

    public function testGetWithArrayQueryParamOverwrites(): void
    {
        $this->factory->fake();

        $this->factory->get('http://foo.com/get?foo=bar&page=1', ['hello' => 'world']);

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'http://foo.com/get?hello=world'
                && $request['hello'] === 'world';
        });
    }

    public function testGetWithArrayQueryParamEncodes(): void
    {
        $this->factory->fake();

        $this->factory->get('http://foo.com/get', ['foo;bar; space test' => 'laravel']);

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'http://foo.com/get?foo%3Bbar%3B%20space%20test=laravel'
                && $request['foo;bar; space test'] === 'laravel';
        });
    }

    public function testWithBaseUrl(): void
    {
        $this->factory->fake();

        $this->factory->baseUrl('http://foo.com/')->get('get');

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'http://foo.com/get';
        });

        $this->factory->fake();

        $this->factory->baseUrl('http://foo.com/')->get('http://bar.com/get');

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'http://bar.com/get';
        });
    }

    public function testCanConfirmManyHeaders(): void
    {
        $this->factory->fake();

        $this->factory->withHeaders([
            'X-Test-Header' => 'foo',
            'X-Test-ArrayHeader' => ['bar', 'baz'],
        ])->post('http://foo.com/json');

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'http://foo.com/json' &&
                   $request->hasHeaders([
                       'X-Test-Header' => 'foo',
                       'X-Test-ArrayHeader' => ['bar', 'baz'],
                   ]);
        });
    }

    public function testCanConfirmManyHeadersUsingAString(): void
    {
        $this->factory->fake();

        $this->factory->withHeaders([
            'X-Test-Header' => 'foo',
            'X-Test-ArrayHeader' => ['bar', 'baz'],
        ])->post('http://foo.com/json');

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'http://foo.com/json' &&
                   $request->hasHeaders('X-Test-Header');
        });
    }

    public function testItMergesMultipleHeaders(): void
    {
        $this->factory->fake();

        $this->factory->withHeaders([
            'X-Test-Header' => 'foo',
        ])->withHeaders([
            'X-Test-Header' => 'bar',
        ])->withHeaders([
            'X-Test-Header' => ['baz', 'qux'],
        ])->post('http://foo.com/json');

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'http://foo.com/json' &&
                   $request->hasHeaders(['X-Test-Header' => ['foo', 'bar', 'baz', 'qux']]);
        });
    }

    public function testItCanReplaceHeaders(): void
    {
        $this->factory->fake();

        $this->factory->withHeaders([
            'X-Test-Header' => 'foo',
        ])->replaceHeaders([
            'X-Test-Header' => 'baz',
        ])->post('http://foo.com/json');

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'http://foo.com/json' &&
                   $request->hasHeaders(['X-Test-Header' => ['baz']]);
        });
    }

    public function testItCanReplaceHeadersWhenNoHeadersYetSet(): void
    {
        $this->factory->fake();

        $this->factory->replaceHeaders([
            'X-Test-Header' => 'baz',
        ])->post('http://foo.com/json');

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'http://foo.com/json' &&
                   $request->hasHeaders(['X-Test-Header' => ['baz']]);
        });
    }

    public function testCanConfirmSingleStringHeader(): void
    {
        $this->factory->fake();

        $this->factory->withHeader('X-Test-Header', 'foo')->post('http://foo.com/json');

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'http://foo.com/json' &&
                $request->hasHeaders([
                    'X-Test-Header' => 'foo',
                ]);
        });
    }

    public function testCanConfirmSingleArrayHeader(): void
    {
        $this->factory->fake();

        $this->factory->withHeader('X-Test-ArrayHeader', ['bar', 'baz'])->post('http://foo.com/json');

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'http://foo.com/json' &&
                $request->hasHeaders([
                    'X-Test-ArrayHeader' => ['bar', 'baz'],
                ]);
        });
    }

    public function testExceptionAccessorOnSuccess(): void
    {
        $resp = new Response(new Psr7Response());

        $this->assertNull($resp->toException());
    }

    public function testExceptionAccessorOnFailure(): void
    {
        $error = [
            'error' => [
                'code' => 403,
                'message' => 'The Request can not be completed',
            ],
        ];
        $response = new Psr7Response(403, [], json_encode($error));
        $resp = new Response($response);

        $this->assertInstanceOf(RequestException::class, $resp->toException());
    }

    public function testRequestExceptionSummary(): never
    {
        $this->expectException(RequestException::class);
        $this->expectExceptionMessage('{"error":{"code":403,"message":"The Request can not be completed"}}');

        $error = [
            'error' => [
                'code' => 403,
                'message' => 'The Request can not be completed',
            ],
        ];

        $response = new Psr7Response(403, [], json_encode($error));

        throw tap(new RequestException(new Response($response)), fn ($exception) => $exception->report());
    }

    public function testRequestExceptionTruncatedSummary(): never
    {
        $this->expectException(RequestException::class);
        $this->expectExceptionMessage('{"error":{"code":403,"message":"The Request can not be completed because quota limit was exceeded. Please, check our sup (truncated...)');

        $error = [
            'error' => [
                'code' => 403,
                'message' => 'The Request can not be completed because quota limit was exceeded. Please, check our support team to increase your limit',
            ],
        ];
        $response = new Psr7Response(403, [], json_encode($error));

        throw tap(new RequestException(new Response($response)), fn ($exception) => $exception->report());
    }

    public function testRequestExceptionWithoutTruncatedSummary(): never
    {
        RequestException::dontTruncate();

        $this->expectException(RequestException::class);
        $this->expectExceptionMessage('{"error":{"code":403,"message":"The Request can not be completed because quota limit was exceeded. Please, check our support team to increase your limit');

        $error = [
            'error' => [
                'code' => 403,
                'message' => 'The Request can not be completed because quota limit was exceeded. Please, check our support team to increase your limit',
            ],
        ];
        $response = new Psr7Response(403, [], json_encode($error));

        throw tap(new RequestException(new Response($response)), fn ($exception) => $exception->report());
    }

    public function testRequestExceptionWithCustomTruncatedSummary(): never
    {
        RequestException::truncateAt(60);

        $this->expectException(RequestException::class);
        $this->expectExceptionMessage('{"error":{"code":403,"message":"The Request can not be compl (truncated...)');

        $error = [
            'error' => [
                'code' => 403,
                'message' => 'The Request can not be completed because quota limit was exceeded. Please, check our support team to increase your limit',
            ],
        ];
        $response = new Psr7Response(403, [], json_encode($error));

        throw tap(new RequestException(new Response($response)), fn ($exception) => $exception->report());
    }

    public function testRequestLevelTruncationLevelOnRequestException(): void
    {
        RequestException::truncateAt(60);

        $this->factory->fake([
            '*' => $this->factory::response(['error'], 403),
        ]);

        $exception = null;
        try {
            $this->factory->throw()->truncateExceptionsAt(3)->get('http://foo.com/json');
        } catch (RequestException $e) {
            $exception = $e;
        }

        // Ensure the exception message is truncated according to the request level truncation setting.
        $this->assertSame("HTTP request returned status code 403:\n[\"e (truncated...)\n", $exception->getMessage());

        $exception->report();

        // Ensure that the truncation level is not changed when reporting the exception.
        $this->assertSame("HTTP request returned status code 403:\n[\"e (truncated...)\n", $exception->getMessage());

        $this->assertEquals(60, RequestException::$truncateAt);
    }

    public function testNoTruncationOnRequestLevel(): void
    {
        RequestException::truncateAt(60);

        $this->factory->fake([
            '*' => $this->factory::response(['error'], 403),
        ]);

        $exception = null;

        try {
            $this->factory->throw()->dontTruncateExceptions()->get('http://foo.com/json');
        } catch (RequestException $e) {
            $exception = $e;
        }

        $exception->report();

        $this->assertSame("HTTP request returned status code 403:\nHTTP/1.1 403 Forbidden\r\nContent-Type: application/json\r\n\r\n[\"error\"]\n", $exception->getMessage());

        $this->assertEquals(60, RequestException::$truncateAt);
    }

    public function testRequestExceptionDoesNotTruncateButRequestDoes(): void
    {
        RequestException::dontTruncate();

        $this->factory->fake([
            '*' => $this->factory::response(['error'], 403),
        ]);

        $exception = null;
        try {
            $this->factory->throw()->truncateExceptionsAt(3)->get('http://foo.com/json');
        } catch (RequestException $e) {
            $exception = $e;
        }

        $exception->report();

        $this->assertSame("HTTP request returned status code 403:\n[\"e (truncated...)\n", $exception->getMessage());

        $this->assertFalse(RequestException::$truncateAt);
    }

    public function testAsyncRequestExceptionsRespectRequestTruncation(): void
    {
        RequestException::dontTruncate();
        $this->factory->fake([
            '*' => $this->factory::response(['error'], 403),
        ]);

        $exception = $this->factory->async()->throw()->truncateExceptionsAt(4)->get('http://foo.com/json')->wait();

        $exception->report();

        $this->assertInstanceOf(RequestException::class, $exception);
        $this->assertSame("HTTP request returned status code 403:\n[\"er (truncated...)\n", $exception->getMessage());
        $this->assertFalse(RequestException::$truncateAt);
    }

    public function testRequestExceptionEmptyBody(): never
    {
        $this->expectException(RequestException::class);
        $this->expectExceptionMessageMatches('/HTTP request returned status code 403$/');

        $response = new Psr7Response(403);

        throw new RequestException(new Response($response));
    }

    public function testReportingExceptionTwiceDoesNotIncludeSummaryTwice(): void
    {
        RequestException::dontTruncate();

        $error = [
            'error' => [
                'code' => 403,
                'message' => 'The Request can not be completed',
            ],
        ];

        $response = new Psr7Response(403, [], json_encode($error));

        $exception = new RequestException(new Response($response));
        $exception->report();
        $exception->report();

        $this->assertEquals(1, substr_count($exception->getMessage(), '{"error":{"code":403,"message":"The Request can not be completed"}}'));
    }

    #[TestWith([false])]
    #[TestWith([120])]
    public function testStreamingResponseExceptionMessageIsNotSummarizedWhenBodyIsNotSeekable(int|false $truncateAt): void
    {
        RequestException::$truncateAt = $truncateAt;

        $this->factory->fake([
            '*' => Create::promiseFor(
                new Psr7Response(
                    400,
                    ['Content-Type' => 'application/json'],
                    new NoSeekStream(Utils::streamFor(json_encode(['hello' => 'world'])))
                )
            ),
        ]);

        $throwCallbackCalled = false;

        try {
            $this->factory
                ->withOptions(['stream' => true])
                ->throw(function (Response $response, RequestException $exception) use (&$throwCallbackCalled): void {
                    $throwCallbackCalled = true;

                    $this->assertNotNull($response->json());
                    $this->assertSame('HTTP request returned status code 400', $exception->getMessage());
                })
                ->get('http://example.com');

            $this->fail('RequestException was not thrown.');
        } catch (RequestException $exception) {
            $this->assertSame('HTTP request returned status code 400', $exception->getMessage());
        }

        $this->assertTrue($throwCallbackCalled);
    }

    public function testOnErrorDoesntCallClosureOnInformational(): void
    {
        $status = 0;
        $client = $this->factory->fake([
            'laravel.com' => $this->factory::response('', 101),
        ]);

        $response = $client->get('laravel.com')
            ->onError(function ($response) use (&$status): void {
                $status = $response->status();
            });

        $this->assertSame(0, $status);
        $this->assertSame(101, $response->status());
    }

    public function testOnErrorDoesntCallClosureOnSuccess(): void
    {
        $status = 0;
        $client = $this->factory->fake([
            'laravel.com' => $this->factory::response('', 201),
        ]);

        $response = $client->get('laravel.com')
            ->onError(function ($response) use (&$status): void {
                $status = $response->status();
            });

        $this->assertSame(0, $status);
        $this->assertSame(201, $response->status());
    }

    public function testOnErrorDoesntCallClosureOnRedirection(): void
    {
        $status = 0;
        $client = $this->factory->fake([
            'laravel.com' => $this->factory::response('', 301),
        ]);

        $response = $client->get('laravel.com')
            ->onError(function ($response) use (&$status): void {
                $status = $response->status();
            });

        $this->assertSame(0, $status);
        $this->assertSame(301, $response->status());
    }

    public function testOnErrorCallsClosureOnClientError(): void
    {
        $status = 0;
        $client = $this->factory->fake([
            'laravel.com' => $this->factory::response('', 401),
        ]);

        $response = $client->get('laravel.com')
            ->onError(function ($response) use (&$status): void {
                $status = $response->status();
            });

        $this->assertSame(401, $status);
        $this->assertSame(401, $response->status());
    }

    public function testOnErrorCallsClosureOnServerError(): void
    {
        $status = 0;
        $client = $this->factory->fake([
            'laravel.com' => $this->factory::response('', 501),
        ]);

        $response = $client->get('laravel.com')
            ->onError(function ($response) use (&$status): void {
                $status = $response->status();
            });

        $this->assertSame(501, $status);
        $this->assertSame(501, $response->status());
    }

    public function testSinkToFile(): void
    {
        $this->factory->fakeSequence()->push('abc123');

        $destination = __DIR__.'/Fixtures/sunk.txt';

        if (file_exists($destination)) {
            unlink($destination);
        }

        $this->factory->withOptions(['sink' => $destination])->get('https://example.com');

        $this->assertFileExists($destination);
        $this->assertSame('abc123', file_get_contents($destination));

        unlink($destination);
    }

    public function testSinkToResource(): void
    {
        $this->factory->fakeSequence()->push('abc123');

        $resource = fopen('php://temp', 'w');

        $this->factory->sink($resource)->get('https://example.com');

        $this->assertSame(0, ftell($resource));
        $this->assertSame('abc123', stream_get_contents($resource));
    }

    public function testSinkWhenStubbedByPath(): void
    {
        $this->factory->fake([
            'foo.com/*' => ['page' => 'foo'],
        ]);

        $resource = fopen('php://temp', 'w');

        $this->factory->sink($resource)->get('http://foo.com/test');

        $this->assertSame(json_encode(['page' => 'foo']), stream_get_contents($resource));
    }

    public function testCanAssertAgainstOrderOfHttpRequestsWithUrlStrings(): void
    {
        $this->factory->fake();

        $exampleUrls = [
            'http://example.com/1',
            'http://example.com/2',
            'http://example.com/3',
        ];

        foreach ($exampleUrls as $url) {
            $this->factory->get($url);
        }

        $this->factory->assertSentInOrder($exampleUrls);
    }

    public function testAssertionsSentOutOfOrderThrowAssertionFailed(): void
    {
        $this->factory->fake();

        $exampleUrls = [
            'http://example.com/1',
            'http://example.com/2',
            'http://example.com/3',
        ];

        $this->factory->get($exampleUrls[0]);
        $this->factory->get($exampleUrls[2]);
        $this->factory->get($exampleUrls[1]);

        $this->expectException(AssertionFailedError::class);

        $this->factory->assertSentInOrder($exampleUrls);
    }

    public function testWrongNumberOfRequestsThrowAssertionFailed(): void
    {
        $this->factory->fake();

        $exampleUrls = [
            'http://example.com/1',
            'http://example.com/2',
            'http://example.com/3',
        ];

        $this->factory->get($exampleUrls[0]);
        $this->factory->get($exampleUrls[1]);

        $this->expectException(AssertionFailedError::class);

        $this->factory->assertSentInOrder($exampleUrls);
    }

    public function testCanAssertAgainstOrderOfHttpRequestsWithCallables(): void
    {
        $this->factory->fake();

        $exampleUrls = [
            function ($request): bool {
                return $request->url() === 'http://example.com/1';
            },
            function ($request): bool {
                return $request->url() === 'http://example.com/2';
            },
            function ($request): bool {
                return $request->url() === 'http://example.com/3';
            },
        ];

        $this->factory->get('http://example.com/1');
        $this->factory->get('http://example.com/2');
        $this->factory->get('http://example.com/3');

        $this->factory->assertSentInOrder($exampleUrls);
    }

    public function testCanAssertAgainstOrderOfHttpRequestsWithCallablesAndHeaders(): void
    {
        $this->factory->fake();

        $executionOrder = [
            function (Request $request): bool {
                return $request->url() === 'http://foo.com/json' &&
                       $request->hasHeader('Content-Type', 'application/json') &&
                       $request->hasHeader('X-Test-Header', 'foo') &&
                       $request->hasHeader('X-Test-ArrayHeader', ['bar', 'baz']) &&
                       $request['name'] === 'Taylor';
            },
            function (Request $request): bool {
                return $request->url() === 'http://bar.com/json' &&
                       $request->hasHeader('Content-Type', 'application/json') &&
                       $request->hasHeader('X-Test-Header', 'bar') &&
                       $request->hasHeader('X-Test-ArrayHeader', ['bar', 'baz']) &&
                       $request['name'] === 'Taylor';
            },
        ];

        $this->factory->withHeaders([
            'X-Test-Header' => 'foo',
            'X-Test-ArrayHeader' => ['bar', 'baz'],
        ])->post('http://foo.com/json', [
            'name' => 'Taylor',
        ]);

        $this->factory->withHeaders([
            'X-Test-Header' => 'bar',
            'X-Test-ArrayHeader' => ['bar', 'baz'],
        ])->post('http://bar.com/json', [
            'name' => 'Taylor',
        ]);

        $this->factory->assertSentInOrder($executionOrder);
    }

    public function testCanAssertAgainstOrderOfHttpRequestsWithCallablesAndHeadersFailsCorrectly(): void
    {
        $this->factory->fake();

        $executionOrder = [
            function (Request $request): bool {
                return $request->url() === 'http://bar.com/json' &&
                       $request->hasHeader('Content-Type', 'application/json') &&
                       $request->hasHeader('X-Test-Header', 'bar') &&
                       $request->hasHeader('X-Test-ArrayHeader', ['bar', 'baz']) &&
                       $request['name'] === 'Taylor';
            },
            function (Request $request): bool {
                return $request->url() === 'http://foo.com/json' &&
                       $request->hasHeader('Content-Type', 'application/json') &&
                       $request->hasHeader('X-Test-Header', 'foo') &&
                       $request->hasHeader('X-Test-ArrayHeader', ['bar', 'baz']) &&
                       $request['name'] === 'Taylor';
            },
        ];

        $this->factory->withHeaders([
            'X-Test-Header' => 'foo',
            'X-Test-ArrayHeader' => ['bar', 'baz'],
        ])->post('http://foo.com/json', [
            'name' => 'Taylor',
        ]);

        $this->factory->withHeaders([
            'X-Test-Header' => 'bar',
            'X-Test-ArrayHeader' => ['bar', 'baz'],
        ])->post('http://bar.com/json', [
            'name' => 'Taylor',
        ]);

        $this->expectException(AssertionFailedError::class);

        $this->factory->assertSentInOrder($executionOrder);
    }

    public function testCanDump(): void
    {
        $dumped = [];

        VarDumper::setHandler(function ($value) use (&$dumped): void {
            $dumped[] = $value;
        });

        $this->factory->fake()->dump(1, 2, 3)->withOptions(['delay' => 1000])->get('http://foo.com');

        $this->assertSame(1, $dumped[0]);
        $this->assertSame(2, $dumped[1]);
        $this->assertSame(3, $dumped[2]);
        $this->assertInstanceOf(Request::class, $dumped[3]);
        $this->assertSame(1000, $dumped[4]['delay']);

        VarDumper::setHandler(null);
    }

    public function testResponseCanDump(): void
    {
        $dumped = [];

        VarDumper::setHandler(function ($value) use (&$dumped): void {
            $dumped[] = $value;
        });

        $this->factory->fake([
            '200.com' => $this->factory::response('hello', 200),
        ]);

        $this->factory->get('http://200.com')->dump();

        $this->assertSame('"GET http://200.com" 200', $dumped[0]);
        $this->assertSame('hello', $dumped[1]);

        VarDumper::setHandler(null);
    }

    public function testResponseCanDumpWithKey(): void
    {
        $dumped = [];

        VarDumper::setHandler(function ($value) use (&$dumped): void {
            $dumped[] = $value;
        });

        $this->factory->fake([
            '200.com' => $this->factory::response(['hello' => 'world'], 200),
        ]);

        $this->factory->get('http://200.com')->dump('hello');

        $this->assertSame('"GET http://200.com" 200', $dumped[0]);
        $this->assertSame('world', $dumped[1]);

        VarDumper::setHandler(null);
    }

    public function testResponseCanDumpHeaders(): void
    {
        $dumped = [];

        VarDumper::setHandler(function ($value) use (&$dumped): void {
            $dumped[] = $value;
        });

        $this->factory->fake([
            '200.com' => $this->factory::response('hello', 200, ['hello' => 'world']),
        ]);

        $this->factory->get('http://200.com')->dumpHeaders();

        $this->assertSame(['hello' => ['world']], $dumped[0]);

        VarDumper::setHandler(null);
    }

    public function testResponseSequenceIsMacroable(): void
    {
        ResponseSequence::macro('customMethod', function (): string {
            return 'yes!';
        });

        $this->assertSame('yes!', $this->factory->fakeSequence()->customMethod());
    }

    public function testRequestsCanBeAsync(): void
    {
        $request = new PendingRequest($this->factory);

        $promise = $request->async()->get('http://foo.com');

        $this->assertInstanceOf(PromiseInterface::class, $promise);

        $this->assertSame($promise, $request->getPromise());
    }

    public function testClientCanBeSet(): void
    {
        $client = $this->factory->buildClient();

        $request = new PendingRequest($this->factory);

        $this->assertNotSame($client, $request->buildClient());

        $request->setClient($client);

        $this->assertSame($client, $request->buildClient());
    }

    public function testClientCanBeUsedExternally(): void
    {
        $this->factory->fake([
            '200.com' => $this->factory::response('hello', 200),
        ]);

        $apiClient = new readonly class($this->factory->buildClient())
        {
            public function __construct(
                private GuzzleClient $client,
            ) {
            }

            public function sendGetRequest()
            {
                return $this->client->sendRequest(new GuzzleRequest('GET', '200.com'));
            }
        };

        $response = $apiClient->sendGetRequest();
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('hello', $response->getBody()->getContents());
    }

    public function testRequestsCanReplaceOptions(): void
    {
        $request = new PendingRequest($this->factory);

        $request = $request->withOptions(['http_errors' => true, 'connect_timeout' => 10]);

        $this->assertSame(['connect_timeout' => 10, 'crypto_method' => 33, 'http_errors' => true, 'timeout' => 30], $request->getOptions());

        $request = $request->withOptions(['connect_timeout' => 20]);

        $this->assertSame(['connect_timeout' => 20, 'crypto_method' => 33, 'http_errors' => true, 'timeout' => 30], $request->getOptions());
    }

    public function testGlobalConfigurationCanBeDisabledForRequestsCreatedWithinCallback(): void
    {
        $this->factory->fake();
        $this->factory->globalOptions(['force_ip_resolve' => 'v4']);
        $this->factory->globalRequestMiddleware(fn ($request) => $request->withHeader('X-Global', 'Foo'));

        $request = $this->factory->withoutGlobalConfiguration(fn () => $this->factory->createPendingRequest());
        $request->get('http://laravel.com/agent');

        $this->factory->createPendingRequest()->get('http://laravel.com/global');

        $this->assertArrayNotHasKey('force_ip_resolve', $request->getOptions());
        $this->factory->assertSent(fn (Request $request): bool => $request->url() === 'http://laravel.com/agent' && ! $request->hasHeader('X-Global'));
        $this->factory->assertSent(fn (Request $request): bool => $request->url() === 'http://laravel.com/global' && $request->hasHeader('X-Global'));
    }

    public function testGlobalConfigurationIsRestoredAfterWithoutGlobalConfigurationCallback(): void
    {
        $middleware = fn ($handler) => $handler;

        $this->factory->globalOptions(['force_ip_resolve' => 'v4']);
        $this->factory->globalMiddleware($middleware);

        try {
            $this->factory->withoutGlobalConfiguration(function (): void {
                throw new Exception('boom');
            });
        } catch (Exception) {
            //
        }

        $this->assertSame('v4', $this->factory->createPendingRequest()->getOptions()['force_ip_resolve']);
        $this->assertSame([$middleware], $this->factory->getGlobalMiddleware());
    }

    public function testMultipleRequestsAreSentInThePool(): void
    {
        $this->factory->fake([
            '200.com' => $this->factory::response('', 200),
            '400.com' => $this->factory::response('', 400),
            '500.com' => $this->factory::response('', 500),
        ]);

        $responses = $this->factory->pool(function (Pool $pool): array {
            return [
                $pool->get('200.com'),
                $pool->get('400.com'),
                $pool->get('500.com'),
            ];
        });

        $this->assertSame(200, $responses[0]->status());
        $this->assertSame(400, $responses[1]->status());
        $this->assertSame(500, $responses[2]->status());
    }

    public function testMultipleRequestsAreSentInThePoolWithKeys(): void
    {
        $this->factory->fake([
            '200.com' => $this->factory::response('', 200),
            '400.com' => $this->factory::response('', 400),
            '500.com' => $this->factory::response('', 500),
        ]);

        $responses = $this->factory->pool(function (Pool $pool): array {
            return [
                $pool->as('test200')->get('200.com'),
                $pool->as('test400')->get('400.com'),
                $pool->as('test500')->get('500.com'),
                $pool->newRequest()->get('200.com'),
            ];
        });

        $this->assertSame(200, $responses['test200']->status());
        $this->assertSame(200, $responses[0]->status());
        $this->assertSame(400, $responses['test400']->status());
        $this->assertSame(500, $responses['test500']->status());
    }

    public function testMiddlewareRunsInPool(): void
    {
        $this->factory->fake(function (Request $request) {
            return $this->factory::response('Fake');
        });

        $history = [];

        $middleware = Middleware::history($history);

        $responses = $this->factory->pool(fn (Pool $pool): array => [
            $pool->withMiddleware($middleware)->post('https://example.com', ['hyped-for' => 'laravel-movie']),
        ]);

        $response = $responses[0];

        $this->assertSame('Fake', $response->body());

        $this->assertCount(1, $history);

        $this->assertSame('Fake', tap($history[0]['response']->getBody())->rewind()->getContents());

        $this->assertSame(['hyped-for' => 'laravel-movie'], json_decode(tap($history[0]['request']->getBody())->rewind()->getContents(), true));
    }

    public function testPoolConcurrency(): void
    {
        $this->factory->fake([
            '200.com' => $this->factory::response('', 200),
            '400.com' => $this->factory::response('', 400),
            '500.com' => $this->factory::response('', 500),
        ]);

        $responses = $this->factory->pool(function (Pool $pool): array {
            return [
                $pool->get('200.com'),
                $pool->get('400.com'),
                $pool->get('500.com'),
            ];
        }, 2);

        $this->assertSame(200, $responses[0]->status());
        $this->assertSame(400, $responses[1]->status());
        $this->assertSame(500, $responses[2]->status());
    }

    public function testTheRequestSendingAndResponseReceivedEventsAreFiredWhenARequestIsSent(): void
    {
        $events = new EventFake(new Dispatcher);

        $factory = new Factory($events);
        $factory->fake();

        $factory->get('https://example.com');
        $factory->head('https://example.com');
        $factory->post('https://example.com');
        $factory->patch('https://example.com');
        $factory->delete('https://example.com');
        $events->assertDispatchedTimes(RequestSending::class, 5);
        $events->assertDispatchedTimes(ResponseReceived::class, 5);
    }

    public function testTheRequestSendingAndResponseReceivedEventsAreFiredWhenARequestIsSentAsync(): void
    {
        $events = new EventFake(new Dispatcher);

        $factory = new Factory($events);
        $factory->fake();
        $factory->pool(function (Pool $pool): array {
            return [
                $pool->get('https://example.com'),
                $pool->head('https://example.com'),
                $pool->post('https://example.com'),
                $pool->patch('https://example.com'),
                $pool->delete('https://example.com'),
            ];
        });
        $events->assertDispatchedTimes(RequestSending::class, 5);
        $events->assertDispatchedTimes(ResponseReceived::class, 5);
    }

    public function testTheRequestSendingAndResponseReceivedEventsAreFiredForEveryRetry(): void
    {
        Sleep::fake();

        $events = new EventFake(new Dispatcher);

        $factory = new Factory($events);
        $factory->fake([
            '*' => $factory::response(['error'], 403),
        ]);

        $response = $factory->retry(2, 1000, null, false)->get('http://foo.com/get');

        $this->assertTrue($response->failed());

        $factory->assertSentCount(2);
        $events->assertDispatchedTimes(RequestSending::class, 2);
        $events->assertDispatchedTimes(ResponseReceived::class, 2);
    }

    public function testTheTransferStatsAreCalledSafelyWhenFakingTheRequest(): void
    {
        $this->factory->fake(['https://example.com' => ['world' => 'Hello world']]);
        $stats = $this->factory->get('https://example.com')->handlerStats();
        $effectiveUri = $this->factory->get('https://example.com')->effectiveUri();

        $this->assertIsArray($stats);
        $this->assertEmpty($stats);

        $this->assertNull($effectiveUri);
    }

    public function testTransferStatsArePresentWhenFakingTheRequestUsingAPromiseResponse(): void
    {
        $this->factory->fake(['https://example.com' => $this->factory::response()]);
        $effectiveUri = $this->factory->get('https://example.com')->effectiveUri();

        $this->assertSame('https://example.com', (string) $effectiveUri);
    }

    public function testPendingRequestIsReleasedWithoutGarbageCollectionAfterThrow(): void
    {
        $this->factory->fake(['https://example.com' => $this->factory::response(str_repeat('x', 1024))]);

        gc_disable();

        try {
            $pendingRequest = $this->factory->throw();
            $pendingRequest->get('https://example.com');

            $reference = WeakReference::create($pendingRequest);
            unset($pendingRequest);

            $this->assertNull($reference->get());
        } finally {
            gc_enable();
        }
    }

    public function testClonedClientsWorkSuccessfullyWithTheRequestObject(): void
    {
        $events = new EventFake(new Dispatcher);

        $factory = new Factory($events);
        $factory->fake(['example.com' => $factory::response('foo', 200)]);

        $client = $factory->timeout(10);
        $clonedClient = clone $client;

        $clonedClient->get('https://example.com');
        $events->assertDispatchedTimes(RequestSending::class, 1);
        $events->assertDispatchedTimes(ResponseReceived::class, 1);
    }

    public function testRequestIsMacroable(): void
    {
        Request::macro('customMethod', function (): string {
            return 'yes!';
        });

        $this->factory->fake(function (Request $request) {
            $this->assertSame('yes!', $request->customMethod());

            return $this->factory::response();
        });

        $this->factory->get('https://example.com');
    }

    public function testRequestExceptionIsThrownWhenRetriesExhausted(): void
    {
        Sleep::fake();

        $this->factory->fake([
            '*' => $this->factory::response(['error'], 403),
        ]);

        $exception = null;

        try {
            $this->factory
                ->retry(2, 1000, null, true)
                ->get('http://foo.com/get');
        } catch (RequestException $e) {
            $exception = $e;
        }

        $this->assertNotNull($exception);
        $this->assertInstanceOf(RequestException::class, $exception);

        $this->factory->assertSentCount(2);
    }

    public function testRequestExceptionIsThrownWhenRetriesExhaustedWithBackoffArray(): void
    {
        $this->factory->fake([
            '*' => $this->factory::response(['error'], 403),
        ]);

        $exception = null;

        try {
            $this->factory
                ->retry([1], 0, null, true)
                ->get('http://foo.com/get');
        } catch (RequestException $e) {
            $exception = $e;
        }

        $this->assertNotNull($exception);
        $this->assertInstanceOf(RequestException::class, $exception);

        $this->factory->assertSentCount(2);
    }

    public function testRequestExceptionIsThrownWithoutRetriesIfRetryNotNecessary(): void
    {
        $this->factory->fake([
            '*' => $this->factory::response(['error'], 500),
        ]);

        $exception = null;
        $whenAttempts = 0;

        try {
            $this->factory
                ->retry(2, 1000, function ($exception) use (&$whenAttempts): bool {
                    $whenAttempts++;

                    return $exception->response->status() === 403;
                }, true)
                ->get('http://foo.com/get');
        } catch (RequestException $e) {
            $exception = $e;
        }

        $this->assertNotNull($exception);
        $this->assertInstanceOf(RequestException::class, $exception);

        $this->assertSame(1, $whenAttempts);

        $this->factory->assertSentCount(1);
    }

    public function testRequestExceptionIsThrownWithoutRetriesIfRetryNotNecessaryWithBackoffArray(): void
    {
        $this->factory->fake([
            '*' => $this->factory::response(['error'], 500),
        ]);

        $exception = null;
        $whenAttempts = 0;

        try {
            $this->factory
                ->retry([1000, 1000], 1000, function ($exception) use (&$whenAttempts): bool {
                    $whenAttempts++;

                    return $exception->response->status() === 403;
                }, true)
                ->get('http://foo.com/get');
        } catch (RequestException $e) {
            $exception = $e;
        }

        $this->assertNotNull($exception);
        $this->assertInstanceOf(RequestException::class, $exception);

        $this->assertSame(1, $whenAttempts);

        $this->factory->assertSentCount(1);
    }

    public function testRequestExceptionIsNotThrownWhenDisabledAndRetriesExhausted(): void
    {
        Sleep::fake();

        $this->factory->fake([
            '*' => $this->factory::response(['error'], 403),
        ]);

        $response = $this->factory
            ->retry(2, 1000, null, false)
            ->get('http://foo.com/get');

        $this->assertTrue($response->failed());

        $this->factory->assertSentCount(2);
    }

    public function testRequestExceptionIsNotThrownWhenDisabledAndRetriesExhaustedWithBackoffArray(): void
    {
        $this->factory->fake([
            '*' => $this->factory::response(['error'], 403),
        ]);

        $response = $this->factory
            ->retry([1, 2], throw: false)
            ->get('http://foo.com/get');

        $this->assertTrue($response->failed());

        $this->factory->assertSentCount(3);
    }

    public function testAsyncRequestRetriesWithBackoffArray(): void
    {
        $this->factory->fake([
            '*' => $this->factory::response(['error'], 403),
        ]);

        $response = $this->factory
            ->async()
            ->retry([1, 2], throw: false)
            ->get('http://foo.com/get')
            ->wait();

        $this->assertTrue($response->failed());

        $this->factory->assertSentCount(3);
    }

    public function testAsyncRequestRetriesWithIntegerTries(): void
    {
        $this->factory->fake([
            '*' => $this->factory::response(['error'], 403),
        ]);

        $response = $this->factory
            ->async()
            ->retry(2, 1000, null, false)
            ->get('http://foo.com/get')
            ->wait();

        $this->assertTrue($response->failed());

        $this->factory->assertSentCount(2);
    }

    public function testAsyncRetryCallbackReceivesHttpMethod(): void
    {
        $method = null;

        $this->factory->fake([
            '*' => $this->factory->sequence()
                ->push(['error'], 500)
                ->push(['ok'], 200),
        ]);

        $response = $this->factory
            ->async()
            ->retry(2, 0, function ($exception, $request, $requestMethod) use (&$method): bool {
                $method = $requestMethod;

                return true;
            }, false)
            ->get('http://foo.com/get')
            ->wait();

        $this->assertSame('GET', $method);
        $this->assertTrue($response->successful());
    }

    public function testRequestExceptionIsNotThrownWithoutRetriesIfRetryNotNecessary(): void
    {
        $this->factory->fake([
            '*' => $this->factory::response(['error'], 500),
        ]);

        $whenAttempts = 0;

        $response = $this->factory
            ->retry(2, 1000, function ($exception) use (&$whenAttempts): bool {
                $whenAttempts++;

                return $exception->response->status() === 403;
            }, false)
            ->get('http://foo.com/get');

        $this->assertTrue($response->failed());

        $this->assertSame(1, $whenAttempts);

        $this->factory->assertSentCount(1);
    }

    public function testRequestExceptionIsNotThrownWithoutRetriesIfRetryNotNecessaryWithBackoffArray(): void
    {
        $this->factory->fake([
            '*' => $this->factory::response(['error'], 500),
        ]);

        $whenAttempts = 0;

        $response = $this->factory
            ->retry([1, 2], 0, function ($exception) use (&$whenAttempts): bool {
                $whenAttempts++;

                return $exception->response->status() === 403;
            }, false)
            ->get('http://foo.com/get');

        $this->assertTrue($response->failed());

        $this->assertSame(1, $whenAttempts);

        $this->factory->assertSentCount(1);
    }

    public function testRequestCanBeModifiedInRetryCallback(): void
    {
        Sleep::fake();

        $this->factory->fake([
            '*' => $this->factory->sequence()
                ->push(['error'], 500)
                ->push(['ok'], 200),
        ]);

        $response = $this->factory
            ->retry(2, 1000, function ($exception, $request): bool {
                $this->assertInstanceOf(PendingRequest::class, $request);

                $request->withHeaders(['Foo' => 'Bar']);

                return true;
            }, false)
            ->get('http://foo.com/get');

        $this->assertTrue($response->successful());

        $this->factory->assertSent(function (Request $request): bool {
            return $request->hasHeader('Foo') && $request->header('Foo') === ['Bar'];
        });
    }

    public function testRequestCanBeModifiedInRetryCallbackWithBackoffArray(): void
    {
        $this->factory->fake([
            '*' => $this->factory->sequence()
                ->push(['error'], 500)
                ->push(['ok'], 200),
        ]);

        $response = $this->factory
            ->retry([2], when: function ($exception, $request): bool {
                $this->assertInstanceOf(PendingRequest::class, $request);

                $request->withHeaders(['Foo' => 'Bar']);

                return true;
            }, throw: false)
            ->get('http://foo.com/get');

        $this->assertTrue($response->successful());

        $this->factory->assertSent(function (Request $request): bool {
            return $request->hasHeader('Foo') && $request->header('Foo') === ['Bar'];
        });
    }

    public function testRetriedMultipartRequestsResendAttachedStreamContents(): void
    {
        $bodies = [];

        $this->factory->fake(function (Request $request) use (&$bodies) {
            $bodies[] = $request->toPsrRequest()->getBody()->getContents();

            return count($bodies) < 3
                ? ($this->factory::failedConnection())($request)
                : $this->factory::response(['ok' => true]);
        });

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, 'attached-file-contents');
        rewind($stream);

        $response = $this->factory
            ->retry(3, 0)
            ->attach('file', $stream, 'file.txt')
            ->post('http://foo.com/upload');

        $this->assertTrue($response->successful());
        $this->assertCount(3, $bodies);

        foreach ($bodies as $body) {
            $this->assertStringContainsString('attached-file-contents', $body);
        }

        $this->factory->assertSent(function (Request $request) {
            return $request->hasFile('file', 'attached-file-contents', 'file.txt');
        });
    }

    public function testAsyncRetriedMultipartRequestsResendAttachedStreamContents(): void
    {
        $bodies = [];

        $this->factory->fake(function (Request $request) use (&$bodies) {
            $bodies[] = $request->toPsrRequest()->getBody()->getContents();

            return count($bodies) < 3
                ? ($this->factory::failedConnection())($request)
                : $this->factory::response(['ok' => true]);
        });

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, 'attached-file-contents');
        rewind($stream);

        $response = $this->factory
            ->async()
            ->retry(3, 0)
            ->attach('file', $stream, 'file.txt')
            ->post('http://foo.com/upload')
            ->wait();

        $this->assertTrue($response->successful());
        $this->assertCount(3, $bodies);

        foreach ($bodies as $body) {
            $this->assertStringContainsString('attached-file-contents', $body);
        }
    }

    public function testExhaustedRetriesWithAttachedStreamThrowConnectionException(): void
    {
        $bodies = [];

        $this->factory->fake(function (Request $request) use (&$bodies) {
            $bodies[] = $request->toPsrRequest()->getBody()->getContents();

            return ($this->factory::failedConnection())($request);
        });

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, 'attached-file-contents');
        rewind($stream);

        $exception = null;

        try {
            $this->factory
                ->retry(3, 0)
                ->attach('file', $stream, 'file.txt')
                ->post('http://foo.com/upload');
        } catch (Exception $e) {
            $exception = $e;
        }

        $this->assertInstanceOf(ConnectionException::class, $exception);
        $this->assertCount(3, $bodies);

        foreach ($bodies as $body) {
            $this->assertStringContainsString('attached-file-contents', $body);
        }
    }

    public function testExceptionThrownInRetryCallbackWithoutRetrying(): void
    {
        $this->factory->fake([
            '*' => $this->factory::response(['error'], 500),
        ]);

        $exception = null;

        try {
            $this->factory
                ->retry(2, 1000, function ($exception) use (&$whenAttempts): void {
                    throw new Exception('Foo bar');
                }, false)
                ->get('http://foo.com/get');
        } catch (Exception $e) {
            $exception = $e;
        }

        $this->assertNotNull($exception);
        $this->assertInstanceOf(Exception::class, $exception);
        $this->assertSame('Foo bar', $exception->getMessage());

        $this->factory->assertSentCount(1);
    }

    public function testExceptionThrownInRetryCallbackWithoutRetryingWithBackoffArray(): void
    {
        $this->factory->fake([
            '*' => $this->factory::response(['error'], 500),
        ]);

        $exception = null;

        try {
            $this->factory
                ->retry([1, 2, 3], when: function ($exception) use (&$whenAttempts): void {
                    throw new Exception('Foo bar');
                }, throw: false)
                ->get('http://foo.com/get');
        } catch (Exception $e) {
            $exception = $e;
        }

        $this->assertNotNull($exception);
        $this->assertInstanceOf(Exception::class, $exception);
        $this->assertSame('Foo bar', $exception->getMessage());

        $this->factory->assertSentCount(1);
    }

    public function testRequestsWillBeWaitingSleepMillisecondsReceivedBeforeRetry(): void
    {
        Sleep::fake();

        $this->factory->fake([
            '*' => $this->factory->sequence()
                ->push(['error'], 500)
                ->push(['error'], 500)
                ->push(['ok'], 200),
        ]);

        $this->factory
            ->retry(3, function ($attempt, $exception): int|float {
                $this->assertInstanceOf(RequestException::class, $exception);

                return $attempt * 100;
            }, null, true)
            ->get('http://foo.com/get');

        $this->factory->assertSentCount(3);

        // Make sure we waited 300ms for the first two attempts
        Sleep::assertSleptTimes(2);

        Sleep::assertSequence([
            Sleep::usleep(100_000),
            Sleep::usleep(200_000),
        ]);
    }

    public function testRequestExceptionReturnedWhenRetriesExhaustedInPool(): void
    {
        $this->factory->fake([
            '*' => $this->factory::response(['error'], 403),
        ]);

        [$exception] = $this->factory->pool(fn ($pool): array => [
            $pool->retry(2, 1000, null, true)->get('http://foo.com/get'),
        ]);

        $this->assertNotNull($exception);
        $this->assertInstanceOf(RequestException::class, $exception);

        $this->factory->assertSentCount(2);
    }

    public function testRequestExceptionIsReturnedWithoutRetriesIfRetryNotNecessaryInPool(): void
    {
        $this->factory->fake([
            '*' => $this->factory::response(['error'], 500),
        ]);

        $whenAttempts = collect();

        [$exception] = $this->factory->pool(fn ($pool): array => [
            $pool->retry(2, 1000, function ($exception) use ($whenAttempts): bool {
                $whenAttempts->push($exception);

                return $exception->response->status() === 403;
            }, true)->get('http://foo.com/get'),
        ]);

        $this->assertNotNull($exception);
        $this->assertInstanceOf(RequestException::class, $exception);

        $this->assertCount(1, $whenAttempts);

        $this->factory->assertSentCount(1);
    }

    public function testRequestExceptionIsNotReturnedWhenDisabledAndRetriesExhaustedInPool(): void
    {
        $this->factory->fake([
            '*' => $this->factory::response(['error'], 403),
        ]);

        [$response] = $this->factory->pool(fn ($pool): array => [
            $pool->retry(2, 1000, null, false)->get('http://foo.com/get'),
        ]);

        $this->assertNotNull($response);
        $this->assertInstanceOf(Response::class, $response);
        $this->assertTrue($response->failed());

        $this->factory->assertSentCount(2);
    }

    public function testRequestExceptionIsNotReturnedWithoutRetriesIfRetryNotNecessaryInPool(): void
    {
        $this->factory->fake([
            '*' => $this->factory::response(['error'], 500),
        ]);

        $whenAttempts = collect();

        [$response] = $this->factory->pool(fn ($pool): array => [
            $pool->retry(2, 1000, function ($exception) use ($whenAttempts): bool {
                $whenAttempts->push($exception);

                return $exception->response->status() === 403;
            }, false)->get('http://foo.com/get'),
        ]);

        $this->assertNotNull($response);
        $this->assertInstanceOf(Response::class, $response);
        $this->assertTrue($response->failed());

        $this->assertCount(1, $whenAttempts);

        $this->factory->assertSentCount(1);
    }

    public function testRequestCanBeModifiedInRetryCallbackInPool(): void
    {
        $this->factory->fake([
            '*' => $this->factory->sequence()
                ->push(['error'], 500)
                ->push(['ok'], 200),
        ]);

        [$response] = $this->factory->pool(fn ($pool): array => [
            $pool->retry(2, 1000, function ($exception, $request): bool {
                $this->assertInstanceOf(PendingRequest::class, $request);

                $request->withHeaders(['Foo' => 'Bar']);

                return true;
            }, false)->get('http://foo.com/get'),
        ]);

        $this->assertTrue($response->successful());

        $this->factory->assertSent(function (Request $request): bool {
            return $request->hasHeader('Foo') && $request->header('Foo') === ['Bar'];
        });
    }

    public function testHandleRequestExeptionWithNoResponseInPoolConsideredConnectionException(): void
    {
        $requestException = new GuzzleRequestException('Error', new \GuzzleHttp\Psr7\Request('GET', '/'));
        $this->factory->fake([
            'noresponse.com' => new RejectedPromise($requestException),
        ]);

        $responses = $this->factory->pool(function (Pool $pool): array {
            return [
                $pool->get('noresponse.com'),
            ];
        });

        $this->assertInstanceOf(ConnectionException::class, $responses[0]);
        $this->assertSame($requestException, $responses[0]->getPrevious());
    }

    public function testExceptionThrownInRetryCallbackIsReturnedWithoutRetryingInPool(): void
    {
        $this->factory->fake([
            '*' => $this->factory::response(['error'], 500),
        ]);

        [$exception] = $this->factory->pool(fn ($pool): array => [
            $pool->retry(2, 1000, function ($exception): void {
                throw new Exception('Foo bar');
            }, false)->get('http://foo.com/get'),
        ]);

        $this->assertNotNull($exception);
        $this->assertInstanceOf(Exception::class, $exception);
        $this->assertSame('Foo bar', $exception->getMessage());

        $this->factory->assertSentCount(1);
    }

    public function testExceptionThrowInMiddlewareAllowsRetry(): void
    {
        $middleware = Middleware::mapRequest(function (RequestInterface $request): void {
            throw new RuntimeException;
        });

        $this->expectException(RuntimeException::class);

        $this->factory->fake(function (Request $request) {
            return $this->factory::response('Fake');
        })->withMiddleware($middleware)
            ->retry(3, 1, function (Exception $exception, PendingRequest $request): bool {
                return true;
            })->post('https://example.com');
    }

    public function testRequestsWillBeWaitingSleepMillisecondsReceivedInBackoffArray(): void
    {
        Sleep::fake();

        $this->factory->fake([
            '*' => $this->factory->sequence()
                ->push(['error'], 500)
                ->push(['error'], 500)
                ->push(['error'], 500)
                ->push(['ok'], 200),
        ]);

        $this->factory
            ->retry([50, 100, 200], 0, null, true)
            ->get('http://foo.com/get');

        $this->factory->assertSentCount(4);

        // Make sure we waited 300ms for the first two attempts
        Sleep::assertSleptTimes(3);

        Sleep::assertSequence([
            Sleep::usleep(50_000),
            Sleep::usleep(100_000),
            Sleep::usleep(200_000),
        ]);
    }

    public function testFailedRequest(): void
    {
        $requestException = $this->factory::failedRequest(['code' => 'not_found'], 404, ['X-RateLimit-Remaining' => 199]);

        $this->assertInstanceOf(RequestException::class, $requestException);
        $this->assertEqualsCanonicalizing(['code' => 'not_found'], $requestException->response->json());
        $this->assertEquals(404, $requestException->response->status());
        $this->assertEquals(199, $requestException->response->header('X-RateLimit-Remaining'));
    }

    public function testFailedRequestHeaderValuesNormalizeNonFiniteFloats(): void
    {
        $exception = $this->factory::failedRequest('error', 500, [
            'X-Nan' => NAN,
            'X-Inf' => INF,
            'X-Negative-Inf' => -INF,
        ]);

        $this->assertSame('error', $exception->response->body());
        $this->assertSame(500, $exception->response->status());
        $this->assertSame('NAN', $exception->response->header('X-Nan'));
        $this->assertSame('INF', $exception->response->header('X-Inf'));
        $this->assertSame('-INF', $exception->response->header('X-Negative-Inf'));
    }

    public function testFakeConnectionException(): void
    {
        $this->factory->fake($this->factory::failedConnection('Fake'));

        $exception = null;

        try {
            $this->factory->post('https://example.com');
        } catch (Throwable $e) {
            $exception = $e;
        }

        $this->assertNotNull($exception);
        $this->assertInstanceOf(ConnectionException::class, $exception);
        $this->assertSame('Fake', $exception->getMessage());

        $this->factory->assertSentCount(1);
        $this->factory->assertSent(function (Request $request, ?Response $response): bool {
            return $request->url() === 'https://example.com' && $response === null;
        });
    }

    public function testFakeConnectionExceptionWithinFakeClosure(): void
    {
        $this->factory->fake(fn () => $this->factory::failedConnection('Fake'));

        $exception = null;

        try {
            $this->factory->post('https://example.com');
        } catch (Throwable $e) {
            $exception = $e;
        }

        $this->assertNotNull($exception);
        $this->assertInstanceOf(ConnectionException::class, $exception);
        $this->assertSame('Fake', $exception->getMessage());

        $this->factory->assertSentCount(1);
    }

    public function testFakeConnectionExceptionWithinArray(): void
    {
        $this->factory->fake(['*' => $this->factory::failedConnection('Fake')]);

        $exception = null;

        try {
            $this->factory->post('https://example.com');
        } catch (Throwable $e) {
            $exception = $e;
        }

        $this->assertNotNull($exception);
        $this->assertInstanceOf(ConnectionException::class, $exception);
        $this->assertSame('Fake', $exception->getMessage());

        $this->factory->assertSentCount(1);
    }

    public function testFakeConnectionExceptionWithinSequence(): void
    {
        $this->factory->fake([
            '*' => $this->factory->sequence()
                ->pushFailedConnection('Fake')
                ->push('Success'),
        ]);

        $exception = null;

        $response = $this->factory->retry(3, function ($attempt, $e) use (&$exception): bool {
            $exception = $e;

            return true;
        })->post('https://example.com');

        $this->assertSame('Success', $response->body());

        $this->assertNotNull($exception);
        $this->assertInstanceOf(ConnectionException::class, $exception);
        $this->assertSame('Fake', $exception->getMessage());

        $this->factory->assertSentCount(2);
    }

    public function testMiddlewareRunsWhenFaked(): void
    {
        $this->factory->fake(function (Request $request) {
            return $this->factory::response('Fake');
        });

        $history = [];

        $pendingRequest = $this->factory->withMiddleware(
            Middleware::history($history)
        );

        $response = $pendingRequest->post('https://example.com', ['hyped-for' => 'laravel-movie']);

        $this->assertSame('Fake', $response->body());

        $this->assertCount(1, $history);

        $this->assertSame('Fake', tap($history[0]['response']->getBody())->rewind()->getContents());

        $this->assertSame(['hyped-for' => 'laravel-movie'], json_decode(tap($history[0]['request']->getBody())->rewind()->getContents(), true));
    }

    public function testMiddlewareRunsAndCanChangeRequestOnAssertSent(): void
    {
        $this->factory->fake(function (Request $request) {
            return $this->factory::response('Fake');
        });

        $pendingRequest = $this->factory->withMiddleware(
            Middleware::mapRequest(fn (RequestInterface $request) => $request->withHeader('X-Test-Header', 'Test'))
        );

        $pendingRequest->post('https://laravel.example', ['laravel' => 'framework']);

        $this->factory->assertSent(function (Request $request): bool {
            return
                $request->url() === 'https://laravel.example' &&
                $request->hasHeader('X-Test-Header', 'Test');
        });
    }

    public function testSslCertificateErrorsConvertedToConnectionException(): void
    {
        $this->factory->fake(function (): void {
            $request = new GuzzleRequest('HEAD', 'https://ssl-error.laravel.example');
            throw new GuzzleRequestException(
                'cURL error 60: SSL certificate problem: unable to get local issuer certificate',
                $request
            );
        });

        $this->expectException(ConnectionException::class);
        $this->expectExceptionMessage('cURL error 60: SSL certificate problem: unable to get local issuer certificate');
        $this->expectExceptionCode(0);

        $this->factory->head('https://ssl-error.laravel.example');
    }

    public function testConnectExceptionIsConvertedToConnectionExceptionEvenWhenWithoutFactory(): void
    {
        $this->expectException(ConnectionException::class);
        $this->expectExceptionMessage('cURL error 60: SSL certificate problem');
        $this->expectExceptionCode(0);

        $pendingRequest = new PendingRequest();

        $pendingRequest->setHandler(function (): void {
            throw new ConnectException(
                'cURL error 60: SSL certificate problem: unable to get local issuer certificate',
                new GuzzleRequest('HEAD', 'https://ssl-error.laravel.example')
            );
        });

        $pendingRequest->head('https://ssl-error.laravel.example');
    }

    public function testRequestExceptionWithoutResponseIsConvertedToConnectionExceptionEvenWhenWithoutFactory(): void
    {
        $this->expectException(ConnectionException::class);
        $this->expectExceptionMessage('cURL error 28: Operation timed out');
        $this->expectExceptionCode(0);

        $pendingRequest = new PendingRequest();

        $pendingRequest->setHandler(function (): void {
            throw new GuzzleRequestException(
                'cURL error 28: Operation timed out',
                new GuzzleRequest('GET', 'https://timeout-laravel.example')
            );
        });

        $pendingRequest->get('https://timeout-laravel.example');
    }

    public function testRequestExceptionWithResponseIsConvertedToConnectionExceptionEvenWhenWithoutFactory(): void
    {
        $this->expectException(ConnectionException::class);
        $this->expectExceptionMessage('cURL error 28: Operation timed out');
        $this->expectExceptionCode(0);

        $pendingRequest = new PendingRequest();

        $pendingRequest->setHandler(function (): void {
            $message = 'cURL error 28: Operation timed out';
            $request = new GuzzleRequest('GET', 'https://timeout-laravel.example');
            $response = new Psr7Response(301);

            throw class_exists(ResponseException::class)
                ? new ResponseException($message, $request, $response)
                : new GuzzleRequestException($message, $request, $response);
        });

        $pendingRequest->get('https://timeout-laravel.example');
    }

    public function testTooManyRedirectsExceptionIsConvertedToConnectionExceptionEvenWhenWithoutFactory(): void
    {
        $this->expectException(ConnectionException::class);
        $this->expectExceptionMessage('Maximum number of redirects (5) exceeded');
        $this->expectExceptionCode(0);

        $pendingRequest = new PendingRequest();

        $pendingRequest->setHandler(function (): void {
            throw new TooManyRedirectsException(
                'Maximum number of redirects (5) exceeded',
                new GuzzleRequest('GET', 'https://redirect.laravel.example'),
                new Psr7Response(301)
            );
        });

        $pendingRequest->maxRedirects(5)->get('https://redirect.laravel.example');
    }

    public function testTooManyRedirectsExceptionConvertedToConnectionException(): void
    {
        $this->factory->fake(function (): void {
            $request = new GuzzleRequest('GET', 'https://redirect.laravel.example');
            $response = new Psr7Response(301, ['Location' => 'https://redirect2.laravel.example']);

            throw new TooManyRedirectsException(
                'Maximum number of redirects (5) exceeded',
                $request,
                $response
            );
        });

        $this->expectException(ConnectionException::class);
        $this->expectExceptionMessage('Maximum number of redirects (5) exceeded');
        $this->expectExceptionCode(0);

        $this->factory->maxRedirects(5)->get('https://redirect.laravel.example');
    }

    public function testTooManyRedirectsWithFakedRedirectChain(): void
    {
        $this->factory->fake([
            '1.example.com' => $this->factory::response(null, 301, ['Location' => 'https://2.example.com']),
            '2.example.com' => $this->factory::response(null, 301, ['Location' => 'https://3.example.com']),
            '3.example.com' => $this->factory::response('', 200),
        ]);

        $this->expectException(ConnectionException::class);

        $this->factory->maxRedirects(1)->get('https://1.example.com');
    }

    public function testRequestExceptionIsNotThrownIfThePendingRequestIsSetToThrowOnFailureButTheResponseIsSuccessful(): void
    {
        $this->factory->fake([
            '*' => $this->factory::response(['success'], 200),
        ]);

        $response = $this->factory
            ->throw()
            ->get('http://foo.com/get');

        $this->assertSame(200, $response->status());
    }

    public function testRequestExceptionIsThrownIfThePendingRequestIsSetToThrowOnFailure(): void
    {
        $this->factory->fake([
            '*' => $this->factory::response(['error'], 403),
        ]);

        $exception = null;

        try {
            $this->factory
                ->throw()
                ->get('http://foo.com/get');
        } catch (RequestException $e) {
            $exception = $e;
        }

        $this->assertNotNull($exception);
        $this->assertInstanceOf(RequestException::class, $exception);
    }

    public function testRequestExceptionIsThrownIfTheThrowIfOnThePendingRequestIsSetToTrueOnFailure(): void
    {
        $this->factory->fake([
            '*' => $this->factory::response(['error'], 403),
        ]);

        $exception = null;

        try {
            $this->factory
                ->throwIf(true)
                ->get('http://foo.com/get');
        } catch (RequestException $e) {
            $exception = $e;
        }

        $this->assertNotNull($exception);
        $this->assertInstanceOf(RequestException::class, $exception);
    }

    public function testRequestExceptionIsNotThrownIfTheThrowIfOnThePendingRequestIsSetToFalseOnFailure(): void
    {
        $this->factory->fake([
            '*' => $this->factory::response(['error'], 403),
        ]);

        $response = $this->factory
            ->throwIf(false)
            ->get('http://foo.com/get');

        $this->assertSame(403, $response->status());
    }

    public function testRequestExceptionIsThrownIfTheThrowIfClosureOnThePendingRequestReturnsTrue(): void
    {
        $this->factory->fake([
            '*' => $this->factory::response(['error'], 403),
        ]);

        $exception = null;

        $hitThrowCallback = false;

        try {
            $this->factory
                ->throwIf(function ($response): bool {
                    $this->assertInstanceOf(Response::class, $response);
                    $this->assertSame(403, $response->status());

                    return true;
                }, function ($response, $e) use (&$hitThrowCallback): void {
                    $this->assertInstanceOf(Response::class, $response);
                    $this->assertSame(403, $response->status());

                    $this->assertInstanceOf(RequestException::class, $e);
                    $hitThrowCallback = true;
                })
                ->get('http://foo.com/get');
        } catch (RequestException $e) {
            $exception = $e;
        }

        $this->assertNotNull($exception);
        $this->assertInstanceOf(RequestException::class, $exception);
        $this->assertTrue($hitThrowCallback);
    }

    public function testRequestExceptionIsNotThrownIfTheThrowIfClosureOnThePendingRequestReturnsFalse(): void
    {
        $this->factory->fake([
            '*' => $this->factory::response(['error'], 403),
        ]);

        $hitThrowCallback = false;

        $response = $this->factory
            ->throwIf(function ($response): bool {
                $this->assertInstanceOf(Response::class, $response);
                $this->assertSame(403, $response->status());

                return false;
            }, function ($response, $e) use (&$hitThrowCallback): void {
                $hitThrowCallback = true;
            })
            ->get('http://foo.com/get');

        $this->assertSame(403, $response->status());
        $this->assertFalse($hitThrowCallback);
    }

    public function testRequestExceptionIsThrownIfTheThrowUnlessClosureOnThePendingRequestReturnsFalse(): void
    {
        $this->factory->fake([
            '*' => $this->factory::response(['error'], 403),
        ]);

        $exception = null;

        try {
            $this->factory
                ->throwUnless(function ($response): bool {
                    $this->assertInstanceOf(Response::class, $response);
                    $this->assertSame(403, $response->status());

                    return false;
                })
                ->get('http://foo.com/get');
        } catch (RequestException $e) {
            $exception = $e;
        }

        $this->assertNotNull($exception);
        $this->assertInstanceOf(RequestException::class, $exception);
    }

    public function testRequestExceptionIsNotThrownIfTheThrowUnlessClosureOnThePendingRequestReturnsTrue(): void
    {
        $this->factory->fake([
            '*' => $this->factory::response(['error'], 403),
        ]);

        $response = $this->factory
            ->throwUnless(function ($response): bool {
                $this->assertInstanceOf(Response::class, $response);
                $this->assertSame(403, $response->status());

                return true;
            })
            ->get('http://foo.com/get');

        $this->assertSame(403, $response->status());
    }

    public function testRequestExceptionIsThrownWithCallbackIfThePendingRequestIsSetToThrowOnFailure(): void
    {
        $this->factory->fake([
            '*' => $this->factory::response(['error'], 403),
        ]);

        $exception = null;

        $flag = false;

        try {
            $this->factory
                ->throw(function ($exception) use (&$flag): void {
                    $flag = true;
                })
                ->get('http://foo.com/get');
        } catch (RequestException $e) {
            $exception = $e;
        }

        $this->assertTrue($flag);

        $this->assertNotNull($exception);
        $this->assertInstanceOf(RequestException::class, $exception);
    }

    public function testRequestExceptionIsThrownIfTheRequestFails(): void
    {
        $this->factory->fake([
            '*' => $this->factory::response('', 400),
        ]);

        $exception = null;

        try {
            $this->factory->get('http://foo.com/api')->throw();
        } catch (RequestException $e) {
            $exception = $e;
        }

        $this->assertNotNull($exception);
        $this->assertInstanceOf(RequestException::class, $exception);
    }

    public function testRequestExceptionIsThrownWithCallbackIfTheRequestFails(): void
    {
        $this->factory->fake([
            '*' => $this->factory::response('', 400),
        ]);

        $exception = null;

        $flag = false;

        try {
            $this->factory->get('http://foo.com/api')->throw(function () use (&$flag): void {
                $flag = true;
            });
        } catch (RequestException $e) {
            $exception = $e;
        }

        $this->assertTrue($flag);

        $this->assertNotNull($exception);
        $this->assertInstanceOf(RequestException::class, $exception);
    }

    public function testRequestExceptionIsNotThrownIfTheRequestDoesNotFail(): void
    {
        $this->factory->fake([
            '*' => ['result' => ['foo' => 'bar']],
        ]);

        $response = $this->factory->get('http://foo.com/api')->throw();

        $this->assertSame('{"result":{"foo":"bar"}}', $response->body());
    }

    public function testRequestExceptionIsNotReturnedIfThePendingRequestIsSetToThrowOnFailureButTheResponseIsSuccessfulInPool(): void
    {
        $this->factory->fake([
            '*' => $this->factory::response(['success'], 200),
        ]);

        [$response] = $this->factory->pool(fn ($pool): array => [
            $pool->throw()->get('http://foo.com/get'),
        ]);

        $this->assertInstanceOf(Response::class, $response);
        $this->assertSame(200, $response->status());
    }

    public function testRequestExceptionIsReturnedIfThePendingRequestIsSetToThrowOnFailureInPool(): void
    {
        $this->factory->fake([
            '*' => $this->factory::response(['error'], 403),
        ]);

        [$exception] = $this->factory->pool(fn ($pool): array => [
            $pool->throw()->get('http://foo.com/get'),
        ]);

        $this->assertNotNull($exception);
        $this->assertInstanceOf(RequestException::class, $exception);
    }

    public function testRequestExceptionIsReturnedIfTheThrowIfOnThePendingRequestIsSetToTrueOnFailureInPool(): void
    {
        $this->factory->fake([
            '*' => $this->factory::response(['error'], 403),
        ]);

        [$exception] = $this->factory->pool(fn ($pool): array => [
            $pool->throwIf(true)->get('http://foo.com/get'),
        ]);

        $this->assertNotNull($exception);
        $this->assertInstanceOf(RequestException::class, $exception);
    }

    public function testRequestExceptionIsNotReturnedIfTheThrowIfOnThePendingRequestIsSetToFalseOnFailureInPool(): void
    {
        $this->factory->fake([
            '*' => $this->factory::response(['error'], 403),
        ]);

        [$response] = $this->factory->pool(fn ($pool): array => [
            $pool->throwIf(false)->get('http://foo.com/get'),
        ]);

        $this->assertInstanceOf(Response::class, $response);
        $this->assertSame(403, $response->status());
    }

    public function testRequestExceptionIsReturnedIfTheThrowIfClosureOnThePendingRequestReturnsTrueInPool(): void
    {
        $this->factory->fake([
            '*' => $this->factory::response(['error'], 403),
        ]);

        $hitThrowCallback = collect();

        [$exception] = $this->factory->pool(fn ($pool): array => [
            $pool->throwIf(function ($response): bool {
                $this->assertInstanceOf(Response::class, $response);
                $this->assertSame(403, $response->status());

                return true;
            }, function ($response, $e) use (&$hitThrowCallback): void {
                $this->assertInstanceOf(Response::class, $response);
                $this->assertSame(403, $response->status());

                $this->assertInstanceOf(RequestException::class, $e);

                $hitThrowCallback->push(true);
            })->get('http://foo.com/get'),
        ]);

        $this->assertNotNull($exception);
        $this->assertInstanceOf(RequestException::class, $exception);
        $this->assertCount(1, $hitThrowCallback);
    }

    public function testRequestExceptionIsNotReturnedIfTheThrowIfClosureOnThePendingRequestReturnsFalseInPool(): void
    {
        $this->factory->fake([
            '*' => $this->factory::response(['error'], 403),
        ]);

        $hitThrowCallback = collect();

        [$response] = $this->factory->pool(fn ($pool): array => [
            $pool->throwIf(function ($response): bool {
                $this->assertInstanceOf(Response::class, $response);
                $this->assertSame(403, $response->status());

                return false;
            }, function ($response, $e) use (&$hitThrowCallback): void {
                $hitThrowCallback->push(true);
            })->get('http://foo.com/get'),
        ]);

        $this->assertCount(0, $hitThrowCallback);
        $this->assertSame(403, $response->status());
    }

    public function testRequestExceptionIsReturnedWithCallbackIfThePendingRequestIsSetToThrowOnFailureInPool(): void
    {
        $this->factory->fake([
            '*' => $this->factory::response(['error'], 403),
        ]);

        $flag = collect();

        [$exception] = $this->factory->pool(fn ($pool): array => [
            $pool->throw(function ($exception) use (&$flag): void {
                $flag->push(true);
            })->get('http://foo.com/get'),
        ]);

        $this->assertCount(1, $flag);

        $this->assertNotNull($exception);
        $this->assertInstanceOf(RequestException::class, $exception);
    }

    public function testRequestExceptionIsReturnedAfterLastRetryInPool(): void
    {
        $this->factory->fake([
            '*' => $this->factory::response(['error'], 403),
        ]);

        [$exception] = $this->factory->pool(fn ($pool): array => [
            $pool->retry(3)->throw()->get('http://foo.com/get'),
        ]);

        $this->assertNotNull($exception);
        $this->assertInstanceOf(RequestException::class, $exception);

        $this->factory->assertSentCount(3);
    }

    public function testRequestExceptionIsThrowIfConditionIsSatisfied(): void
    {
        $this->factory->fake([
            '*' => $this->factory::response('', 400),
        ]);

        $exception = null;

        try {
            $this->factory->get('http://foo.com/api')->throwIf(true);
        } catch (RequestException $e) {
            $exception = $e;
        }

        $this->assertNotNull($exception);
        $this->assertInstanceOf(RequestException::class, $exception);
    }

    public function testRequestExceptionIsNotThrownIfConditionIsNotSatisfied(): void
    {
        $this->factory->fake([
            '*' => $this->factory::response(['result' => ['foo' => 'bar']], 400),
        ]);

        $response = $this->factory->get('http://foo.com/api')->throwIf(false);

        $this->assertSame('{"result":{"foo":"bar"}}', $response->body());
    }

    public function testRequestExceptionIsThrownWhenUnlessConditionIsNotSatisfied(): void
    {
        $this->factory->fake([
            '*' => $this->factory::response('', 400),
        ]);

        $exception = null;

        try {
            $this->factory->get('http://foo.com/api')->throwUnless(false);
        } catch (RequestException $e) {
            $exception = $e;
        }

        $this->assertNotNull($exception);
        $this->assertInstanceOf(RequestException::class, $exception);
    }

    public function testRequestExceptionIsNotThrownWhenUnlessConditionIsSatisfied(): void
    {
        $this->factory->fake([
            '*' => $this->factory::response(['result' => ['foo' => 'bar']], 400),
        ]);

        $response = $this->factory->get('http://foo.com/api')->throwUnless(true);

        $this->assertSame('{"result":{"foo":"bar"}}', $response->body());
    }

    public function testRequestExceptionIsThrowIfConditionClosureIsSatisfied(): void
    {
        $this->factory->fake([
            '*' => $this->factory::response('', 400),
        ]);

        $exception = null;

        $hitThrowCallback = false;

        try {
            $this->factory->get('http://foo.com/api')->throwIf(function ($response): bool {
                $this->assertSame(400, $response->status());

                return true;
            }, function ($response, $e) use (&$hitThrowCallback): void {
                $this->assertSame(400, $response->status());
                $this->assertInstanceOf(RequestException::class, $e);

                $hitThrowCallback = true;
            });
        } catch (RequestException $e) {
            $exception = $e;
        }

        $this->assertNotNull($exception);
        $this->assertInstanceOf(RequestException::class, $exception);
        $this->assertTrue($hitThrowCallback);
    }

    public function testRequestExceptionIsNotThrownIfConditionClosureIsNotSatisfied(): void
    {
        $this->factory->fake([
            '*' => $this->factory::response(['result' => ['foo' => 'bar']], 400),
        ]);

        $hitThrowCallback = false;

        $response = $this->factory->get('http://foo.com/api')->throwIf(function ($response): bool {
            $this->assertSame(400, $response->status());

            return false;
        }, function ($response, $e) use (&$hitThrowCallback): void {
            $hitThrowCallback = true;
        });

        $this->assertSame('{"result":{"foo":"bar"}}', $response->body());
        $this->assertFalse($hitThrowCallback);
    }

    public function testRequestExceptionIsThrownWhenUnlessConditionClosureIsNotSatisfied(): void
    {
        $this->factory->fake([
            '*' => $this->factory::response('', 400),
        ]);

        $exception = null;

        try {
            $this->factory->get('http://foo.com/api')->throwUnless(function ($response): bool {
                $this->assertSame(400, $response->status());

                return false;
            });
        } catch (RequestException $e) {
            $exception = $e;
        }

        $this->assertNotNull($exception);
        $this->assertInstanceOf(RequestException::class, $exception);
    }

    public function testRequestExceptionIsNotThrownWhenUnlessConditionClosureIsSatisfied(): void
    {
        $this->factory->fake([
            '*' => $this->factory::response(['result' => ['foo' => 'bar']], 400),
        ]);

        $response = $this->factory->get('http://foo.com/api')->throwUnless(function ($response): bool {
            $this->assertSame(400, $response->status());

            return true;
        });

        $this->assertSame('{"result":{"foo":"bar"}}', $response->body());
    }

    public function testRequestExceptionIsThrownIfStatusCodeIsSatisfied(): void
    {
        $this->factory->fake([
            '*' => $this->factory::response('', 400),
        ]);

        $exception = null;

        try {
            $this->factory->get('http://foo.com/api')->throwIfStatus(400);
        } catch (RequestException $e) {
            $exception = $e;
        }

        $this->assertNotNull($exception);
        $this->assertInstanceOf(RequestException::class, $exception);
    }

    public function testRequestExceptionIsThrownIfStatusCodeIsSatisfiedWithClosure(): void
    {
        $this->factory->fake([
            '*' => $this->factory::response('', 400),
        ]);

        $exception = null;

        try {
            $this->factory->get('http://foo.com/api')->throwIfStatus(fn ($status): bool => $status === 400);
        } catch (RequestException $e) {
            $exception = $e;
        }

        $this->assertNotNull($exception);
        $this->assertInstanceOf(RequestException::class, $exception);
    }

    public function testRequestExceptionIsNotThrownIfStatusCodeIsNotSatisfied(): void
    {
        $this->factory->fake([
            '*' => $this->factory::response('', 400),
        ]);

        $exception = null;

        try {
            $this->factory->get('http://foo.com/api')->throwIfStatus(500);
        } catch (RequestException $e) {
            $exception = $e;
        }

        $this->assertNull($exception);
    }

    public function testRequestExceptionIsThrownUnlessStatusCodeIsSatisfied(): void
    {
        $this->factory->fake([
            'http://foo.com/api/400' => $this->factory::response('', 400),
            'http://foo.com/api/408' => $this->factory::response('', 408),
            'http://foo.com/api/500' => $this->factory::response('', 500),
        ]);

        $exception = null;

        try {
            $this->factory->get('http://foo.com/api/400')->throwUnlessStatus(500);
        } catch (RequestException $e) {
            $exception = $e;
        }

        $this->assertNotNull($exception);
        $this->assertInstanceOf(RequestException::class, $exception);

        $exception = null;

        $this->factory->fake([
            'http://foo.com/api/400' => $this->factory::response('', 400),
            'http://foo.com/api/408' => $this->factory::response('', 408),
            'http://foo.com/api/500' => $this->factory::response('', 500),
        ]);

        $exception = null;

        try {
            $this->factory->get('http://foo.com/api/400')->throwUnlessStatus(fn ($status): bool => $status === 500);
        } catch (RequestException $e) {
            $exception = $e;
        }

        $this->assertNotNull($exception);
        $this->assertInstanceOf(RequestException::class, $exception);

        $exception = null;

        try {
            $this->factory->get('http://foo.com/api/408')->throwUnlessStatus(500);
        } catch (RequestException $e) {
            $exception = $e;
        }

        $this->assertNotNull($exception);
        $this->assertInstanceOf(RequestException::class, $exception);

        $exception = null;

        try {
            $this->factory->get('http://foo.com/api/500')->throwUnlessStatus(500);
        } catch (RequestException $e) {
            $exception = $e;
        }

        $this->assertNull($exception);

        $exception = null;

        try {
            $this->factory->get('http://foo.com/api/500')->throwUnlessStatus(fn ($status): bool => $status === 500);
        } catch (RequestException $e) {
            $exception = $e;
        }

        $this->assertNull($exception);
    }

    public function testRequestExceptionIsThrownIfIsClientError(): void
    {
        $this->factory->fake([
            'http://foo.com/api/400' => $this->factory::response('', 400),
            'http://foo.com/api/408' => $this->factory::response('', 408),
            'http://foo.com/api/500' => $this->factory::response('', 500),
            'http://foo.com/api/504' => $this->factory::response('', 504),
        ]);

        $exception = null;

        try {
            $this->factory->get('http://foo.com/api/400')->throwIfClientError();
        } catch (RequestException $e) {
            $exception = $e;
        }

        $this->assertNotNull($exception);
        $this->assertInstanceOf(RequestException::class, $exception);

        $exception = null;

        try {
            $this->factory->get('http://foo.com/api/408')->throwIfClientError();
        } catch (RequestException $e) {
            $exception = $e;
        }

        $this->assertNotNull($exception);
        $this->assertInstanceOf(RequestException::class, $exception);

        $exception = null;

        try {
            $this->factory->get('http://foo.com/api/500')->throwIfClientError();
        } catch (RequestException $e) {
            $exception = $e;
        }

        $this->assertNull($exception);

        $exception = null;

        try {
            $this->factory->get('http://foo.com/api/504')->throwIfClientError();
        } catch (RequestException $e) {
            $exception = $e;
        }

        $this->assertNull($exception);
    }

    public function testThrowIfStatusWorksWithNonErrorStatusCodes(): void
    {
        $this->factory->fake([
            '*' => $this->factory::response('', 201),
        ]);

        $exception = null;

        try {
            $this->factory->get('http://foo.com/api')->throwIfStatus(201);
        } catch (RequestException $e) {
            $exception = $e;
        }

        $this->assertNotNull($exception);
        $this->assertInstanceOf(RequestException::class, $exception);

        $exception = null;

        try {
            $this->factory->get('http://foo.com/api')->throwIfStatus(fn ($status): bool => $status === 201);
        } catch (RequestException $e) {
            $exception = $e;
        }

        $this->assertNotNull($exception);
        $this->assertInstanceOf(RequestException::class, $exception);
    }

    public function testThrowUnlessStatusWorksWithNonErrorStatusCodes(): void
    {
        $this->factory->fake([
            '*' => $this->factory::response('', 201),
        ]);

        $exception = null;

        try {
            $this->factory->get('http://foo.com/api')->throwUnlessStatus(200);
        } catch (RequestException $e) {
            $exception = $e;
        }

        $this->assertNotNull($exception);
        $this->assertInstanceOf(RequestException::class, $exception);

        $exception = null;

        try {
            $this->factory->get('http://foo.com/api')->throwUnlessStatus(201);
        } catch (RequestException $e) {
            $exception = $e;
        }

        $this->assertNull($exception);

        $exception = null;

        try {
            $this->factory->get('http://foo.com/api')->throwUnlessStatus(fn ($status): bool => $status === 200);
        } catch (RequestException $e) {
            $exception = $e;
        }

        $this->assertNotNull($exception);
        $this->assertInstanceOf(RequestException::class, $exception);
    }

    public function testRequestExceptionIsThrownIfIsServerError(): void
    {
        $this->factory->fake([
            'http://foo.com/api/400' => $this->factory::response('', 400),
            'http://foo.com/api/408' => $this->factory::response('', 408),
            'http://foo.com/api/500' => $this->factory::response('', 500),
            'http://foo.com/api/504' => $this->factory::response('', 504),
        ]);

        $exception = null;

        try {
            $this->factory->get('http://foo.com/api/400')->throwIfServerError();
        } catch (RequestException $e) {
            $exception = $e;
        }

        $this->assertNull($exception);

        $exception = null;

        try {
            $this->factory->get('http://foo.com/api/408')->throwIfServerError();
        } catch (RequestException $e) {
            $exception = $e;
        }

        $this->assertNull($exception);

        $exception = null;

        try {
            $this->factory->get('http://foo.com/api/500')->throwIfServerError();
        } catch (RequestException $e) {
            $exception = $e;
        }

        $this->assertNotNull($exception);
        $this->assertInstanceOf(RequestException::class, $exception);

        $exception = null;

        try {
            $this->factory->get('http://foo.com/api/504')->throwIfServerError();
        } catch (RequestException $e) {
            $exception = $e;
        }

        $this->assertNotNull($exception);
        $this->assertInstanceOf(RequestException::class, $exception);
    }

    public function testItCanEnforceFaking(): void
    {
        $this->factory->preventStrayRequests();
        $this->factory->fake(['https://vapor.laravel.com' => Factory::response('ok', 200)]);
        $this->factory->fake(['https://forge.laravel.com' => Factory::response('ok', 200)]);

        $responses = [];
        $responses[] = $this->factory->get('https://vapor.laravel.com')->body();
        $responses[] = $this->factory->get('https://forge.laravel.com')->body();
        $this->assertSame(['ok', 'ok'], $responses);

        $this->expectExceptionObject(new StrayRequestException('https://laravel.com'));

        $this->factory->get('https://laravel.com');
    }

    public function testItCanEnforceFakingInThePool(): void
    {
        $this->factory->preventStrayRequests();
        $this->factory->fake(['https://vapor.laravel.com' => Factory::response('ok', 200)]);
        $this->factory->fake(['https://forge.laravel.com' => Factory::response('ok', 200)]);

        $responses = $this->factory->pool(function (Pool $pool): array {
            return [
                $pool->get('https://vapor.laravel.com'),
                $pool->get('https://forge.laravel.com'),
            ];
        });

        $this->assertSame(200, $responses[0]->status());
        $this->assertSame(200, $responses[1]->status());

        [$exception] = $this->factory->pool(function (Pool $pool): array {
            return [
                $pool->get('https://laravel.com'),
            ];
        });

        $this->assertInstanceOf(StrayRequestException::class, $exception);
        $this->assertSame('Attempted request to [https://laravel.com] without a matching fake.', $exception->getMessage());
    }

    public function testPreventingStrayRequests(): void
    {
        $this->assertFalse($this->factory->preventingStrayRequests());

        $this->factory->preventStrayRequests();

        $this->assertTrue($this->factory->preventingStrayRequests());
    }

    public function testAllowingStrayRequestUrls(): void
    {
        $this->assertFalse($this->factory->preventingStrayRequests());
        $this->assertTrue($this->factory->isAllowedRequestUrl('127.0.0.1'));

        $this->factory->preventStrayRequests();
        $this->assertFalse($this->factory->isAllowedRequestUrl('127.0.0.1'));
        $this->factory->allowStrayRequests([
            '127.0.0.1',
        ]);

        $this->assertTrue($this->factory->preventingStrayRequests());
        $this->assertTrue($this->factory->isAllowedRequestUrl('127.0.0.1'));
    }

    public function testItCanAddAuthorizationHeaderIntoRequestUsingBeforeSendingCallback(): void
    {
        $this->factory->fake();

        $this->factory->beforeSending(function (Request $request) {
            $requestLine = sprintf(
                '%s %s HTTP/%s',
                $request->toPsrRequest()->getMethod(),
                $request->toPsrRequest()->getUri()->withScheme('')->withHost(''),
                $request->toPsrRequest()->getProtocolVersion()
            );

            return $request->toPsrRequest()->withHeader('Authorization', 'Bearer '.$requestLine);
        })->get('http://foo.com/json');

        $this->factory->assertSent(function (Request $request): bool {
            return
                $request->url() === 'http://foo.com/json' &&
                $request->hasHeader('Authorization', 'Bearer GET /json HTTP/1.1');
        });
    }

    public function testItCanSetAllowMaxRedirects(): void
    {
        $request = new PendingRequest($this->factory);

        $request = $request->withOptions(['allow_redirects' => ['max' => 5]]);

        $this->assertSame(['connect_timeout' => 10, 'crypto_method' => 33, 'http_errors' => false, 'timeout' => 30, 'allow_redirects' => ['max' => 5]], $request->getOptions());

        $request = $request->maxRedirects(10);

        $this->assertSame(['connect_timeout' => 10, 'crypto_method' => 33, 'http_errors' => false, 'timeout' => 30, 'allow_redirects' => ['max' => 10]], $request->getOptions());
    }

    public function testPreventDuplicatedContentType(): void
    {
        $client = $this->factory->asJson();

        $this->assertSame('application/json', Arr::get($client->getOptions(), 'headers.Content-Type'));

        $client->asJson();
        $client->asJson();

        $this->assertSame('application/json', Arr::get($client->getOptions(), 'headers.Content-Type'));

        $client->contentType('foo');

        $this->assertSame('foo', Arr::get($client->getOptions(), 'headers.Content-Type'));
    }

    public function testItCanSubstituteUrlParams(): void
    {
        $this->factory->fake();

        $this->factory->withUrlParameters([
            'endpoint' => 'https://laravel.com',
            'page' => 'docs',
            'version' => '9.x',
            'thing' => 'validation',
        ])->get('{+endpoint}/{page}/{version}/{thing}');

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'https://laravel.com/docs/9.x/validation';
        });
    }

    public function testTheTransferStatsAreCustomizable(): void
    {
        $onStatsFunctionCalled = false;

        $stats = $this->factory
            ->withOptions([
                'on_stats' => function (TransferStats $stats) use (&$onStatsFunctionCalled): void {
                    $onStatsFunctionCalled = true;
                },
            ])
            ->get('http://example.com')
            ->handlerStats();

        $this->assertIsArray($stats);
        $this->assertNotEmpty($stats);
        $this->assertTrue($onStatsFunctionCalled);
    }

    public function testTheTransferStatsAreCustomizableOnFake(): void
    {
        $onStatsFunctionCalled = false;

        $this->factory
            ->fake()
            ->withOptions([
                'on_stats' => function (TransferStats $stats) use (&$onStatsFunctionCalled): void {
                    $onStatsFunctionCalled = true;
                },
            ])
            ->get('https://foo.bar')
            ->handlerStats();

        $this->assertTrue($onStatsFunctionCalled);
    }

    public function testItCanAddGlobalMiddleware(): void
    {
        Carbon::setTestNow(Carbon::today());
        $requests = [];
        $responses = [];
        $this->factory->fake(function ($r) use (&$requests) {
            $requests[] = $r;

            Carbon::setTestNow(Carbon::now()->addSeconds(6 * count($requests)));

            return $this->factory::response('expected content');
        });

        $this->factory->globalMiddleware(Middleware::mapRequest(function ($request) {
            // Test manipulating headers on outgoing request...
            return $request->withHeader('User-Agent', 'Laravel Framework/1.0')
                ->withAddedHeader('shared', 'global')
                ->withHeader('list', ['item-1', 'item-2'])
                ->withAddedHeader('list', ['item-3']);
        }))->globalMiddleware(Middleware::mapResponse(function ($response) use (&$requests) {
            // Test adding headers in incoming response..
            return $response->withHeader('X-Count', (string) count($requests));
        }))->globalMiddleware(function ($handler): Closure {
            // Test wrapping request in timing function...
            return function ($request, $options) use ($handler) {
                $startedAt = Carbon::now();

                return $handler($request, $options)->then(function (ResponseInterface $response) use ($startedAt) {
                    return $response->withHeader('X-Duration', "{$startedAt->diffInSeconds(Carbon::now())} seconds");
                });
            };
        });
        $responses[] = $this->factory->post('http://forge.laravel.com');
        $responses[] = $this->factory->withHeader('shared', 'local')->post('http://vapor.laravel.com');

        $this->assertCount(2, $requests);
        $this->assertCount(2, $responses);

        $this->assertSame(['Laravel Framework/1.0'], $requests[0]->header('User-Agent'));
        $this->assertSame(['item-1', 'item-2', 'item-3'], $requests[0]->header('list'));
        $this->assertSame(['global'], $requests[0]->header('shared'));
        $this->assertSame('1', $responses[0]->header('X-Count'));
        $this->assertSame('6 seconds', $responses[0]->header('X-Duration'));

        $this->assertSame(['Laravel Framework/1.0'], $requests[1]->header('User-Agent'));
        $this->assertSame(['item-1', 'item-2', 'item-3'], $requests[1]->header('list'));
        $this->assertSame(['local', 'global'], $requests[1]->header('shared'));
        $this->assertSame('2', $responses[1]->header('X-Count'));
        $this->assertSame('12 seconds', $responses[1]->header('X-Duration'));
    }

    public function testItCanAddGlobalRequestMiddleware(): void
    {
        $requests = [];
        $this->factory->fake(function ($r) use (&$requests) {
            $requests[] = $r;

            return Factory::response('expected content');
        });

        $this->factory->globalRequestMiddleware(function ($request) {
            return $request->withHeader('User-Agent', 'Laravel Framework/1.0');
        });
        $this->factory->post('http://forge.laravel.com');
        $this->factory->post('http://laravel.com');

        $this->assertSame(['Laravel Framework/1.0'], $requests[0]->header('User-Agent'));
        $this->assertSame(['Laravel Framework/1.0'], $requests[1]->header('User-Agent'));
    }

    public function testItCanAddGlobalResponseMiddleware(): void
    {
        $responses = [];
        $this->factory->fake(function ($r) use (&$request) {
            return Factory::response('expected content');
        });

        $this->factory->globalResponseMiddleware(function ($response) {
            return $response->withHeader('X-Foo', 'Bar');
        });
        $responses[] = $this->factory->post('http://forge.laravel.com');
        $responses[] = $this->factory->post('http://laravel.com');

        $this->assertSame('Bar', $responses[0]->header('X-Foo'));
        $this->assertSame('Bar', $responses[1]->header('X-Foo'));
    }

    public function testItCanGetTheGlobalMiddleware(): void
    {
        $this->factory->globalMiddleware($middleware = fn (): null => null);

        $this->assertEquals([$middleware], $this->factory->getGlobalMiddleware());
    }

    public function testItCanAddRequestMiddleware(): void
    {
        $requests = [];
        $this->factory->fake(function ($r) use (&$requests) {
            $requests[] = $r;

            return Factory::response('expected content');
        });

        $this->factory->withRequestMiddleware(function ($request) {
            return $request->withHeader('User-Agent', 'Laravel Framework/1.0');
        })->post('http://forge.laravel.com');
        $this->factory->post('http://laravel.com');

        $this->assertSame(['Laravel Framework/1.0'], $requests[0]->header('User-Agent'));
        $this->assertStringStartsWith('GuzzleHttp/', $requests[1]->header('User-Agent')[0]);
    }

    public function testItCanAddResponseMiddleware(): void
    {
        $responses = [];
        $this->factory->fake(function ($r) use (&$request) {
            return Factory::response('expected content');
        });

        $responses[] = $this->factory->withResponseMiddleware(function ($response) {
            return $response->withHeader('X-Foo', 'Bar');
        })->post('http://forge.laravel.com');
        $responses[] = $this->factory->post('http://laravel.com');

        $this->assertSame('Bar', $responses[0]->header('X-Foo'));
        $this->assertSame('', $responses[1]->header('X-Foo'));
    }

    public function testItReturnsResponse(): void
    {
        $this->factory->fake([
            '*' => $this->factory::response('expected content'),
        ]);

        $response = $this->factory->get('http://laravel.com');

        $this->assertInstanceOf(Response::class, $response);
        $this->assertSame('expected content', $response->body());
    }

    public function testItCanReturnCustomResponseClass(): void
    {
        $factory = new CustomFactory;

        $factory->fake([
            '*' => $factory::response('expected content'),
        ]);

        $response = $factory->get('http://laravel.fake');

        $this->assertInstanceOf(TestResponse::class, $response);
        $this->assertSame('expected content', $response->body());
    }

    public function testItCanHaveGlobalDefaultValues(): void
    {
        $factory = new Factory;
        $timeout = null;
        $allowRedirects = null;
        $headers = null;
        $factory->fake(function ($request, $options) use (&$timeout, &$allowRedirects, &$headers, $factory) {
            $timeout = $options['timeout'];
            $allowRedirects = $options['allow_redirects'];
            $headers = $request->headers();

            return $factory::response('');
        });

        $factory->get('https://laravel.com');
        $this->assertSame(30, $timeout);
        $this->assertSame(['max' => 5, 'protocols' => ['http', 'https'], 'strict' => false, 'referer' => false, 'track_redirects' => false], $allowRedirects);
        $this->assertNull($headers['X-Foo'] ?? null);

        $factory->globalOptions([
            'timeout' => 5,
            'allow_redirects' => false,
            'headers' => [
                'X-Foo' => 'true',
            ],
        ]);

        $factory->get('https://laravel.com');
        $this->assertSame(5, $timeout);
        $this->assertFalse($allowRedirects);
        $this->assertSame(['true'], $headers['X-Foo']);

        $factory->globalOptions(fn (): array => [
            'timeout' => 10,
            'headers' => [
                'X-Foo' => 'false',
                'X-Bar' => 'true',
            ],
        ]);

        $factory->get('https://laravel.com');
        $this->assertSame(10, $timeout);
        $this->assertSame(['max' => 5, 'protocols' => ['http', 'https'], 'strict' => false, 'referer' => false, 'track_redirects' => false], $allowRedirects);
        $this->assertSame(['false'], $headers['X-Foo']);
        $this->assertSame(['true'], $headers['X-Bar']);
    }

    public function testItCanCreatePendingRequest(): void
    {
        $factory = new Factory();

        $this->assertInstanceOf(PendingRequest::class, $factory->createPendingRequest());
    }

    public function testBatchNoCallbacks(): void
    {
        $this->factory->fake([
            'https://200.com' => $this->factory::response('OK', 200),
            'https://201.com' => $this->factory::response('Created', 201),
            'https://500.com' => $this->factory::response('Error', 500),
        ]);

        $batch = $this->factory->batch(function (Batch $batch): array {
            return [
                $batch->as('first')->get('https://200.com'),
                $batch->as('second')->get('https://201.com'),
                $batch->as('third')->get('https://500.com'),
            ];
        });

        $this->assertSame(3, $batch->totalRequests);
        $this->assertFalse($batch->finished());

        $responses = $batch->send();

        $this->assertSame(200, $responses['first']->status());
        $this->assertSame(201, $responses['second']->status());
        $this->assertSame(500, $responses['third']->status());

        $this->assertSame(3, $batch->totalRequests);
        $this->assertSame(0, $batch->pendingRequests);
        $this->assertSame(1, $batch->failedRequests);
        $this->assertTrue($batch->hasFailures());
        $this->assertTrue($batch->finished());
    }

    public function testBatchDefer(): void
    {
        $this->factory->fake([
            'https://200.com' => $this->factory::response('OK', 200),
            'https://201.com' => $this->factory::response('Created', 201),
            'https://500.com' => $this->factory::response('Error', 500),
        ]);

        $batch = $this->factory->batch(function (Batch $batch): array {
            return [
                $batch->as('first')->get('https://200.com'),
                $batch->as('second')->get('https://201.com'),
                $batch->as('third')->get('https://500.com'),
            ];
        });

        $this->assertSame(3, $batch->totalRequests);
        $this->assertFalse($batch->finished());

        $deferredCallback = $batch->defer();

        $this->assertInstanceOf(DeferredCallback::class, $deferredCallback);
        $this->assertFalse($batch->finished());
    }

    public function testCannotAddRequestsToInProgressBatch(): void
    {
        $this->expectException(BatchInProgressException::class);

        $this->factory->fake([
            'https://200.com' => $this->factory::response('OK', 200),
            'https://201.com' => $this->factory::response('Created', 201),
            'https://500.com' => $this->factory::response('Error', 500),
        ]);

        $this->factory->batch(function (Batch $batch): array {
            return [
                $batch->as('first')->get('https://200.com'),
                $batch->as('second')->get('https://201.com'),
            ];
        })->progress(function (Batch $batch, int|string $key, Response $response) use (&$progressCallbacks): void {
            $batch->as('third')->get('https://500.com');
        })->send();
    }

    public function testBatchBeforeHook(): void
    {
        $this->factory->fake([
            'https://200.com' => $this->factory::response('OK', 200),
            'https://201.com' => $this->factory::response('Created', 201),
        ]);

        $beforeCallback = false;

        $responses = $this->factory->batch(function (Batch $batch): array {
            return [
                $batch->as('first')->get('https://200.com'),
                $batch->as('second')->get('https://201.com'),
            ];
        })->before(function (Batch $batch) use (&$beforeCallback): void {
            $beforeCallback = true;
        })->send();

        $this->assertSame(200, $responses['first']->status());
        $this->assertSame(201, $responses['second']->status());
        $this->assertTrue($beforeCallback);
    }

    public function testBatchProgressHook(): void
    {
        $this->factory->fake([
            'https://200.com' => $this->factory::response('OK', 200),
            'https://201.com' => $this->factory::response('Created', 201),
            'https://500.com' => $this->factory::response('Error', 500),
        ]);

        $progressCallbacks = [];

        $responses = $this->factory->batch(function (Batch $batch): array {
            return [
                $batch->as('first')->get('https://200.com'),
                $batch->as('second')->get('https://201.com'),
                $batch->as('third')->get('https://500.com'),
            ];
        })->progress(function (Batch $batch, int|string $key, Response $response) use (&$progressCallbacks): void {
            $progressCallbacks[$key] = $response;
        })->send();

        $this->assertSame(200, $responses['first']->status());
        $this->assertSame(201, $responses['second']->status());
        $this->assertSame(500, $responses['third']->status());

        $this->assertCount(2, $progressCallbacks);
        $this->assertArrayHasKey('first', $progressCallbacks);
        $this->assertArrayHasKey('second', $progressCallbacks);
        $this->assertArrayNotHasKey('third', $progressCallbacks);

        $this->assertSame($responses['first'], $progressCallbacks['first']);
        $this->assertSame($responses['second'], $progressCallbacks['second']);
    }

    public function testBatchCatchHook(): void
    {
        $this->factory->fake([
            'https://200.com' => $this->factory::response('OK', 200),
            'https://201.com' => $this->factory::response('Created', 201),
            'https://500.com' => $this->factory::response('Error', 500),
        ]);

        $catchCallbacks = [];

        $responses = $this->factory->batch(function (Batch $batch): array {
            return [
                $batch->as('first')->get('https://200.com'),
                $batch->as('second')->get('https://201.com'),
                $batch->as('third')->get('https://500.com'),
            ];
        })->catch(function (Batch $batch, int|string $key, Response|RequestException $response) use (&$catchCallbacks): void {
            $catchCallbacks[$key] = $response;
        })->send();

        $this->assertSame(200, $responses['first']->status());
        $this->assertSame(201, $responses['second']->status());
        $this->assertSame(500, $responses['third']->status());

        $this->assertCount(1, $catchCallbacks);
        $this->assertArrayNotHasKey('first', $catchCallbacks);
        $this->assertArrayNotHasKey('second', $catchCallbacks);
        $this->assertArrayHasKey('third', $catchCallbacks);

        $this->assertSame($responses['third'], $catchCallbacks['third']);
    }

    public function testBatchCatchHookIsCalledWhenThrowingRequestExceptions(): void
    {
        $this->factory->fake([
            'https://200.com' => $this->factory::response('OK', 200),
            'https://500.com' => $this->factory::response('Error', 500),
        ]);

        $catchCallbacks = [];
        $thenCalled = false;

        $batch = $this->factory->batch(function (Batch $batch): array {
            return [
                $batch->as('first')->get('https://200.com'),
                $batch->as('second')->throw()->get('https://500.com'),
                $batch->as('third')->retry(2)->get('https://500.com'),
            ];
        })->catch(function (Batch $batch, int|string $key, Response|RequestException $response) use (&$catchCallbacks): void {
            $catchCallbacks[$key] = $response;
        })->then(function () use (&$thenCalled): void {
            $thenCalled = true;
        });

        $responses = $batch->send();

        $this->assertSame(200, $responses['first']->status());
        $this->assertInstanceOf(RequestException::class, $responses['second']);
        $this->assertInstanceOf(RequestException::class, $responses['third']);

        $this->assertSame(2, $batch->failedRequests);
        $this->assertTrue($batch->hasFailures());
        $this->assertFalse($thenCalled);

        $this->assertCount(2, $catchCallbacks);
        $this->assertArrayNotHasKey('first', $catchCallbacks);
        $this->assertSame($responses['second'], $catchCallbacks['second']);
        $this->assertSame($responses['third'], $catchCallbacks['third']);
    }

    public function testBatchThenHookIsCalled(): void
    {
        $this->factory->fake([
            'https://200.com' => $this->factory::response('OK', 200),
            'https://201.com' => $this->factory::response('Created', 201),
        ]);

        $thenCallback = [];

        $responses = $this->factory->batch(function (Batch $batch): array {
            return [
                $batch->as('first')->get('https://200.com'),
                $batch->as('second')->get('https://201.com'),
            ];
        })->then(function (Batch $batch, array $results) use (&$thenCallback): void {
            $thenCallback = $results;
        })->send();

        $this->assertSame(200, $responses['first']->status());
        $this->assertSame(201, $responses['second']->status());

        $this->assertCount(2, $thenCallback);
        $this->assertArrayHasKey('first', $thenCallback);
        $this->assertArrayHasKey('second', $thenCallback);

        $this->assertSame($responses['first'], $thenCallback['first']);
        $this->assertSame($responses['second'], $thenCallback['second']);
    }

    public function testBatchThenHookIsNotCalled(): void
    {
        $this->factory->fake([
            'https://200.com' => $this->factory::response('OK', 200),
            'https://500.com' => $this->factory::response('Error', 500),
        ]);

        $thenCallback = [];

        $responses = $this->factory->batch(function (Batch $batch): array {
            return [
                $batch->as('first')->get('https://200.com'),
                $batch->as('second')->get('https://500.com'),
            ];
        })->then(function (Batch $batch, array $results) use (&$thenCallback): void {
            $thenCallback = $results;
        })->send();

        $this->assertSame(200, $responses['first']->status());
        $this->assertSame(500, $responses['second']->status());

        $this->assertCount(0, $thenCallback);
    }

    public function testBatchFinallyHookIsCalledWithoutErrors(): void
    {
        $this->factory->fake([
            'https://200.com' => $this->factory::response('OK', 200),
            'https://201.com' => $this->factory::response('Created', 201),
        ]);

        $finallyCallback = [];

        $responses = $this->factory->batch(function (Batch $batch): array {
            return [
                $batch->as('first')->get('https://200.com'),
                $batch->as('second')->get('https://201.com'),
            ];
        })->finally(function (Batch $batch, array $results) use (&$finallyCallback): void {
            $finallyCallback = $results;
        })->send();

        $this->assertSame(200, $responses['first']->status());
        $this->assertSame(201, $responses['second']->status());

        $this->assertCount(2, $finallyCallback);
        $this->assertArrayHasKey('first', $finallyCallback);
        $this->assertArrayHasKey('second', $finallyCallback);

        $this->assertSame($responses['first'], $finallyCallback['first']);
        $this->assertSame($responses['second'], $finallyCallback['second']);
    }

    public function testBatchFinallyHookIsCalledWithErrors(): void
    {
        $this->factory->fake([
            'https://200.com' => $this->factory::response('OK', 200),
            'https://500.com' => $this->factory::response('Error', 500),
        ]);

        $finallyCallback = [];

        $responses = $this->factory->batch(function (Batch $batch): array {
            return [
                $batch->as('first')->get('https://200.com'),
                $batch->as('second')->get('https://500.com'),
            ];
        })->finally(function (Batch $batch, array $results) use (&$finallyCallback): void {
            $finallyCallback = $results;
        })->send();

        $this->assertSame(200, $responses['first']->status());
        $this->assertSame(500, $responses['second']->status());

        $this->assertCount(2, $finallyCallback);
        $this->assertArrayHasKey('first', $finallyCallback);
        $this->assertArrayHasKey('second', $finallyCallback);

        $this->assertSame($responses['first'], $finallyCallback['first']);
        $this->assertSame($responses['second'], $finallyCallback['second']);
    }

    public function testBatchConcurrency(): void
    {
        $this->factory->fake([
            'https://200.com' => $this->factory::response('OK', 200),
            'https://201.com' => $this->factory::response('Created', 201),
            'https://202.com' => $this->factory::response('Accepted', 202),
            'https://203.com' => $this->factory::response('Non-Authoritative Information', 203),
        ]);

        $executionOrder = [];

        $batch = $this->factory->batch(function (Batch $batch): array {
            return [
                $batch->as('first')->get('https://200.com'),
                $batch->as('second')->get('https://201.com'),
                $batch->as('third')->get('https://202.com'),
                $batch->as('fourth')->get('https://203.com'),
            ];
        })->progress(function (Batch $batch, int|string $key, Response $response) use (&$executionOrder): void {
            $executionOrder[] = $key;
        })->concurrency(2);

        $this->assertSame(4, $batch->totalRequests);

        $responses = $batch->send();

        $this->assertSame(200, $responses['first']->status());
        $this->assertSame(201, $responses['second']->status());
        $this->assertSame(202, $responses['third']->status());
        $this->assertSame(203, $responses['fourth']->status());

        $this->assertSame(4, $batch->totalRequests);
        $this->assertSame(0, $batch->pendingRequests);
        $this->assertSame(0, $batch->failedRequests);
    }

    public static function methodsReceivingArrayableDataProvider(): array
    {
        return [
            'patch' => ['patch'],
            'put' => ['put'],
            'post' => ['post'],
            'delete' => ['delete'],
        ];
    }

    public static function invalidHeaderValuesProvider(): array
    {
        return [
            'object' => [new stdClass],
            'resource' => [fopen('php://temp', 'r')],
            'array with object' => [['valid', new stdClass]],
            'array with resource' => [['valid', fopen('php://temp', 'r')]],
            'array with nested array' => [['valid', ['nested']]],
        ];
    }

    public static function invalidMultipartHeaderValuesProvider(): array
    {
        return [
            'array' => [['nested']],
            'object' => [new stdClass],
            'resource' => [fopen('php://temp', 'r')],
        ];
    }

    public static function invalidFakeResponseHeaderValuesProvider(): array
    {
        return [
            'object' => [new stdClass],
            'resource' => [fopen('php://temp', 'r')],
            'array with object' => [['valid', new stdClass]],
            'array with resource' => [['valid', fopen('php://temp', 'r')]],
            'array with nested array' => [['valid', ['nested']]],
        ];
    }

    public function testAfterResponse(): void
    {
        $this->factory->fake([
            'http://200.com*' => $this->factory::response('OK'),
        ]);

        $response = $this->factory
            ->afterResponse(fn (Response $response): TestResponse => new TestResponse($response->toPsrResponse()))
            ->afterResponse(fn (): string => 'abc')
            ->afterResponse(function ($response, $request): void {
                $this->assertInstanceOf(TestResponse::class, $response);
                $this->assertInstanceOf(Request::class, $request);
                $this->assertSame('http://200.com', (string) $request->url());
            })
            ->afterResponse(fn (Response $r): Response => new Response($r->toPsrResponse()->withBody(Utils::streamFor(strtolower($r->body())))))
            ->get('http://200.com');

        $this->assertInstanceOf(Response::class, $response);
        $this->assertSame('ok', $response->body());
    }

    public function testAfterResponseWithThrows(): void
    {
        $this->factory->fake([
            'http://500.com*' => $this->factory::response('oh no', 500),
        ]);

        try {
            $this->factory->throw()
                ->afterResponse(fn ($response): TestResponse => new TestResponse($response->toPsrResponse()))
                ->post('http://500.com');
        } catch (RequestException $e) {
            $this->assertInstanceOf(TestResponse::class, $e->response);
        }
    }

    public function testAfterResponseWithAsync(): void
    {
        $this->factory->fake([
            'http://200.com*' => $this->factory::response('OK', 200),
            'http://401.com*' => $this->factory::response('Unauthorized.', 401),
        ]);

        $requestReceived = null;

        $o = $this->factory->pool(function (Pool $pool) use (&$requestReceived): void {
            $pool->as('200')->afterResponse(function (Response $response, Request $request) use (&$requestReceived): TestResponse {
                $requestReceived = $request;

                return new TestResponse($response->toPsrResponse());
            })->get('http://200.com');
            $pool->as('401-throwing')->throw()->afterResponse(fn (Response $response): TestResponse => new TestResponse($response->toPsrResponse()))->get('http://401.com');
            $pool->as('401-response')->afterResponse(fn (Response $response): TestResponse => new TestResponse($response->toPsrResponse()->withBody(Utils::streamFor('different'))))->get('http://401.com');
        }, 0);

        $this->assertInstanceOf(TestResponse::class, $o['200']);
        $this->assertInstanceOf(Request::class, $requestReceived);
        $this->assertSame('http://200.com', (string) $requestReceived->url());
        $this->assertInstanceOf(TestResponse::class, $o['401-response']);
        $this->assertSame('different', $o['401-response']->body());
        $this->assertInstanceOf(RequestException::class, $o['401-throwing']);
        $this->assertInstanceOf(TestResponse::class, $o['401-throwing']->response);
    }

    public function testRespectsDefaultFlags(): void
    {
        Response::$defaultJsonDecodingFlags = JSON_BIGINT_AS_STRING;

        // Create a response with a big integer that exceeds PHP_INT_MAX
        $bigInt = '9223372036854775808';
        $body = '{"value":'.$bigInt.'}';

        $response = new Response(Factory::psr7Response($body));

        // With JSON_BIGINT_AS_STRING, it should be the exact string
        $this->assertSame($bigInt, $response->json('value'));
        $this->assertSame($bigInt, $response->object()->value);
        $this->assertSame($bigInt, $response->collect('value')->first());
        $this->assertSame($bigInt, $response->fluent()->get('value'));

        // Default json_decode behavior (flags=0), big integers become floats (losing precision)
        $this->assertIsFloat($response->json('value', null, 0));
        $this->assertIsFloat($response->object(0)->value);
        $this->assertIsFloat($response->collect('value', 0)->first());
        $this->assertIsFloat($response->fluent(flags: 0)->get('value'));
    }

    public function testJsonDecodingIsCachedWhenFlagsMatch(): void
    {
        Response::$defaultJsonDecodingFlags = JSON_BIGINT_AS_STRING;

        $response = new BodyTrackingResponse(Factory::psr7Response('{"foo":"bar"}'));

        // First call decodes with default (JSON_BIGINT_AS_STRING)
        $response->json();
        $this->assertSame(1, $response->bodyCallCount);

        // Second call with same (null) flags uses cache
        $response->json();
        $this->assertSame(1, $response->bodyCallCount);

        // Explicit flags matching default still uses cache
        $response->json(flags: JSON_BIGINT_AS_STRING);
        $this->assertSame(1, $response->bodyCallCount);

        // Different flags triggers re-decode
        $response->json(flags: 0);
        $this->assertSame(2, $response->bodyCallCount);

        // Same explicit flags uses cache
        $response->json(flags: 0);
        $this->assertSame(2, $response->bodyCallCount);

        // Null flags means "use default", cached flags differ, so re-decode
        $response->json();
        $this->assertSame(3, $response->bodyCallCount);
    }

    public function testJsonDecodingIsCachedForFalsyPayloads(): void
    {
        $payloads = [
            ['[]', []],
            ['false', false],
            ['0', 0],
            ['null', null],
            ['""', ''],
        ];

        foreach ($payloads as [$body, $expected]) {
            $response = new BodyTrackingResponse(Factory::psr7Response($body));

            // First call decodes and caches
            $this->assertSame($expected, $response->json());
            $this->assertSame(1, $response->bodyCallCount, "Failed for body: $body");

            // Subsequent calls use cache (body() not called again)
            $this->assertSame($expected, $response->json());
            $this->assertSame(1, $response->bodyCallCount, "body() called again for falsy payload: $body");

            // Third call to be sure
            $this->assertSame($expected, $response->json());
            $this->assertSame(1, $response->bodyCallCount, "body() called again for falsy payload: $body");
        }
    }

    public function testJsonDecodingWithFalsyPayloadRespectsFlags(): void
    {
        $response = new BodyTrackingResponse(Factory::psr7Response('0'));

        // First call decodes with default flags
        $this->assertSame(0, $response->json());
        $this->assertSame(1, $response->bodyCallCount);

        // Different flags triggers re-decode
        $response->json(flags: JSON_BIGINT_AS_STRING);
        $this->assertSame(2, $response->bodyCallCount);

        // Same flags uses cache
        $response->json(flags: JSON_BIGINT_AS_STRING);
        $this->assertSame(2, $response->bodyCallCount);
    }

    public function testJsonDecodingWithEmptyArrayRespectsKeyAccess(): void
    {
        $response = new BodyTrackingResponse(Factory::psr7Response('[]'));

        // Accessing a key on an empty array returns default
        $this->assertNull($response->json('missing'));
        $this->assertSame('fallback', $response->json('missing', 'fallback'));

        // body() should only be called once
        $response->json();
        $this->assertSame(1, $response->bodyCallCount);
    }

    public function testNetworkExceptionIsConvertedToConnectionException(): void
    {
        if (! class_exists(NetworkException::class)) {
            $this->markTestSkipped('NetworkException requires guzzlehttp/guzzle ^8.0.');
        }

        $this->expectException(ConnectionException::class);
        $this->expectExceptionMessage('Network error');

        $pendingRequest = new PendingRequest();

        $pendingRequest->setHandler(function (): void {
            throw new NetworkException(
                'Network error',
                new GuzzleRequest('GET', 'https://network-error.laravel.example')
            );
        });

        $pendingRequest->get('https://network-error.laravel.example');
    }

    public function testNetworkExceptionInPoolIsConsideredConnectionException(): void
    {
        if (! class_exists(NetworkException::class)) {
            $this->markTestSkipped('NetworkException requires guzzlehttp/guzzle ^8.0.');
        }

        $networkException = new NetworkException('Network error', new GuzzleRequest('GET', '/'));

        $this->factory->fake([
            'network-error.com' => new RejectedPromise($networkException),
        ]);

        $responses = $this->factory->pool(function (Pool $pool): array {
            return [
                $pool->get('network-error.com'),
            ];
        });

        $this->assertInstanceOf(ConnectionException::class, $responses[0]);
        $this->assertSame($networkException, $responses[0]->getPrevious());
    }

    public function testUrlsWithoutTemplateExpressionsAreNotExpanded(): void
    {
        $this->factory->fake();

        $this->factory->withUrlParameters(['page' => 'docs'])->get('https://laravel.com/docs');

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'https://laravel.com/docs';
        });
    }

    public function testUrlsWithBracesAreNotExpandedWithoutUrlParameters(): void
    {
        $this->factory->fake();

        $this->factory->get('https://api.test/posts?where={"status":"open"}');
        $this->factory->get('https://api.test/files/{draft}.txt');

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'https://api.test/posts?where=%7B%22status%22:%22open%22%7D'
                && $request['where'] === '{"status":"open"}';
        });

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'https://api.test/files/%7Bdraft%7D.txt';
        });
    }

    public function testUrlsWithTemplateExpressionsAreStillExpanded(): void
    {
        $this->factory->fake();

        $this->factory->withUrlParameters([
            'endpoint' => 'https://laravel.com',
            'page' => 'docs',
        ])->get('{+endpoint}/{page}');

        $this->factory->assertSent(function (Request $request): bool {
            return $request->url() === 'https://laravel.com/docs';
        });
    }
}

class CustomFactory extends Factory
{
    protected function newPendingRequest()
    {
        return new class extends PendingRequest
        {
            protected function newResponse($response)
            {
                return new TestResponse($response);
            }
        };
    }
}

class TestResponse extends Response
{
}

class BodyTrackingResponse extends Response
{
    public int $bodyCallCount = 0;

    public function body()
    {
        $this->bodyCallCount++;

        return parent::body();
    }
}
