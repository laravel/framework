<?php

namespace Illuminate\Tests\Integration\Routing;

use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Foundation\Http\Middleware\HandlePrecognitiveRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\Request;
use Illuminate\Routing\CallableDispatcher;
use Illuminate\Routing\Contracts\CallableDispatcher as CallableDispatcherContract;
use Illuminate\Routing\Contracts\ControllerDispatcher as ControllerDispatcherContract;
use Illuminate\Routing\ControllerDispatcher;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use Orchestra\Testbench\TestCase;

function fail(): never
{
    throw new Exception('This code should not be reached.');
}

class PrecognitionTest extends TestCase
{
    public function testItDoesntInvokeControllerMethodByDefault(): void
    {
        Route::get('test-route', [PrecognitionTestController::class, 'methodThatFails'])
            ->middleware(HandlePrecognitiveRequests::class);

        $response = $this->get('test-route', ['Precognition' => 'true']);

        $response->assertNoContent();
        $response->assertHeader('Precognition-Success', 'true');
        $this->assertTrue($this->app['ClassWasInstantiated']);
    }

    public function testItDoesntInvokeCallableControllerByDefault(): void
    {
        $resolved = false;
        Route::get('test-route', fn (ClassThatBindsOnInstantiation $foo) => fail())
            ->middleware(HandlePrecognitiveRequests::class);

        $response = $this->get('test-route', ['Precognition' => 'true']);

        $response->assertNoContent();
        $response->assertHeader('Precognition-Success', 'true');
        $this->assertTrue($this->app['ClassWasInstantiated']);
    }

    public function testItCanCheckPrecognitiveStateOnTheRequest(): void
    {
        Route::get('test-route', fn () => fail())
            ->middleware(PrecognitionInvokingController::class);

        $this->get('test-route');
        $this->assertNull(request()->attributes->get('precognitive'));
        $this->assertFalse(request()->isPrecognitive());

        $this->get('test-route', ['Precognition' => 'true']);
        $this->assertTrue(request()->attributes->get('precognitive'));
        $this->assertTrue(request()->isPrecognitive());
    }

    public function testItReturnsTheEmptyResponseWhenNotBailing(): void
    {
        Route::get('test-route', function (): void {
            precognitive(function (): void {
                //
            });

            fail();
        })->middleware(PrecognitionInvokingController::class);

        $response = $this->get('test-route', ['Precognition' => 'true']);

        $response->assertNoContent();
        $response->assertHeader('Precognition-Success', 'true');
        $response->assertHeader('Precognition', 'true');
        $response->assertHeader('Vary', 'Precognition');
    }

    public function testItCanBailDuringPrecognitionRequest(): void
    {
        Route::get('test-route', function (): void {
            precognitive(function ($bail): void {
                $bail(response()->json(['expected' => 'response']));
                fail();
            });
            fail();
        })->middleware(PrecognitionInvokingController::class);

        $response = $this->get('test-route', ['Precognition' => 'true']);

        $response->assertOk();
        $response->assertJson(['expected' => 'response']);
        $response->assertHeader('Precognition', 'true');
        $response->assertHeaderMissing('Precognition-Success');
    }

    public function testItCanExcludeValidationRulesWhenPrecognitiveWithFormRequest(): void
    {
        Route::post('test-route', fn (PrecognitionTestRequest $request) => fail())
            ->middleware(PrecognitionInvokingController::class);

        $response = $this->postJson('test-route', [
            'required_integer' => 'foo',
            'required_integer_when_not_precognitive' => 'foo',
        ], [
            'Precognition' => 'true',
        ]);

        $response->assertStatus(422);
        $response->assertHeaderMissing('Precognition-Success');
        $response->assertJsonPath('errors', [
            'required_integer' => [
                'The required integer field must be an integer.',
            ],
        ]);
    }

    public function testItRunsExcludedRulesWhenNotPrecognitiveForFormRequest(): void
    {
        Route::post('test-route', fn (PrecognitionTestRequest $request) => fail())
            ->middleware(PrecognitionInvokingController::class);

        $response = $this->postJson('test-route', [
            'required_integer' => 'foo',
            'required_integer_when_not_precognitive' => 'foo',
        ]);

        $response->assertStatus(422);
        $response->assertHeaderMissing('Precognition-Success');
        $response->assertJsonPath('errors', [
            'required_integer' => [
                'The required integer field must be an integer.',
            ],
            'required_integer_when_not_precognitive' => [
                'The required integer when not precognitive field must be an integer.',
            ],
        ]);
    }

    public function testClientCanSpecifyInputToValidate(): void
    {
        Route::post('test-route', fn (PrecognitionTestRequest $request) => fail())
            ->middleware(PrecognitionInvokingController::class);

        $response = $this->postJson('test-route', [
            // 'required_integer' => 'foo',
            'optional_integer_1' => 'foo',
            'optional_integer_2' => 'foo',
        ], [
            'Precognition' => 'true',
            'Precognition-Validate-Only' => 'optional_integer_1,optional_integer_2',
        ]);

        $response->assertStatus(422);
        $response->assertHeaderMissing('Precognition-Success');
        $response->assertJsonPath('errors', [
            'optional_integer_1' => [
                'The optional integer 1 field must be an integer.',
            ],
            'optional_integer_2' => [
                'The optional integer 2 field must be an integer.',
            ],
        ]);
    }

    public function testClientCanSpecifyNoInputsToValidate(): void
    {
        Route::post('test-route', fn (PrecognitionTestRequest $request) => fail())
            ->middleware(PrecognitionInvokingController::class);

        $response = $this->postJson('test-route', [
            // 'required_integer' => 'foo',
            'required_integer_when_not_precognitive' => 'foo',
            'optional_integer_1' => 'foo',
            'optional_integer_2' => 'foo',
        ], [
            'Precognition' => 'true',
            'Precognition-Validate-Only' => '',
        ]);

        $response->assertNoContent();
        $response->assertHeader('Precognition-Success', 'true');
    }

    public function testItAppliesHeadersWhenExceptionThrownInPrecognition(): void
    {
        Route::get('test-route', function (): void {
            precognitive(function () {
                throw new ModelNotFoundException();
            });
            fail();
        })->middleware(PrecognitionInvokingController::class);

        $response = $this->get('test-route', ['Precognition' => 'true']);

        $response->assertNotFound();
        $response->assertHeader('Precognition', 'true');
        $response->assertHeader('Vary', 'Precognition');
        $response->assertHeaderMissing('Precognition-Success');
    }

    public function testItAppliesHeadersWhenFlowControlExceptionIsThrown(): void
    {
        // Check with Authorize middleware first...
        Gate::define('alwaysDeny', fn (): bool => false);
        Route::get('test-route-before', fn () => fail())
            ->middleware(['can:alwaysDeny', HandlePrecognitiveRequests::class]);

        $response = $this->get('test-route-before', ['Precognition' => 'true']);

        $response->assertForbidden();
        $response->assertHeader('Precognition', 'true');
        $response->assertHeader('Vary', 'Precognition');
        $response->assertHeaderMissing('Precognition-Success');

        // Check with Authorize middleware last...
        Route::get('test-route-after', fn () => fail())
            ->middleware([HandlePrecognitiveRequests::class, 'can:alwaysDeny']);

        $response = $this->get('test-route-after', ['Precognition' => 'true']);

        $response->assertForbidden();
        $response->assertHeader('Precognition', 'true');
        $response->assertHeader('Vary', 'Precognition');
        $response->assertHeaderMissing('Precognition-Success');
    }

    public function testItCanReturnValuesFromPrecognitionClosure(): void
    {
        Route::get('test-route', function (): array {
            [$first, $second, $third] = precognitive(function (): array {
                return ['expected', 'values', 'passed'];
            });

            return [
                'first' => $first,
                'second' => $second,
                'third' => $third,
            ];
        })->middleware(PrecognitionInvokingController::class);

        $response = $this->get('test-route');

        $response->assertOk();
        $response->assertHeaderMissing('Precognition-Success');
        $response->assertExactJson([
            'first' => 'expected',
            'second' => 'values',
            'third' => 'passed',
        ]);
    }

    public function testItCanBailWithResponseDuringNormalRequest(): void
    {
        Route::get('test-route', function (): void {
            precognitive(function ($bail): void {
                $bail(response()->json(['expected' => 'response']));

                fail();
            });

            fail();
        })->middleware(PrecognitionInvokingController::class);

        $response = $this->get('test-route');

        $response->assertOk();
        $response->assertJson(['expected' => 'response']);
        $response->assertHeaderMissing('Precognition');
        $response->assertHeaderMissing('Precognition-Success');
    }

    public function testArbitraryBailResponseIsParsedToResponse(): void
    {
        Route::get('test-route', function (): void {
            precognitive(function ($bail): void {
                $bail(['expected' => 'response']);

                fail();
            });
            fail();
        })->middleware(PrecognitionInvokingController::class);

        $response = $this->get('test-route');
        $response->assertJson(['expected' => 'response']);
        $response->assertHeaderMissing('Precognition');

        $response = $this->get('test-route', ['Precognition' => 'true']);
        $response->assertJson(['expected' => 'response']);
        $response->assertHeader('Precognition', 'true');
        $response->assertHeader('Vary', 'Precognition');
        $response->assertHeaderMissing('Precognition-Success');
    }

    public function testClientCanSpecifyInputsToValidateWhenUsingControllerValidate(): void
    {
        Route::post('test-route', [PrecognitionTestController::class, 'methodWherePredictionValidatesViaControllerValidate'])
            ->middleware(PrecognitionInvokingController::class);

        $response = $this->postJson('test-route', [
            // 'required_integer' => 'foo',
            'required_integer_when_not_precognitive' => 'foo',
            'optional_integer_1' => 'integer',
            'optional_integer_2' => 'integer',
        ], [
            'Precognition' => 'true',
            'Precognition-Validate-Only' => 'optional_integer_1,optional_integer_2',
        ]);

        $response->assertStatus(422);
        $response->assertHeaderMissing('Precognition-Success');
        $response->assertJsonPath('errors', [
            'optional_integer_1' => [
                'The optional integer 1 field must be an integer.',
            ],
            'optional_integer_2' => [
                'The optional integer 2 field must be an integer.',
            ],
        ]);
    }

    public function testClientCanSpecifyInputsToValidateWhenUsingControllerValidateWithBag(): void
    {
        Route::post('test-route', [PrecognitionTestController::class, 'methodWherePredictionValidatesViaControllerValidateWithBag'])
            ->middleware(PrecognitionInvokingController::class);

        $response = $this->postJson('test-route', [
            // 'required_integer' => 'foo',
            'required_integer_when_not_precognitive' => 'foo',
            'optional_integer_1' => 'integer',
            'optional_integer_2' => 'integer',
        ], [
            'Precognition' => 'true',
            'Precognition-Validate-Only' => 'optional_integer_1,optional_integer_2',
        ]);

        $response->assertStatus(422);
        $response->assertHeaderMissing('Precognition-Success');
        $response->assertJsonPath('errors', [
            'optional_integer_1' => [
                'The optional integer 1 field must be an integer.',
            ],
            'optional_integer_2' => [
                'The optional integer 2 field must be an integer.',
            ],
        ]);
    }

    public function testClientCanSpecifyInputsToValidateWhenUsingRequestValidate(): void
    {
        Route::post('test-route', function (Request $request): void {
            precognitive(function () use ($request): void {
                $request->validate([
                    'required_integer' => 'required|integer',
                    ...! $request->isPrecognitive() ? ['required_integer_when_not_precognitive' => 'required|integer'] : [],
                    'optional_integer_1' => 'integer',
                    'optional_integer_2' => 'integer',
                ]);

                fail();
            });
            fail();
        })->middleware(PrecognitionInvokingController::class);

        $response = $this->postJson('test-route', [
            // 'required_integer' => 'foo',
            'required_integer_when_not_precognitive' => 'foo',
            'optional_integer_1' => 'integer',
            'optional_integer_2' => 'integer',
        ], [
            'Precognition' => 'true',
            'Precognition-Validate-Only' => 'optional_integer_1,optional_integer_2',
        ]);

        $response->assertStatus(422);
        $response->assertHeaderMissing('Precognition-Success');
        $response->assertJsonPath('errors', [
            'optional_integer_1' => [
                'The optional integer 1 field must be an integer.',
            ],
            'optional_integer_2' => [
                'The optional integer 2 field must be an integer.',
            ],
        ]);
    }

    public function testClientCanSpecifyInputsToValidateWhenUsingRequestValidateWithBag(): void
    {
        Route::post('test-route', function (Request $request): void {
            precognitive(function () use ($request): void {
                $request->validateWithBag('custom-bag', [
                    'required_integer' => 'required|integer',
                    ! $request->isPrecognitive() ? ['required_integer_when_not_precognitive' => 'required|integer'] : [],
                    'optional_integer_1' => 'integer',
                    'optional_integer_2' => 'integer',
                ]);

                fail();
            });

            fail();
        })->middleware(PrecognitionInvokingController::class);

        $response = $this->postJson('test-route', [
            // 'required_integer' => 'foo',
            'required_integer_when_not_precognitive' => 'foo',
            'optional_integer_1' => 'integer',
            'optional_integer_2' => 'integer',
        ], [
            'Precognition' => 'true',
            'Precognition-Validate-Only' => 'optional_integer_1,optional_integer_2',
        ]);

        $response->assertStatus(422);
        $response->assertHeaderMissing('Precognition-Success');
        $response->assertJsonPath('errors', [
            'optional_integer_1' => [
                'The optional integer 1 field must be an integer.',
            ],
            'optional_integer_2' => [
                'The optional integer 2 field must be an integer.',
            ],
        ]);
    }

    public function testClientCanSpecifyInputsToValidateWhenUsingControllerValidateWithPassingArrayOfRules(): void
    {
        Route::post('test-route', [PrecognitionTestController::class, 'methodWherePredictionValidatesViaControllerValidateWith'])
            ->middleware(PrecognitionInvokingController::class);

        $response = $this->postJson('test-route', [
            // 'required_integer' => 'foo',
            'required_integer_when_not_precognitive' => 'foo',
            'optional_integer_1' => 'integer',
            'optional_integer_2' => 'integer',
        ], [
            'Precognition' => 'true',
            'Precognition-Validate-Only' => 'optional_integer_1,optional_integer_2',
        ]);

        $response->assertStatus(422);
        $response->assertHeaderMissing('Precognition-Success');
        $response->assertJsonPath('errors', [
            'optional_integer_1' => [
                'The optional integer 1 field must be an integer.',
            ],
            'optional_integer_2' => [
                'The optional integer 2 field must be an integer.',
            ],
        ]);
    }

    public function testItCanValidateArrayWithWildcard(): void
    {
        Route::post('test-route', [PrecognitionTestController::class, 'methodWhereArrayRulesAreValidateViaControllerValidate'])
            ->middleware(PrecognitionInvokingController::class);

        $response = $this->postJson('test-route', [
            'raw_array' => [123, 'someString'],
        ], [
            'Precognition' => 'true',
            'Precognition-Validate-Only' => 'raw_array.*',
        ]);

        $response->assertUnprocessable();
        $response->assertHeaderMissing('Precognition-Success');
        $response->assertJsonPath('errors', [
            'raw_array.0' => [
                'The raw_array.0 field must be a string.',
            ],
        ]);
    }

    public function testItCanValidateNestedArrayWithWildcard(): void
    {
        Route::post('test-route', [PrecognitionTestController::class, 'methodWhereArrayRulesAreValidateViaControllerValidate'])
            ->middleware(PrecognitionInvokingController::class);

        $response = $this->postJson('test-route', [
            'nested_array' => [
                ['name' => 123],
                ['name' => 'someString'],
            ],
        ], [
            'Precognition' => 'true',
            'Precognition-Validate-Only' => 'nested_array.*.name',
        ]);

        $response->assertUnprocessable();
        $response->assertHeaderMissing('Precognition-Success');
        $response->assertJsonPath('errors', [
            'nested_array.0.name' => [
                'The nested_array.0.name field must be a string.',
            ],
        ]);
    }

    public function testItCanValidateNestedObjectFieldsWithWildcard(): void
    {
        Route::post('test-route', [PrecognitionTestController::class, 'methodWhereProfileIsValidated'])
            ->middleware(PrecognitionInvokingController::class);

        $response = $this->postJson('test-route', [
            'profile' => ['username' => 123, 'email' => 'invalid'],
        ], [
            'Precognition' => 'true',
            'Precognition-Validate-Only' => 'profile.*',
        ]);

        $response->assertUnprocessable();
        $response->assertHeaderMissing('Precognition-Success');
        $response->assertJsonPath('errors', [
            'profile.username' => ['The profile.username field must be a string.'],
            'profile.email' => ['The profile.email field must be a valid email address.'],
        ]);
    }

    public function testItDoesNotMatchWildcardAgainstOtherRootKeys(): void
    {
        Route::post('test-route', [PrecognitionTestController::class, 'methodWithMultipleRootKeys'])
            ->middleware(PrecognitionInvokingController::class);

        $response = $this->postJson('test-route', [
            'user' => ['name' => 123],
            'email' => 'not-an-email',
            'name' => 123,
        ], [
            'Precognition' => 'true',
            'Precognition-Validate-Only' => 'user.*',
        ]);

        $response->assertUnprocessable();
        $response->assertHeaderMissing('Precognition-Success');
        $response->assertJsonMissing(['errors' => ['email' => []]]);
        $response->assertJsonMissing(['errors' => ['name' => []]]);
        $response->assertJsonPath('errors', [
            'user.name' => ['The user.name field must be a string.'],
        ]);
    }

    public function testItDoesNotMatchWildcardAcrossSegments(): void
    {
        Route::post('test-route', [PrecognitionTestController::class, 'methodWhereUsersAreValidated'])
            ->middleware(PrecognitionInvokingController::class);

        $response = $this->postJson('test-route', [
            'users' => [
                ['name' => 123, 'email' => 'invalid'],
            ],
        ], [
            'Precognition' => 'true',
            'Precognition-Validate-Only' => 'users.*',
        ]);

        $response->assertNoContent();
        $response->assertHeader('Precognition-Success', 'true');
    }

    public function testItCanValidateAllNestedFieldsWithDoubleWildcard(): void
    {
        Route::post('test-route', [PrecognitionTestController::class, 'methodWhereUsersAreValidated'])
            ->middleware(PrecognitionInvokingController::class);

        $response = $this->postJson('test-route', [
            'users' => [
                ['name' => 123, 'email' => 'invalid'],
            ],
        ], [
            'Precognition' => 'true',
            'Precognition-Validate-Only' => 'users,users.*.*',
        ]);

        $response->assertUnprocessable();
        $response->assertJsonPath('errors', [
            'users.0.name' => ['The users.0.name field must be a string.'],
            'users.0.email' => ['The users.0.email field must be a valid email address.'],
        ]);
    }

    public function testItCanValidateSpecificIndexWithoutWildcard(): void
    {
        Route::post('test-route', [PrecognitionTestController::class, 'methodWhereUsersAreValidated'])
            ->middleware(PrecognitionInvokingController::class);

        $response = $this->postJson('test-route', [
            'users' => [
                ['name' => 123, 'email' => 'invalid'],
                ['name' => 456, 'email' => 'also-invalid'],
            ],
        ], [
            'Precognition' => 'true',
            'Precognition-Validate-Only' => 'users.1.email',
        ]);

        $response->assertUnprocessable();
        $response->assertJsonMissing(['errors' => ['users.0.email' => []]]);
        $response->assertJsonPath('errors', [
            'users.1.email' => ['The users.1.email field must be a valid email address.'],
        ]);
    }

    public function testItAppendsAnAdditionalVaryHeaderInsteadOfReplacingAnyExistingVaryHeaders(): void
    {
        Route::get('test-route', function (): void {
            precognitive(function ($bail): void {
                $bail(response('expected')->header('Vary', 'Foo'));
                fail();
            });
            fail();
        })->middleware([PrecognitionInvokingController::class]);

        $response = $this->get('test-route', ['Precognition' => 'true']);

        $response->assertHeader('Vary', 'Foo, Precognition');
        $response->assertHeaderMissing('Precognition-Success');
    }

    public function testSpacesAreImportantInValidationFilterLogicForJsonRequests(): void
    {
        Route::post('test-route', fn (PrecognitionTestRequest $request) => fail())
            ->middleware(PrecognitionInvokingController::class);

        $response = $this->postJson('test-route', [
            ' input with spaces ' => 'foo',
        ], [
            'Precognition' => 'true',
            'Precognition-Validate-Only' => ' input with spaces ',
        ]);

        $response->assertStatus(422);
        $response->assertHeaderMissing('Precognition-Success');
        $response->assertJsonPath('errors', [
            ' input with spaces ' => [
                'The input with spaces field must be an integer.',
            ],
        ]);
    }

    public function testVaryHeaderIsAppliedToNonPrecognitionResponses(): void
    {
        Route::get('test-route', fn (): string => 'ok')
            ->middleware(PrecognitionInvokingController::class);

        $response = $this->get('test-route');

        $response->assertOk();
        $this->assertSame('ok', $response->content());
        $response->assertHeader('Vary', 'Precognition');
        $response->assertHeaderMissing('Precognition-Success');
    }

    public function testItStopsExecutionAfterSuccessfulValidationWithValidationFilteringAndFormRequest(): void
    {
        Route::post('test-route', function (PrecognitionTestRequest $request, ClassThatBindsOnInstantiation $foo): void {
            fail();
        })->middleware(PrecognitionInvokingController::class);
        $this->app->instance('ClassWasInstantiated', false);

        $response = $this->post('test-route', [
            'optional_integer_1' => 1,
            'optional_integer_2' => 'foo',
        ], [
            'Precognition' => 'true',
            'Precognition-Validate-Only' => 'optional_integer_1',
        ]);

        $this->assertFalse($this->app['ClassWasInstantiated']);
        $response->assertNoContent();
        $response->assertHeader('Precognition', 'true');
        $response->assertHeader('Precognition-Success', 'true');
    }

    public function testItStopsExecutionAfterFailedValidationWithNestedValidationFilteringUsingFormRequest(): void
    {
        Route::post('test-route', function (NestedPrecognitionTestRequest $request): void {
            fail();
        })->middleware(PrecognitionInvokingController::class);

        $response = $this->postJson('test-route', [
            'nested' => [
                ['namsse' => 'sdsd'],
            ],
        ], [
            'Precognition' => 'true',
            'Precognition-Validate-Only' => 'nested,nested.0.name',
        ]);

        $response->assertStatus(422);
        $response->assertExactJson([
            'message' => 'The nested.0.name field is required.',
            'errors' => [
                'nested' => [
                    [
                        'name' => [
                            'The nested.0.name field is required.',
                        ],
                    ],
                ],
            ],
        ]);
        $response->assertHeader('Precognition', 'true');
        $response->assertHeaderMissing('Precognition-Success');
    }

    public function testItStopsExecutionAfterFailedValidationWithNestedValidationFilteringUsingRequestValidate(): void
    {
        Route::post('test-route', function (Request $request): void {
            $request->validate([
                'nested' => ['required', 'array', 'min:1'],
                'nested.*.name' => ['required', 'string'],
            ]);
            fail();
        })->middleware(PrecognitionInvokingController::class);

        $response = $this->postJson('test-route', [
            'nested' => [
                ['namsse' => 'sdsd'],
            ],
        ], [
            'Precognition' => 'true',
            'Precognition-Validate-Only' => 'nested,nested.0.name',
        ]);

        $response->assertStatus(422);
        $response->assertExactJson([
            'message' => 'The nested.0.name field is required.',
            'errors' => [
                'nested' => [
                    [
                        'name' => [
                            'The nested.0.name field is required.',
                        ],
                    ],
                ],
            ],
        ]);
        $response->assertHeader('Precognition', 'true');
        $response->assertHeaderMissing('Precognition-Success');
    }

    public function testItStopsExecutionAfterFailedValidationWithNestedValidationFilteringUsingControllerValidate(): void
    {
        Route::post('test-route', [PrecognitionTestController::class, 'methodWhereNestedRulesAreValidatedViaControllerValidate'])
            ->middleware(PrecognitionInvokingController::class);

        $response = $this->postJson('test-route', [
            'nested' => [
                ['namsse' => 'sdsd'],
            ],
        ], [
            'Precognition' => 'true',
            'Precognition-Validate-Only' => 'nested,nested.0.name',
        ]);

        $response->assertStatus(422);
        $response->assertExactJson([
            'message' => 'The nested.0.name field is required.',
            'errors' => [
                'nested' => [
                    [
                        'name' => [
                            'The nested.0.name field is required.',
                        ],
                    ],
                ],
            ],
        ]);
        $response->assertHeader('Precognition', 'true');
        $response->assertHeaderMissing('Precognition-Success');
    }

    public function testItStopsExecutionAfterFailedValidationWithNestedValidationFilteringUsingControllerValidateWith(): void
    {
        Route::post('test-route', [PrecognitionTestController::class, 'methodWhereNestedRulesAreValidatedViaControllerValidateWith'])
            ->middleware(PrecognitionInvokingController::class);

        $response = $this->postJson('test-route', [
            'nested' => [
                ['namsse' => 'sdsd'],
            ],
        ], [
            'Precognition' => 'true',
            'Precognition-Validate-Only' => 'nested,nested.0.name',
        ]);

        $response->assertStatus(422);
        $response->assertExactJson([
            'message' => 'The nested.0.name field is required.',
            'errors' => [
                'nested' => [
                    [
                        'name' => [
                            'The nested.0.name field is required.',
                        ],
                    ],
                ],
            ],
        ]);
        $response->assertHeader('Precognition', 'true');
        $response->assertHeaderMissing('Precognition-Success');
    }

    public function testItCanPassValidationForEscapedDotsAfterFilteringWithPrecognition(): void
    {
        Route::post('test-route', function (PrecognitionRequestWithEscapedDots $request): void {
            fail();
        })->middleware(PrecognitionInvokingController::class);

        $response = $this->postJson('test-route', [
            'escaped.dot' => 'value',
        ], [
            'Precognition' => 'true',
            'Precognition-Validate-Only' => 'escaped\.dot',
        ]);

        $response->assertNoContent();
        $response->assertHeader('Precognition', 'true');
        $response->assertHeader('Precognition-Success', 'true');
    }

    public function testItCanFilterRulesWithEscapedDotsUsingFormRequest(): void
    {
        Route::post('test-route', function (PrecognitionRequestWithEscapedDots $request): void {
            fail();
        })->middleware(PrecognitionInvokingController::class);

        $response = $this->postJson('test-route', [
            //
        ], [
            'Precognition' => 'true',
            'Precognition-Validate-Only' => 'escaped\.dot',
        ]);

        $response->assertStatus(422);
        $response->assertExactJson([
            'message' => 'The escaped.dot field is required.',
            'errors' => [
                'escaped.dot' => [
                    'The escaped.dot field is required.',
                ],
            ],
        ]);
        $response->assertHeader('Precognition', 'true');
        $response->assertHeaderMissing('Precognition-Success');
    }

    public function testItCanFilterRulesWithEscapedDotsWhenUsingRequestValidate(): void
    {
        Route::post('test-route', function (Request $request): void {
            $request->validate([
                'escaped\.dot' => 'required',
            ]);

            fail();
        })->middleware(PrecognitionInvokingController::class);

        $response = $this->postJson('test-route', [
            //
        ], [
            'Precognition' => 'true',
            'Precognition-Validate-Only' => 'escaped\.dot',
        ]);

        $response->assertStatus(422);
        $response->assertExactJson([
            'message' => 'The escaped.dot field is required.',
            'errors' => [
                'escaped.dot' => [
                    'The escaped.dot field is required.',
                ],
            ],
        ]);
        $response->assertHeader('Precognition', 'true');
        $response->assertHeaderMissing('Precognition-Success');
    }

    public function testItCanFilterRulesWithEscapedDotsWhenUsingControllerValidate(): void
    {
        Route::post('test-route', [PrecognitionTestController::class, 'methodWhereEscapedDotRuleIsValidatedViaControllerValidate'])
            ->middleware(PrecognitionInvokingController::class);

        $response = $this->postJson('test-route', [
            //
        ], [
            'Precognition' => 'true',
            'Precognition-Validate-Only' => 'escaped\.dot',
        ]);

        $response->assertStatus(422);
        $response->assertExactJson([
            'message' => 'The escaped.dot field is required.',
            'errors' => [
                'escaped.dot' => [
                    'The escaped.dot field is required.',
                ],
            ],
        ]);
        $response->assertHeader('Precognition', 'true');
        $response->assertHeaderMissing('Precognition-Success');
    }

    public function testItCanFilterRulesWithEscapedDotsWhenUsingControllerValidateWith(): void
    {
        Route::post('test-route', [PrecognitionTestController::class, 'methodWhereEscapedDotRuleIsValidatedViaControllerValidateWith'])
            ->middleware(PrecognitionInvokingController::class);

        $response = $this->postJson('test-route', [
            //
        ], [
            'Precognition' => 'true',
            'Precognition-Validate-Only' => 'escaped\.dot',
        ]);

        $response->assertStatus(422);
        $response->assertExactJson([
            'message' => 'The escaped.dot field is required.',
            'errors' => [
                'escaped.dot' => [
                    'The escaped.dot field is required.',
                ],
            ],
        ]);
        $response->assertHeader('Precognition', 'true');
    }

    public function testItContinuesExecutionAfterSuccessfulValidationWithoutValidationFilteringAndFormRequest(): void
    {
        Route::post('test-route', function (PrecognitionTestRequest $request, ClassThatBindsOnInstantiation $foo): void {
            precognitive(function ($bail): void {
                $bail(response('expected response'));
                fail();
            });
            fail();
        })->middleware(PrecognitionInvokingController::class);
        $this->app->instance('ClassWasInstantiated', false);

        $response = $this->post('test-route', [
            'required_integer' => 1,
        ], [
            'Precognition' => 'true',
        ]);

        $this->assertTrue($this->app['ClassWasInstantiated']);
        $response->assertOk();
        $this->assertSame('expected response', $response->content());
        $response->assertHeader('Precognition', 'true');
        $response->assertHeaderMissing('Precognition-Success');
    }

    public function testItStopsExecutionAfterSuccessfulValidationWithValidationFilteringAndControllerValidate(): void
    {
        Route::post('test-route', [PrecognitionTestController::class, 'methodWherePredictionReturnsResponseWithControllerValidate'])
            ->middleware(PrecognitionInvokingController::class);

        $response = $this->post('test-route', [
            'optional_integer_1' => 1,
            'optional_integer_2' => 'foo',
        ], [
            'Precognition' => 'true',
            'Precognition-Validate-Only' => 'optional_integer_1',
        ]);

        $response->assertNoContent();
        $response->assertHeader('Precognition', 'true');
        $response->assertHeader('Precognition-Success', 'true');
    }

    public function testItContinuesExecutionAfterSuccessfulValidationWithoutValidationFilteringAndControllerValidate(): void
    {
        Route::post('test-route', [PrecognitionTestController::class, 'methodWherePredictionReturnsResponseWithControllerValidate'])
            ->middleware(PrecognitionInvokingController::class);

        $response = $this->post('test-route', [
            'required_integer' => 1,
        ], [
            'Precognition' => 'true',
        ]);

        $response->assertOk();
        $this->assertSame('Post-validation code was executed.', $response->content());
        $response->assertHeader('Precognition', 'true');
        $response->assertHeaderMissing('Precognition-Success');
    }

    public function testItStopsExecutionAfterSuccessfulValidationWithValidationFilteringAndControllerValidateWithBag(): void
    {
        Route::post('test-route', [PrecognitionTestController::class, 'methodWherePredictionReturnsResponseWithControllerValidateWithBag'])
            ->middleware(PrecognitionInvokingController::class);

        $response = $this->post('test-route', [
            'optional_integer_1' => 1,
            'optional_integer_2' => 'foo',
        ], [
            'Precognition' => 'true',
            'Precognition-Validate-Only' => 'optional_integer_1',
        ]);

        $response->assertNoContent();
        $response->assertHeader('Precognition', 'true');
        $response->assertHeader('Precognition-Success', 'true');
    }

    public function testItContinuesExecutionAfterSuccessfulValidationWithoutValidationFilteringAndControllerValidateWithBag(): void
    {
        Route::post('test-route', [PrecognitionTestController::class, 'methodWherePredictionReturnsResponseWithControllerValidateWithBag'])
            ->middleware(PrecognitionInvokingController::class);

        $response = $this->post('test-route', [
            'required_integer' => 1,
        ], [
            'Precognition' => 'true',
        ]);

        $response->assertOk();
        $this->assertSame('Post-validation code was executed.', $response->content());
        $response->assertHeader('Precognition', 'true');
        $response->assertHeaderMissing('Precognition-Success');
    }

    public function testItStopsExecutionAfterSuccessfulValidationWithValidationFilteringAndControllerValidateWith(): void
    {
        Route::post('test-route', [PrecognitionTestController::class, 'methodWherePredictionReturnsResponseWithControllerValidateWith'])
            ->middleware(PrecognitionInvokingController::class);

        $response = $this->post('test-route', [
            'optional_integer_1' => 1,
            'optional_integer_2' => 'foo',
        ], [
            'Precognition' => 'true',
            'Precognition-Validate-Only' => 'optional_integer_1',
        ]);

        $response->assertNoContent();
        $response->assertHeader('Precognition', 'true');
        $response->assertHeader('Precognition-Success', 'true');
    }

    public function testItContinuesExecutionAfterSuccessfulValidationWithoutValidationFilteringAndControllerValidateWithXXXX(): void
    {
        Route::post('test-route', [PrecognitionTestController::class, 'methodWherePredictionReturnsResponseWithControllerValidateWith'])
            ->middleware(PrecognitionInvokingController::class);

        $response = $this->post('test-route', [
            'required_integer' => 1,
        ], [
            'Precognition' => 'true',
        ]);

        $response->assertOk();
        $this->assertSame('Post-validation code was executed.', $response->content());
        $response->assertHeader('Precognition', 'true');
        $response->assertHeaderMissing('Precognition-Success');
    }

    public function testItStopsExecutionAfterSuccessfulValidationWithValidationFilteringAndControllerValidateWithPassingValidator(): void
    {
        Route::post('test-route', [PrecognitionTestController::class, 'methodWherePredictionReturnsResponseWithControllerValidateWithPassingValidator'])
            ->middleware(PrecognitionInvokingController::class);

        $response = $this->post('test-route', [
            'optional_integer_1' => 1,
            'optional_integer_2' => 'foo',
        ], [
            'Precognition' => 'true',
            'Precognition-Validate-Only' => 'optional_integer_1',
        ]);

        $response->assertNoContent();
        $response->assertHeader('Precognition', 'true');
        $response->assertHeader('Precognition-Success', 'true');
    }

    public function testItContinuesExecutionAfterSuccessfulValidationWithoutValidationFilteringAndControllerValidateWithPassingValidator(): void
    {
        Route::post('test-route', [PrecognitionTestController::class, 'methodWherePredictionReturnsResponseWithControllerValidateWithPassingValidator'])
            ->middleware(PrecognitionInvokingController::class);

        $response = $this->post('test-route', [
            'required_integer' => 1,
        ], [
            'Precognition' => 'true',
        ]);

        $response->assertOk();
        $this->assertSame('Post-validation code was executed.', $response->content());
        $response->assertHeader('Precognition', 'true');
        $response->assertHeaderMissing('Precognition-Success');
    }

    public function testItStopsExecutionAfterSuccessfulValidationWithValidationFilteringAndRequestValidate(): void
    {
        Route::post('test-route', function (Request $request): void {
            precognitive(function ($bail) use ($request): void {
                $request->validate([
                    'required_integer' => 'required|integer',
                    'optional_integer_1' => 'integer',
                    'optional_integer_2' => 'integer',
                ]);

                $bail(response('Post-validation code was executed.'));

                fail();
            });

            fail();
        })
            ->middleware(PrecognitionInvokingController::class);

        $response = $this->post('test-route', [
            'optional_integer_1' => 1,
            'optional_integer_2' => 'foo',
        ], [
            'Precognition' => 'true',
            'Precognition-Validate-Only' => 'optional_integer_1',
        ]);

        $response->assertNoContent();
        $response->assertHeader('Precognition', 'true');
        $response->assertHeader('Precognition-Success', 'true');
    }

    public function testItContinuesExecutionAfterSuccessfulValidationWithoutValidationFilteringAndRequestValidate(): void
    {
        Route::post('test-route', function (Request $request): void {
            precognitive(function ($bail) use ($request): void {
                $request->validate([
                    'required_integer' => 'required|integer',
                    'optional_integer_1' => 'integer',
                    'optional_integer_2' => 'integer',
                ]);

                $bail(response('Post-validation code was executed.'));

                fail();
            });

            fail();
        })->middleware(PrecognitionInvokingController::class);

        $response = $this->post('test-route', [
            'required_integer' => 1,
        ], [
            'Precognition' => 'true',
        ]);

        $response->assertOk();
        $this->assertSame('Post-validation code was executed.', $response->content());
        $response->assertHeader('Precognition', 'true');
        $response->assertHeaderMissing('Precognition-Success');
    }

    public function testItDoesNotSetLastUrl(): void
    {
        Route::get('expected-route-1', fn (): string => 'ok')->middleware(StartSession::class);
        Route::get('expected-route-2', fn (): string => 'ok')->middleware(StartSession::class);
        Route::get('precognition-route', fn (): string => 'ok')->middleware([StartSession::class, HandlePrecognitiveRequests::class]);

        $this->app->bind(CallableDispatcherContract::class, fn ($app): CallableDispatcher => new CallableDispatcher($app));

        $response = $this->get('expected-route-1');
        $response->assertOk();
        $this->assertSame('http://localhost/expected-route-1', session()->previousUrl());

        $this->app->bind(CallableDispatcherContract::class, fn ($app): CallableDispatcher => new CallableDispatcher($app));

        $response = $this->get('precognition-route', ['Precognition' => 'true']);
        $response->assertNoContent();
        $this->assertSame('http://localhost/expected-route-1', session()->previousUrl());

        $this->app->bind(CallableDispatcherContract::class, fn ($app): CallableDispatcher => new CallableDispatcher($app));

        $response = $this->get('expected-route-2');
        $response->assertOk();
        $this->assertSame('http://localhost/expected-route-2', session()->previousUrl());
    }

    public function testItAppendsVaryHeaderToSymfonyResponse(): void
    {
        Route::get('test-route', function () {
            return response()->streamDownload(function (): void {
                echo 'foo';
            }, null, ['Expected' => 'Header']);
        })->middleware(HandlePrecognitiveRequests::class);

        $response = $this->get('test-route');
        $response->assertOk();
        $response->assertHeader('Expected', 'Header');
        $response->assertHeaderMissing('Precognition-Success');
    }

    public function testItAppendsPrecognitionHeaderToSymfonyResponse(): void
    {
        Route::get('test-route', function (): void {
            //
        })->middleware([
            HandlePrecognitiveRequests::class,
            MiddlewareReturningSymfonyResponse::class,
        ]);

        $response = $this->get('test-route', ['Precognition' => 'true']);
        $response->assertOk();
        $response->assertHeader('Expected', 'Header');
        $response->assertHeader('Precognition', 'true');
    }

    public function testItCanNoContentWhileAlsoNotBeingPrecognitive(): void
    {
        Route::get('test-route', function (): void {
            //
        })->middleware([HandlePrecognitiveRequests::class, MiddlewareThatReturnsNoContent::class]);

        $response = $this->get('test-route', ['Precognition' => 'true']);
        $response->assertNoContent();
        $response->assertHeader('Precognition', 'true');
        $response->assertHeaderMissing('Precognition-Success', 'true');
    }

    public function testItRestoresOriginalDispatcherBindingsAfterPrecognitiveRequest(): void
    {
        Route::get('test-route', fn (): string => 'ok')
            ->middleware(HandlePrecognitiveRequests::class);

        $callableBinding = $this->app->getBindings()[CallableDispatcherContract::class] ?? null;
        $controllerBinding = $this->app->getBindings()[ControllerDispatcherContract::class] ?? null;

        $response = $this->get('test-route', ['Precognition' => 'true']);
        $response->assertNoContent();

        $this->assertInstanceOf(CallableDispatcher::class, $this->app->make(CallableDispatcherContract::class));
        $this->assertInstanceOf(ControllerDispatcher::class, $this->app->make(ControllerDispatcherContract::class));

        $this->assertSame(
            $callableBinding['shared'] ?? null,
            $this->app->getBindings()[CallableDispatcherContract::class]['shared'] ?? null
        );
        $this->assertSame(
            $controllerBinding['shared'] ?? null,
            $this->app->getBindings()[ControllerDispatcherContract::class]['shared'] ?? null
        );
    }
}

class PrecognitionTestController
{
    use ValidatesRequests;

    public function methodWhereEscapedDotRuleIsValidatedViaControllerValidate(Request $request): void
    {
        precognitive(function () use ($request): void {
            $this->validate($request, [
                'escaped\.dot' => 'required',
            ]);

            fail();
        });

        fail();
    }

    public function methodWhereEscapedDotRuleIsValidatedViaControllerValidateWith(): void
    {
        precognitive(function (): void {
            $this->validateWith([
                'escaped\.dot' => 'required',
            ]);

            fail();
        });

        fail();
    }

    public function methodWhereNestedRulesAreValidatedViaControllerValidate(Request $request): void
    {
        precognitive(function () use ($request): void {
            $this->validate($request, [
                'nested' => ['required', 'array', 'min:1'],
                'nested.*.name' => ['required', 'string'],
            ]);

            fail();
        });

        fail();
    }

    public function methodWhereArrayRulesAreValidateViaControllerValidate(Request $request): void
    {
        precognitive(function () use ($request): void {
            $this->validate($request, [
                'nested_array' => ['required', 'array', 'min:1'],
                'nested_array.*.name' => ['required', 'string'],
                'raw_array' => ['required', 'array', 'min:1'],
                'raw_array.*' => ['required', 'string'],
            ]);

            fail();
        });

        fail();
    }

    public function methodWhereUsersAreValidated(Request $request): void
    {
        precognitive(function () use ($request): void {
            $this->validate($request, [
                'users' => ['required', 'array'],
                'users.*.name' => ['required', 'string'],
                'users.*.email' => ['required', 'email'],
            ]);

            fail();
        });

        fail();
    }

    public function methodWithMultipleRootKeys(Request $request): void
    {
        precognitive(function () use ($request): void {
            $this->validate($request, [
                'user' => ['required', 'array'],
                'user.name' => ['required', 'string'],
                'email' => ['required', 'email'],
                'name' => ['required', 'string'],
            ]);

            fail();
        });

        fail();
    }

    public function methodWhereProfileIsValidated(Request $request): void
    {
        precognitive(function () use ($request): void {
            $this->validate($request, [
                'profile' => ['required', 'array'],
                'profile.username' => ['required', 'string'],
                'profile.email' => ['required', 'email'],
            ]);

            fail();
        });

        fail();
    }

    public function methodWhereNestedRulesAreValidatedViaControllerValidateWith(Request $request): void
    {
        precognitive(function (): void {
            $this->validateWith([
                'nested' => ['required', 'array', 'min:1'],
                'nested.*.name' => ['required', 'string'],
            ]);

            fail();
        });

        fail();
    }

    public function methodWherePredictionValidatesViaControllerValidate(Request $request): void
    {
        precognitive(function () use ($request): void {
            $this->validate($request, [
                'required_integer' => 'required|integer',
                ...! $request->isPrecognitive() ? ['required_integer_when_not_precognitive' => 'required|integer'] : [],
                'optional_integer_1' => 'integer',
                'optional_integer_2' => 'integer',
            ]);

            fail();
        });

        fail();
    }

    public function methodWherePredictionValidatesViaControllerValidateWithBag(Request $request): void
    {
        precognitive(function () use ($request): void {
            $this->validateWithBag('custom-bag', $request, [
                'required_integer' => 'required|integer',
                ...! $request->isPrecognitive() ? ['required_integer_when_not_precognitive' => 'required|integer'] : [],
                'optional_integer_1' => 'integer',
                'optional_integer_2' => 'integer',
            ]);

            fail();
        });

        fail();
    }

    public function methodWherePredictionValidatesViaControllerValidateWith(Request $request): void
    {
        precognitive(function () use ($request): void {
            $this->validateWith([
                'required_integer' => 'required|integer',
                ...! $request->isPrecognitive() ? ['required_integer_when_not_precognitive' => 'required|integer'] : [],
                'optional_integer_1' => 'integer',
                'optional_integer_2' => 'integer',
            ]);

            fail();
        });

        fail();
    }

    public function methodWherePredictionReturnsResponseWithControllerValidate(Request $request): void
    {
        precognitive(function ($bail) use ($request): void {
            $this->validate($request, [
                'required_integer' => 'required|integer',
                'optional_integer_1' => 'integer',
                'optional_integer_2' => 'integer',
            ]);

            $bail(response('Post-validation code was executed.'));

            fail();
        });

        fail();
    }

    public function methodWherePredictionReturnsResponseWithControllerValidateWithBag(Request $request): void
    {
        precognitive(function ($bail) use ($request): void {
            $this->validateWithBag('custom-bag', $request, [
                'required_integer' => 'required|integer',
                'optional_integer_1' => 'integer',
                'optional_integer_2' => 'integer',
            ]);

            $bail(response('Post-validation code was executed.'));

            fail();
        });

        fail();
    }

    public function methodWherePredictionReturnsResponseWithControllerValidateWith(Request $request): void
    {
        precognitive(function ($bail): void {
            $this->validateWith([
                'required_integer' => 'required|integer',
                'optional_integer_1' => 'integer',
                'optional_integer_2' => 'integer',
            ]);

            $bail(response('Post-validation code was executed.'));

            fail();
        });

        fail();
    }

    public function methodWherePredictionReturnsResponseWithControllerValidateWithPassingValidator(Request $request): void
    {
        precognitive(function ($bail) use ($request): void {
            $this->validateWith(Validator::make($request->all(), [
                'required_integer' => 'required|integer',
                'optional_integer_1' => 'integer',
                'optional_integer_2' => 'integer',
            ]));

            $bail(response('Post-validation code was executed.'));

            fail();
        });

        fail();
    }

    public function methodThatFails(ClassThatBindsOnInstantiation $foo): void
    {
        fail();
    }
}

class PrecognitionTestRequest extends FormRequest
{
    public function rules(): array
    {
        $rules = [
            'required_integer' => 'required|integer',
            'optional_integer_1' => 'integer',
            'optional_integer_2' => 'integer',
            ' input with spaces ' => 'integer',
        ];

        if (! $this->isPrecognitive()) {
            $rules['required_integer_when_not_precognitive'] = 'required|integer';
        }

        return $rules;
    }
}

class NestedPrecognitionTestRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'nested' => ['required', 'array', 'min:1'],
            'nested.*.name' => ['required', 'string'],
        ];
    }
}

class PrecognitionRequestWithEscapedDots extends FormRequest
{
    public function rules(): array
    {
        return [
            'escaped\.dot' => ['required'],
        ];
    }
}

class ClassThatBindsOnInstantiation
{
    public function __construct()
    {
        app()->instance('ClassWasInstantiated', true);
    }
}

class PrecognitionInvokingController extends HandlePrecognitiveRequests
{
    protected function prepareForPrecognition($request): void
    {
        parent::prepareForPrecognition($request);

        app()->bind(CallableDispatcherContract::class, fn ($app): CallableDispatcher => new CallableDispatcher($app));
        app()->bind(ControllerDispatcherContract::class, fn ($app): ControllerDispatcher => new ControllerDispatcher($app));
    }
}

class MiddlewareReturningSymfonyResponse
{
    public function handle($request, $next)
    {
        return response()->streamDownload(function (): void {
            //
        }, null, ['Expected' => 'Header']);
    }
}

class MiddlewareThatReturnsNoContent
{
    public function handle()
    {
        return response()->noContent();
    }
}
