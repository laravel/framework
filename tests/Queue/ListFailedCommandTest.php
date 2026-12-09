<?php

declare(strict_types=1);

namespace Illuminate\Tests\Queue;

use Illuminate\Foundation\Application;
use Illuminate\Queue\Console\ListFailedCommand;
use Illuminate\Queue\Failed\FailedJobProviderInterface;
use JMac\Testing\Double;
use JMac\Testing\Integrations\PHPUnit\VerifiesDoubles;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

class ListFailedCommandTest extends TestCase
{
    use VerifiesDoubles;

    public function testItDisplaysEmptyFailedJobsAsJson()
    {
        $output = $this->runCommandWithFailedJobs([], ['--json' => true]);

        $this->assertJson($output);
        $this->assertJsonStringEqualsJsonString('[]', $output);
    }

    public function testItDisplaysFailedJobsAsJson()
    {
        $output = $this->runCommandWithFailedJobs([
            (object) [
                'id' => 'failed-job-id',
                'connection' => 'redis',
                'queue' => 'default',
                'payload' => json_encode([
                    'job' => 'Illuminate\Queue\CallQueuedHandler@call',
                    'data' => [
                        'command' => 'O:32:"Illuminate\Tests\Queue\ExampleJob":0:{}',
                    ],
                ]),
                'exception' => 'Exception stack trace',
                'failed_at' => '2026-05-18 12:00:00',
            ],
        ], ['--json' => true]);

        $this->assertJson($output);
        $this->assertJsonStringEqualsJsonString(json_encode([
            [
                'id' => 'failed-job-id',
                'connection' => 'redis',
                'queue' => 'default',
                'class' => 'Illuminate\Tests\Queue\ExampleJob',
                'failed_at' => '2026-05-18 12:00:00',
            ],
        ]), $output);
    }

    public function testItFiltersFailedJobsByQueue()
    {
        $payload = json_encode([
            'job' => 'Illuminate\Queue\CallQueuedHandler@call',
            'data' => [
                'command' => 'O:32:"Illuminate\Tests\Queue\ExampleJob":0:{}',
            ],
        ]);

        $output = $this->runCommandWithFailedJobs([
            (object) [
                'id' => 'default-job-id',
                'connection' => 'redis',
                'queue' => 'default',
                'payload' => $payload,
                'exception' => 'Exception stack trace',
                'failed_at' => '2026-05-18 12:00:00',
            ],
            (object) [
                'id' => 'emails-job-id',
                'connection' => 'redis',
                'queue' => 'emails',
                'payload' => $payload,
                'exception' => 'Exception stack trace',
                'failed_at' => '2026-05-18 12:05:00',
            ],
        ], ['--json' => true, '--queue' => 'emails']);

        $this->assertJson($output);
        $this->assertJsonStringEqualsJsonString(json_encode([
            [
                'id' => 'emails-job-id',
                'connection' => 'redis',
                'queue' => 'emails',
                'class' => 'Illuminate\Tests\Queue\ExampleJob',
                'failed_at' => '2026-05-18 12:05:00',
            ],
        ]), $output);
    }

    protected function runCommandWithFailedJobs(array $failedJobs, array $arguments = []): string
    {
        $container = new Application;
        $failer = Double::for(FailedJobProviderInterface::class);
        $container->instance('queue.failer', $failer);

        $failer->expects('all')->returns($failedJobs);

        $command = new ListFailedCommand;
        $command->setLaravel($container);

        $output = new BufferedOutput;

        $command->run(new ArrayInput($arguments), $output);

        return $output->fetch();
    }
}
