<?php

namespace Illuminate\Foundation\Http\Middleware\Concerns;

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
        $except = $this->getExcludedPaths();

        if ($except === []) {
            return false;
        }

        $path = $request->decodedPath();

        foreach ($except as $pattern) {
            if ($pattern !== '/') {
                $pattern = trim($pattern, '/');
            }

            if ($pattern === '*' || $pattern === $path) {
                return true;
            }

            if (! str_contains($pattern, '\\')) {
                if (! str_contains($pattern, '*')) {
                    if (str_contains($pattern, '://') && $pattern === $request->fullUrl()) {
                        return true;
                    }

                    continue;
                }

                if (substr_count($pattern, '*') === 1 && str_ends_with($pattern, '*')) {
                    $prefix = substr($pattern, 0, -1);

                    if (str_starts_with($path, $prefix)
                        || (str_contains($prefix, '://') && str_starts_with($request->fullUrl(), $prefix))) {
                        return true;
                    }

                    continue;
                }
            }

            if ($request->fullUrlIs($pattern) || $request->is($pattern)) {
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
