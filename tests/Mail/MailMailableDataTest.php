<?php

namespace Illuminate\Tests\Mail;

use Illuminate\Mail\Mailable;
use PHPUnit\Framework\TestCase;

final class MailMailableDataTest extends TestCase
{
    public function testMailableDataIsNotLost(): void
    {
        $mailable = new MailableStub;

        $testData = [
            'first_name' => 'James',
            '__laravel_mailable' => $mailable::class,
        ];

        $mailable->build(function ($m) use ($testData): void {
            $m->view('view', $testData);
        });
        $this->assertSame($testData, $mailable->buildViewData());

        $mailable = new MailableStub;
        $mailable->build(function ($m) use ($testData): void {
            $m->view('view', $testData)
                ->text('text-view');
        });
        $this->assertSame($testData, $mailable->buildViewData());
    }
}

class MailableStub extends Mailable
{
    /**
     * Build the message.
     */
    public function build($builder): void
    {
        $builder($this);
    }
}
