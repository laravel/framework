<?php

use Illuminate\Support\Facades\Log;

use function PHPStan\Testing\assertType;

assertType('Mockery\VerificationDirector', Log::shouldHaveReceived('info'));
assertType('Mockery\VerificationDirector', Log::shouldHaveReceived('info')->once());
assertType('Mockery\VerificationDirector', Log::shouldHaveReceived('info', ['message']));
assertType('Mockery\HigherOrderMessage', Log::shouldHaveReceived());

assertType('null', Log::shouldNotHaveReceived('info'));
assertType('Mockery\HigherOrderMessage', Log::shouldNotHaveReceived());
