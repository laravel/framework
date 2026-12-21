<?php

namespace Illuminate\Tests\Integration\Routing;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Session\SessionServiceProvider;
use Illuminate\Support\Facades\Route;
use Orchestra\Testbench\TestCase;

final class PreviousUrlTest extends TestCase
{
    public function testPreviousUrlWithoutSession(): void
    {
        Route::post('/previous-url', function (DummyFormRequest $request): string {
            return 'OK';
        });

        $response = $this->postJson('/previous-url');

        $this->assertEquals(422, $response->status());
    }

    protected function getApplicationProviders($app): array
    {
        $providers = parent::getApplicationProviders($app);

        return array_filter($providers, function ($provider): bool {
            return $provider !== SessionServiceProvider::class;
        });
    }
}

class DummyFormRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'foo' => [
                'required',
                'string',
            ],
        ];
    }
}
