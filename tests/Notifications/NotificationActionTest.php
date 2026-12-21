<?php

namespace Illuminate\Tests\Notifications;

use Illuminate\Notifications\Action;
use PHPUnit\Framework\TestCase;

final class NotificationActionTest extends TestCase
{
    public function testActionIsCreatedProperly(): void
    {
        $action = new Action('Text', 'url');

        $this->assertSame('Text', $action->text);
        $this->assertSame('url', $action->url);
    }
}
