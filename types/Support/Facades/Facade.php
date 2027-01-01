<?php

use Illuminate\Support\Facades\Log;

use function PHPStan\Testing\assertType;

assertType('Mockery\VerificationDirector', Log::shouldHaveReceived('info'));
assertType('Mockery\VerificationDirector', Log::shouldHaveReceived('info')->once());
assertType('Mockery\VerificationDirector', Log::shouldHaveReceived('info', ['message']));
assertType('Mockery\VerificationDirector', Log::shouldHaveReceived('info', fn () => true));
assertType('Mockery\HigherOrderMessage', Log::shouldHaveReceived());

assertType('null', Log::shouldNotHaveReceived('info'));
assertType('null', Log::shouldNotHaveReceived('info', fn () => true));
assertType('Mockery\HigherOrderMessage', Log::shouldNotHaveReceived());
