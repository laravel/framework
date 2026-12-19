<?php

namespace Illuminate\Http\Middleware;

use Closure;
use Fruitcake\Cors\CorsService;
use Illuminate\Contracts\Container\Container;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

use function is_string;

class HandleCors
{
    /**
     * The container instance.
     *
     * @var \Illuminate\Contracts\Container\Container
     */
    protected $container;

    /**
     * The CORS service instance.
     *
     * @var \Fruitcake\Cors\CorsService
     */
    protected $cors;

    /**
     * All of the registered skip callbacks.
     *
     * @var array<int, \Closure(\Illuminate\Http\Request): bool>
     */
    protected static $skipCallbacks = [];

    /**
     * Create a new middleware instance.
     */
    public function __construct(Container $container, CorsService $cors)
    {
        $this->container = $container;
        $this->cors = $cors;
    }

    /**
     * Handle the incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function handle($request, Closure $next)
    {
        foreach (static::$skipCallbacks as $callback) {
            if ($callback($request)) {
                return $next($request);
            }
        }

        if (! $this->hasMatchingPath($request)) {
            return $next($request);
        }

        $this->cors->setOptions($this->container['config']->get('cors', []));

        if ($this->cors->isPreflightRequest($request)) {
            $response = $this->cors->handlePreflightRequest($request);

            $this->cors->varyHeader($response, 'Access-Control-Request-Method');

            return $response;
        }

        $response = $next($request);

        if ($request->getMethod() === 'OPTIONS') {
            $this->cors->varyHeader($response, 'Access-Control-Request-Method');
        }

        return $this->cors->addActualRequestHeaders($response, $request);
    }

    /**
     * Get the path from the configuration to determine if the CORS service should run.
     */
    protected function hasMatchingPath(Request $request): bool
    {
        $paths = $this->getPathsByHost($request->getHost());

        if ($paths === []) {
            return false;
        }

        $path = $request->decodedPath();

        foreach ($paths as $pattern) {
            if ($pattern !== '/') {
                $pattern = trim($pattern, '/');
            }

            if ($this->matchesPath($pattern, $request, $path)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Determine if the request URL or path matches the given CORS path pattern.
     */
    protected function matchesPath(string $pattern, Request $request, string $path): bool
    {
        if ($pattern === '*' || $pattern === $path) {
            return true;
        }

        if (! str_contains($pattern, '\\')) {
            if (! str_contains($pattern, '*')) {
                return str_contains($pattern, '://') && $pattern === $request->fullUrl();
            }

            if (substr_count($pattern, '*') === 1 && str_ends_with($pattern, '*')) {
                $prefix = substr($pattern, 0, -1);

                return str_starts_with($path, $prefix)
                    || (str_contains($prefix, '://') && str_starts_with($request->fullUrl(), $prefix));
            }
        }

        return Str::is($pattern, $path) || Str::is($pattern, $request->fullUrl());
    }

    /**
     * Get the CORS paths for the given host.
     *
     * @return array
     */
    protected function getPathsByHost(string $host)
    {
        $paths = $this->container['config']->get('cors.paths', []);

        if (isset($paths[$host])) {
            return $paths[$host];
        }

        $filtered = [];

        foreach ($paths as $path) {
            if (is_string($path)) {
                $filtered[] = $path;
            }
        }

        return $filtered;
    }

    /**
     * Register a callback that instructs the middleware to be skipped.
     *
     * @return void
     */
    public static function skipWhen(Closure $callback)
    {
        static::$skipCallbacks[] = $callback;
    }

    /**
     * Flush the middleware's global state.
     *
     * @return void
     */
    public static function flushState()
    {
        static::$skipCallbacks = [];
    }
}
