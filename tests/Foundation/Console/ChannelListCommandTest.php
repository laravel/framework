<?php

declare(strict_types=1);

namespace Illuminate\Tests\Foundation\Console;

use Illuminate\Broadcasting\Broadcasters\Broadcaster;
use Illuminate\Console\Application;
use Illuminate\Contracts\Broadcasting\Broadcaster as BroadcasterContract;
use Illuminate\Foundation\Application as FoundationApplication;
use Illuminate\Foundation\Console\ChannelListCommand;
use Illuminate\Support\Collection;
use JMac\Testing\Double;
use JMac\Testing\Integrations\PHPUnit\VerifiesDoubles;
use PHPUnit\Framework\TestCase;

class ChannelListCommandTest extends TestCase
{
    use VerifiesDoubles;

    public function testItDisplaysAnErrorWhenThereAreNoChannels(): void
    {
        $app = $this->makeApplication([]);

        $app->call('channel:list');

        $this->assertStringContainsString(
            "doesn't have any private broadcasting channels", $app->output()
        );
    }

    public function testItListsRegisteredChannels(): void
    {
        $app = $this->makeApplication([
            'orders.{order}' => fn (): bool => true,
        ]);

        $app->call('channel:list');

        $output = $app->output();

        $this->assertStringContainsString('orders.{order}', $output);
        $this->assertStringContainsString('Showing [1] private channels', $output);
    }

    protected function makeApplication(array $channels): Application
    {
        $laravel = new FoundationApplication(__DIR__);

        $broadcaster = Double::for(Broadcaster::class);
        $broadcaster->expects('getChannels')->returns(new Collection($channels));

        $laravel->instance(BroadcasterContract::class, $broadcaster);

        $artisan = new Application(
            $laravel,
            new \Illuminate\Events\Dispatcher($laravel),
            'testing'
        );

        $command = new ChannelListCommand;
        $command->setLaravel($laravel);

        $artisan->addCommands([$command]);

        return $artisan;
    }
}
