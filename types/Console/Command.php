<?php

use Illuminate\Console\Command;

use function PHPStan\Testing\assertType;

function testCommandChoice(Command $command, bool $multiple): void
{
    assertType('string', $command->choice('Which one?', ['a', 'b']));
    assertType('string', $command->choice('Which one?', ['a', 'b'], multiple: false));
    assertType('array', $command->choice('Which ones?', ['a', 'b'], multiple: true));
    assertType('array|string', $command->choice('Which ones?', ['a', 'b'], multiple: $multiple));
}
