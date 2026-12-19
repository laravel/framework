<?php

namespace Illuminate\Tests\Routing;

use Illuminate\Container\Container;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Pipeline;
use PHPUnit\Framework\TestCase;

class RoutingPipelineTest extends TestCase
{
    public function testResponsesAreNotConvertedAgainAtEveryStage(): void
    {
        foreach ([new JsonResponse(['a' => 1]), new RedirectResponse('/'), new Response('ok')] as $response) {
            $container = new RoutingPipelineTestContainer;

            $result = (new Pipeline($container))
                ->send(new Request)
                ->through([RoutingPipelineTestStage::class, RoutingPipelineTestStage::class, RoutingPipelineTestStage::class])
                ->then(fn () => $response);

            $this->assertSame($response, $result);
            $this->assertSame(0, $container->requestResolutions);
        }
    }

    public function testResponsableReturnValuesAreStillConvertedAtEveryStage(): void
    {
        $container = new RoutingPipelineTestContainer;
        $converted = RoutingPipelineTestResponsableStage::$converted = new Response('converted');

        $result = (new Pipeline($container))
            ->send(new Request)
            ->through([RoutingPipelineTestResponsableStage::class])
            ->then(fn () => new Response('inner'));

        $this->assertSame($converted, $result);
        $this->assertSame(1, $container->requestResolutions);
    }
}

class RoutingPipelineTestStage
{
    public function handle($request, $next)
    {
        return $next($request);
    }
}

class RoutingPipelineTestResponsableStage
{
    public static $converted;

    public function handle($request, $next)
    {
        return new class(static::$converted) implements Responsable
        {
            public function __construct(private $response)
            {
                //
            }

            public function toResponse($request)
            {
                return $this->response;
            }
        };
    }
}

class RoutingPipelineTestContainer extends Container
{
    public int $requestResolutions = 0;

    public function make($abstract, array $parameters = [])
    {
        if ($abstract === Request::class) {
            $this->requestResolutions++;

            return new Request;
        }

        return parent::make($abstract, $parameters);
    }
}
