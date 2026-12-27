<?php

namespace Illuminate\Routing;

use Illuminate\Contracts\Routing\UrlRoutable;
use Illuminate\Routing\Exceptions\UrlGenerationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Stringable;

use function array_slice;
use function count;
use function Illuminate\Support\enum_value;
use function is_null;
use function is_string;

class RouteUrlGenerator
{
    /**
     * The named parameter defaults.
     *
     * @var array
     */
    public $defaultParameters = [];

    /**
     * Characters that should not be URL-encoded.
     *
     * @var array
     */
    public $dontEncode = [
        '%2F' => '/',
        '%40' => '@',
        '%3A' => ':',
        '%3B' => ';',
        '%2C' => ',',
        '%3D' => '=',
        '%2B' => '+',
        '%21' => '!',
        '%2A' => '*',
        '%7C' => '|',
        '%3F' => '?',
        '%26' => '&',
        '%23' => '#',
        '%25' => '%',
    ];

    /**
     * Create a new Route URL generator.
     *
     * @param  \Illuminate\Routing\UrlGenerator  $url  The URL generator instance.
     * @param  \Illuminate\Http\Request  $request  The request instance.
     */
    public function __construct(
        protected $url,
        protected $request,
    ) {
    }

    /**
     * Generate a URL for the given route.
     *
     * @param  \Illuminate\Routing\Route  $route
     * @param  array  $parameters
     * @param  bool  $absolute
     * @return string
     *
     * @throws \Illuminate\Routing\Exceptions\UrlGenerationException
     */
    public function to($route, $parameters = [], $absolute = false)
    {
        $parameters = $this->formatParameters($route, $parameters);

        $domain = $this->getRouteDomain($route, $parameters);

        // First we will construct the entire URI including the root and query string. Once it
        // has been constructed, we'll make sure we don't have any missing parameters or we
        // will need to throw the exception to let the developers know one was not given.
        $uri = $this->addQueryString($this->url->format(
            $root = $this->replaceRootParameters($route, $domain, $parameters),
            $this->replaceRouteParameters($route->uri(), $parameters),
            $route
        ), $parameters);

        if (preg_match_all('/{(.*?)}/', $uri, $matchedMissingParameters)) {
            throw UrlGenerationException::forMissingParameters($route, $matchedMissingParameters[1]);
        }

        // Once we have ensured that there are no missing parameters in the URI we will encode
        // the URI and prepare it for returning to the developer. If the URI is supposed to
        // be absolute, we will return it as-is. Otherwise we will remove the URL's root.
        $uri = strtr(rawurlencode($uri), $this->dontEncode);

        if (! $absolute) {
            $uri = preg_replace('#^(//|[^/?])+#', '', $uri);

            if ($base = $this->request->getBaseUrl()) {
                $uri = preg_replace('#^'.preg_quote($base, '#').'#i', '', $uri);
            }

            return '/'.ltrim($uri, '/');
        }

        return $uri;
    }

    /**
     * Get the formatted domain for a given route.
     *
     * @param  \Illuminate\Routing\Route  $route
     * @param  array  $parameters
     * @return string|null
     */
    protected function getRouteDomain($route, &$parameters)
    {
        return $route->getDomain() ? $this->formatDomain($route, $parameters) : null;
    }

    /**
     * Format the domain and port for the route and request.
     *
     * @param  \Illuminate\Routing\Route  $route
     * @param  array  $parameters
     * @return string
     */
    protected function formatDomain($route, &$parameters)
    {
        return $this->addPortToDomain(
            $this->getRouteScheme($route).$route->getDomain()
        );
    }

    /**
     * Get the scheme for the given route.
     *
     * @param  \Illuminate\Routing\Route  $route
     * @return string
     */
    protected function getRouteScheme($route)
    {
        if ($route->httpOnly()) {
            return 'http://';
        } elseif ($route->httpsOnly()) {
            return 'https://';
        }

        return $this->url->formatScheme();
    }

    /**
     * Add the port to the domain if necessary.
     *
     * @param  string  $domain
     * @return string
     */
    protected function addPortToDomain($domain)
    {
        $secure = $this->request->isSecure();

        $port = (int) $this->request->getPort();

        return ($secure && $port === 443) || (! $secure && $port === 80)
            ? $domain
            : $domain.':'.$port;
    }

    /**
     * Format the array of route parameters.
     *
     * @param  mixed  $parameters
     * @return array
     */
    protected function formatParameters(Route $route, $parameters)
    {
        $parameters = $this->resolvePositionalParameters($route, Arr::wrap($parameters));

        $parameters = $this->resolveBindingFields($route, $parameters);

        array_walk_recursive($parameters, function (&$item): void {
            $item = enum_value($item);
        });

        return $this->url->formatParameters($parameters);
    }

    /**
     * Match the given parameters to the route parameters, applying any defaults.
     *
     * @return array
     */
    protected function resolvePositionalParameters(Route $route, array $parameters)
    {
        $bindings = [];
        $required = [];
        $defaults = [];

        $optional = $route->getOptionalParameterNames();

        foreach ($route->parameterNames() as $index => $name) {
            $field = $route->bindingFieldFor($name);

            $defaults[$name] = $this->defaultParameters[$field ? "$name:$field" : $name] ?? null;

            if (isset($parameters[$name])) {
                $bindings[$name] = $parameters[$name];

                unset($parameters[$name]);

                continue;
            }

            $bindings[$name] = '';

            if (! isset($defaults[$name]) && ! isset($optional[$name])) {
                $required[$index] = $name;
            }
        }

        // Named parameters that don't have route parameters will be used for query string...
        $query = array_filter($parameters, is_string(...), ARRAY_FILTER_USE_KEY);

        $positional = array_values(array_diff_key($parameters, $query));

        $targets = $this->getPositionalParameterTargets($bindings, $required, count($positional));

        foreach ($targets as $index => $name) {
            $bindings[$name] = $positional[$index];
        }

        foreach ($bindings as $name => $value) {
            if ($value === '' && isset($defaults[$name])) {
                $bindings[$name] = $defaults[$name];
            }
        }

        // Any remaining positional values are unnamed query string parameters...
        return array_merge($bindings, $query, array_slice($positional, count($targets)));
    }

    /**
     * Get the names of the route parameters that should receive the positional parameters.
     *
     * @param  array<string, mixed>  $bindings
     * @param  array<int, string>  $required
     * @return list<string>
     */
    protected function getPositionalParameterTargets(array $bindings, array $required, int $count)
    {
        if ($count === 0) {
            return [];
        }

        if ($count === count($required)) {
            return array_values($required);
        }

        $available = array_keys($bindings, '', true);

        if ($count >= count($available)) {
            return $available;
        }

        // If every empty parameter has a default value, fill the rightmost ones...
        if ($required === []) {
            return array_slice($available, -$count);
        }

        // Otherwise, start from the first required parameter, or earlier if the values wouldn't fit...
        $offset = min(array_key_first($required), count($available) - $count);

        return array_slice(array_keys(array_slice($bindings, $offset), '', true), 0, $count);
    }

    /**
     * Resolve the custom binding fields of the routable parameters.
     *
     * @return array
     */
    protected function resolveBindingFields(Route $route, array $parameters)
    {
        return Collection::wrap($parameters)->map(function ($value, $key) use ($route) {
            return $value instanceof UrlRoutable && $route->bindingFieldFor($key)
                ? $value->{$route->bindingFieldFor($key)}
                : $value;
        })->all();
    }

    /**
     * Replace the parameters on the root path.
     *
     * @param  \Illuminate\Routing\Route  $route
     * @param  string  $domain
     * @param  array  $parameters
     * @return string
     */
    protected function replaceRootParameters($route, $domain, &$parameters)
    {
        $scheme = $this->getRouteScheme($route);

        return $this->replaceRouteParameters(
            $this->url->formatRoot($scheme, $domain), $parameters
        );
    }

    /**
     * Replace all of the wildcard parameters for a route path.
     *
     * @param  string  $path
     * @return string
     */
    protected function replaceRouteParameters($path, array &$parameters)
    {
        $path = $this->replaceNamedParameters($path, $parameters);

        $path = preg_replace_callback('/\{.*?\}/', function ($match) use (&$parameters) {
            // Reset only the numeric keys...
            $parameters = array_merge($parameters);

            return (! isset($parameters[0]) && ! str_ends_with($match[0], '?}'))
                ? $match[0]
                : $this->encodeParameter(Arr::pull($parameters, 0));
        }, $path);

        return trim(preg_replace('/\{.*?\?\}/', '', $path), '/');
    }

    /**
     * Replace all of the named parameters in the path.
     *
     * @param  string  $path
     * @param  array  $parameters
     * @return string
     */
    protected function replaceNamedParameters($path, &$parameters)
    {
        return preg_replace_callback('/\{(.*?)(\?)?\}/', function ($m) use (&$parameters) {
            if (isset($parameters[$m[1]]) && $parameters[$m[1]] !== '') {
                return $this->encodeParameter(Arr::pull($parameters, $m[1]));
            } elseif (isset($this->defaultParameters[$m[1]])) {
                return $this->encodeParameter($this->defaultParameters[$m[1]]);
            } elseif (isset($parameters[$m[1]])) {
                Arr::pull($parameters, $m[1]);
            }

            return $m[0];
        }, $path);
    }

    /**
     * Encode a parameter value that is being substituted into a route URI.
     *
     * Values wrapped in an EncodedParameter are already URL-encoded and are used as-is.
     *
     * @param  mixed  $value
     * @return mixed
     */
    protected function encodeParameter($value)
    {
        if ($value instanceof EncodedParameter) {
            return $value->value();
        }

        return is_string($value) || $value instanceof Stringable
            ? strtr((string) $value, ['%' => '%25', '?' => '%3F', '#' => '%23'])
            : $value;
    }

    /**
     * Add a query string to the URI.
     *
     * @param  string  $uri
     * @return mixed
     */
    protected function addQueryString($uri, array $parameters)
    {
        // If the URI has a fragment we will move it to the end of this URI since it will
        // need to come after any query string that may be added to the URL else it is
        // not going to be available. We will remove it then append it back on here.
        if (! is_null($fragment = parse_url($uri, PHP_URL_FRAGMENT))) {
            $uri = preg_replace('/#.*/', '', $uri);
        }

        $uri .= $this->getRouteQueryString($parameters);

        return is_null($fragment) ? $uri : $uri."#{$fragment}";
    }

    /**
     * Get the query string for a given route.
     *
     * @return string
     */
    protected function getRouteQueryString(array $parameters)
    {
        // First we will get all of the string parameters that are remaining after we
        // have replaced the route wildcards. We'll then build a query string from
        // these string parameters then use it as a starting point for the rest.
        if ($parameters === []) {
            return '';
        }

        $query = Arr::query(
            $keyed = $this->getStringParameters($parameters)
        );

        // Lastly, if there are still parameters remaining, we will fetch the numeric
        // parameters that are in the array and add them to the query string or we
        // will make the initial query string if it wasn't started with strings.
        if (count($keyed) < count($parameters)) {
            $query .= '&'.implode(
                '&', array_map(
                    fn ($value) => $value instanceof EncodedParameter
                        ? $value->value()
                        : rawurlencode((string) $value),
                    $this->getNumericParameters($parameters)
                )
            );
        }

        $query = trim($query, '&');

        return $query === '' ? '' : "?{$query}";
    }

    /**
     * Get the string parameters from a given list.
     *
     * @return array
     */
    protected function getStringParameters(array $parameters)
    {
        return array_filter($parameters, is_string(...), ARRAY_FILTER_USE_KEY);
    }

    /**
     * Get the numeric parameters from a given list.
     *
     * @return array
     */
    protected function getNumericParameters(array $parameters)
    {
        return array_filter($parameters, is_numeric(...), ARRAY_FILTER_USE_KEY);
    }

    /**
     * Set the default named parameters used by the URL generator.
     *
     * @return void
     */
    public function defaults(array $defaults)
    {
        $this->defaultParameters = array_merge(
            $this->defaultParameters, $defaults
        );
    }
}
