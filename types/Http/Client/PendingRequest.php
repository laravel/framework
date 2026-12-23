<?php

use Illuminate\Http\Client\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

use function PHPStan\Testing\assertType;

foreach (['get', 'post', 'put', 'patch', 'delete', 'head'] as $method) {
    assertType('Illuminate\Http\Client\Response', Http::createPendingRequest()->$method('/foo'));
    assertType('GuzzleHttp\Promise\PromiseInterface', Http::createPendingRequest()->async()->$method('/foo'));
}

$stub = fn (Request $request) => Http::response();

assertType('Illuminate\Http\Client\PendingRequest<true>', Http::createPendingRequest()->stub($stub));
assertType('Illuminate\Http\Client\PendingRequest<true>', Http::createPendingRequest()->stub([$stub]));
assertType('Illuminate\Http\Client\PendingRequest<true>', Http::createPendingRequest()->stub(new Collection([$stub])));
