<?php

namespace Illuminate\Auth;

use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Traits\Macroable;

use function is_null;
use function is_string;

class TokenGuard implements Guard
{
    use GuardHelpers, Macroable;

    /**
     * The request instance.
     *
     * @var \Illuminate\Http\Request
     */
    protected $request;

    /**
     * Create a new authentication guard.
     *
     * @param  string  $inputKey  The name of the query string item from the request containing the API token.
     * @param  string  $storageKey  The name of the token "column" in persistent storage.
     * @param  bool  $hash  Indicates if the API token is hashed in storage.
     */
    public function __construct(
        UserProvider $provider,
        Request $request,
        protected $inputKey = 'api_token',
        protected $storageKey = 'api_token',
        protected $hash = false,
    ) {
        $this->request = $request;
        $this->provider = $provider;
    }

    /**
     * Get the currently authenticated user.
     *
     * @return \Illuminate\Contracts\Auth\Authenticatable|null
     */
    public function user()
    {
        // If we've already retrieved the user for the current request we can just
        // return it back immediately. We do not want to fetch the user data on
        // every call to this method because that would be tremendously slow.
        if (! is_null($this->user)) {
            return $this->user;
        }

        $user = null;

        $token = $this->getTokenForRequest();

        if (is_string($token) && ! empty($token)) {
            $user = $this->provider->retrieveByCredentials([
                $this->storageKey => $this->hash ? hash('sha256', $token) : $token,
            ]);
        }

        return $this->user = $user;
    }

    /**
     * Get the token for the current request.
     *
     * @return string|null
     */
    public function getTokenForRequest()
    {
        return $this->request->query($this->inputKey)
            ?: $this->request->input($this->inputKey)
            ?: $this->request->bearerToken()
            ?: $this->request->getPassword();
    }

    /**
     * Validate a user's credentials.
     *
     * @return bool
     */
    public function validate(#[\SensitiveParameter] array $credentials = [])
    {
        if (! is_string($credentials[$this->inputKey] ?? null) || empty($credentials[$this->inputKey])) {
            return false;
        }

        $token = $credentials[$this->inputKey];

        $credentials = [
            $this->storageKey => $this->hash ? hash('sha256', $token) : $token,
        ];

        return (bool) $this->provider->retrieveByCredentials($credentials);
    }

    /**
     * Set the current request instance.
     *
     * @return $this
     */
    public function setRequest(Request $request)
    {
        $this->request = $request;

        return $this;
    }
}
