<?php

namespace Illuminate\Types\Mail;

use Illuminate\Mail\Mailable;

use function PHPStan\Testing\assertType;

$mailable = new Mailable;

assertType('list<array{name: string|null, address: string}>', $mailable->from);
assertType('list<array{name: string|null, address: string}>', $mailable->to);
assertType('list<array{name: string|null, address: string}>', $mailable->cc);
assertType('list<array{name: string|null, address: string}>', $mailable->bcc);
assertType('list<array{name: string|null, address: string}>', $mailable->replyTo);

foreach ($mailable->to as $recipient) {
    assertType('string|null', $recipient['name']);
    assertType('string', $recipient['address']);
}
