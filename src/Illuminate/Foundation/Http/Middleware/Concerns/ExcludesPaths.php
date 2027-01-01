<?php

namespace Illuminate\Foundation\Http\Middleware\Concerns;

use Illuminate\Support\Str;

use function array_slice;
use function is_null;

trait ExcludesPaths
{
    /**
     * Determine if the request has a URI that should be excluded.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return bool
     */
    protected function inExceptArray($request)
    {
        foreach ($this->getExcludedPaths() as $except) {
            if ($except !== '/') {
                $except = trim($except, '/');
            }

            if ($this->urlMatchesPattern($request, $except) || $request->is($except)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Determine if the request URL matches the given pattern.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  string  $pattern
     * @return bool
     */
    protected function urlMatchesPattern($request, $pattern)
    {
        if (! str_contains($pattern, '*') && ! str_contains($pattern, '://')) {
            return false;
        }

        if (! str_contains($pattern, '?')) {
            return Str::is($pattern, $request->url());
        }

        [$url, $query] = array_pad(explode('?', $request->fullUrl(), 2), 2, null);

        if (is_null($query)) {
            return Str::is($pattern, $url);
        }

        $parameters = explode('&', $query);

        foreach (array_keys($parameters) as $offset) {
            if (Str::is($pattern, $url.'?'.implode('&', array_slice($parameters, $offset)))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get the URIs that should be excluded.
     *
     * @return array
     */
    public function getExcludedPaths()
    {
        return $this->except ?? [];
    }
}
