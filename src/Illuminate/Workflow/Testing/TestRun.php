<?php

namespace Illuminate\Workflow\Testing;

use Closure;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Illuminate\Workflow\Engine;
use Illuminate\Workflow\Entry;
use Illuminate\Workflow\Kind;
use Illuminate\Workflow\Run;
use Illuminate\Workflow\RunRecord;
use Illuminate\Workflow\Status;
use PHPUnit\Framework\Assert as PHPUnit;

class TestRun
{
    /**
     * The name of the in-memory store that test runs use.
     */
    public const STORE = 'testing';

    /**
     * The maximum number of advances performed before the run is considered stuck.
     */
    protected const MAX_ADVANCES = 100;

    /**
     * The JSON-encoded fake step outputs, keyed by step name.
     *
     * @var array<string, string>
     */
    protected array $steps = [];

    /**
     * Create a new test run instance.
     *
     * @param  array<string, mixed>  $steps
     */
    public function __construct(
        protected Engine $engine,
        protected string $id,
        array $steps = [],
    ) {
        $this->fakeSteps($steps);
    }

    /**
     * Fake the output of the given step instead of running its callback.
     *
     * @return $this
     */
    public function fakeStep(string $name, mixed $output = null): static
    {
        $this->steps[$name] = json_encode($output, JSON_THROW_ON_ERROR);

        return $this;
    }

    /**
     * Fake the outputs of the given steps instead of running their callbacks.
     *
     * @param  array<string, mixed>  $steps
     * @return $this
     */
    public function fakeSteps(array $steps): static
    {
        foreach ($steps as $name => $output) {
            $this->fakeStep($name, $output);
        }

        return $this;
    }

    /**
     * Advance the run until it finishes or waits on a future time or a token.
     *
     * @return $this
     */
    public function advance(): static
    {
        for ($i = 0; $i < static::MAX_ADVANCES; $i++) {
            if (! $this->due($this->record())) {
                return $this;
            }

            $this->engine->advance($this->id, $this->steps);
        }

        PHPUnit::fail("Workflow run [{$this->id}] did not settle after ".static::MAX_ADVANCES.' advances.');
    }

    /**
     * Travel to each of the run's wake-up times and advance it until it finishes or waits for a token.
     *
     * Wait timeouts are wake-up times too, so a run waiting within a timeout will time out.
     *
     * @return $this
     */
    public function fastForward(): static
    {
        for ($i = 0; $i < static::MAX_ADVANCES; $i++) {
            $record = $this->record();

            if ($record->status->ended() || $record->wakeAt === null) {
                return $this;
            }

            if ($record->wakeAt > Date::now()) {
                Carbon::setTestNow($record->wakeAt);
            }

            $this->advance();
        }

        PHPUnit::fail("Workflow run [{$this->id}] did not settle after ".static::MAX_ADVANCES.' advances.');
    }

    /**
     * Get the token that the run's "newToken" call with the given number generates.
     */
    public function newToken(int $number = 1): string
    {
        $token = $this->entry(Kind::Token, (string) $number);

        return $token === null ? Run::tokenFor($this->id, $number) : json_decode($token->output, true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * Deliver a value to the token and advance the run.
     *
     * @return $this
     */
    public function resume(string $token, mixed $value = null): static
    {
        $this->engine->resume($token, $value);

        return $this->advance();
    }

    /**
     * Cancel the run.
     *
     * @return $this
     */
    public function cancel(string $reason = ''): static
    {
        $this->engine->cancel($this->id, $reason);

        return $this;
    }

    /**
     * Retry the failed run from its failed step and advance it.
     *
     * @return $this
     */
    public function retry(): static
    {
        $this->engine->retry($this->id);

        return $this->advance();
    }

    /**
     * Get the run's ID.
     */
    public function id(): string
    {
        return $this->id;
    }

    /**
     * Get the run's current record.
     */
    public function record(): RunRecord
    {
        return $this->engine->getStore()->find($this->id);
    }

    /**
     * Get the run's journal entries.
     *
     * @return array<\Illuminate\Workflow\Entry>
     */
    public function entries(): array
    {
        return $this->engine->getStore()->entries($this->id);
    }

    /**
     * Get the run's decoded output.
     */
    public function output(): mixed
    {
        $output = $this->record()->output;

        return $output === null || $output === '' ? null : json_decode($output, true);
    }

    /**
     * Assert that the run has the given status.
     *
     * @return $this
     */
    public function assertStatus(Status $status): static
    {
        $record = $this->record();

        PHPUnit::assertSame(
            $status, $record->status,
            "Expected workflow run [{$this->id}] to be [{$status->value}] but it is [{$record->status->value}].".
            ($record->error ? " Error: {$record->error}" : '')
        );

        return $this;
    }

    /**
     * Assert that the run completed.
     *
     * @return $this
     */
    public function assertCompleted(): static
    {
        return $this->assertStatus(Status::Completed);
    }

    /**
     * Assert that the run is waiting on a timer or a token.
     *
     * @return $this
     */
    public function assertWaiting(): static
    {
        return $this->assertStatus(Status::Waiting);
    }

    /**
     * Assert that the run was cancelled.
     *
     * @return $this
     */
    public function assertCancelled(): static
    {
        return $this->assertStatus(Status::Cancelled);
    }

    /**
     * Assert that the run failed, optionally with an error containing the given message.
     *
     * @return $this
     */
    public function assertFailed(?string $message = null): static
    {
        $this->assertStatus(Status::Failed);

        if ($message !== null) {
            PHPUnit::assertStringContainsString($message, (string) $this->record()->error);
        }

        return $this;
    }

    /**
     * Assert that the run's output matches the given value or passes the given truth test.
     *
     * @return $this
     */
    public function assertOutput(mixed $expected): static
    {
        if ($expected instanceof Closure) {
            PHPUnit::assertTrue($expected($this->output()), 'The workflow output did not pass the given truth test.');
        } else {
            PHPUnit::assertSame($expected, $this->output());
        }

        return $this;
    }

    /**
     * Assert that the step ran and recorded an output.
     *
     * @return $this
     */
    public function assertStepRan(string $name): static
    {
        $entry = $this->entry(Kind::Step, $name);

        PHPUnit::assertTrue(
            $entry !== null && $entry->status === Status::Completed,
            "Expected step [{$name}] to have run."
        );

        return $this;
    }

    /**
     * Assert that the step has not run.
     *
     * @return $this
     */
    public function assertStepNotRan(string $name): static
    {
        $entry = $this->entry(Kind::Step, $name);

        PHPUnit::assertTrue(
            $entry === null || $entry->status !== Status::Completed,
            "Unexpected step [{$name}] has run."
        );

        return $this;
    }

    /**
     * Assert that the step failed permanently.
     *
     * @return $this
     */
    public function assertStepFailed(string $name): static
    {
        PHPUnit::assertSame(
            Status::Failed, $this->entry(Kind::Step, $name)?->status, "Expected step [{$name}] to have failed."
        );

        return $this;
    }

    /**
     * Assert that the run is sleeping.
     *
     * @return $this
     */
    public function assertSleeping(?string $name = null): static
    {
        $sleeping = array_filter($this->entries(), fn (Entry $entry) => $entry->kind === Kind::Sleep
            && $entry->status === Status::Pending
            && ($name === null || $entry->name === $name));

        PHPUnit::assertNotEmpty(
            $sleeping, $name === null ? 'Expected the workflow to be sleeping.' : "Expected the workflow to be sleeping in [{$name}]."
        );

        return $this;
    }

    /**
     * Assert that the run is waiting for a value to be resumed for the token.
     *
     * @return $this
     */
    public function assertWaitingFor(string $token): static
    {
        $waiting = array_filter($this->entries(), fn (Entry $entry) => $entry->status === Status::Pending && (
            ($entry->kind === Kind::Wait && $entry->name === $token) ||
            ($entry->kind === Kind::Inbox && str_starts_with($entry->name, "{$token} #"))
        ));

        PHPUnit::assertNotEmpty($waiting, "Expected the workflow to be waiting for token [{$token}].");

        return $this;
    }

    /**
     * Assert that the run has the given attribute.
     *
     * @return $this
     */
    public function assertAttribute(string $name, string $value): static
    {
        PHPUnit::assertSame($value, $this->record()->attributes[$name] ?? null, "Expected attribute [{$name}] to be [{$value}].");

        return $this;
    }

    /**
     * Find a journal entry by kind and name.
     */
    protected function entry(Kind $kind, string $name): ?Entry
    {
        foreach ($this->entries() as $entry) {
            if ($entry->kind === $kind && $entry->name === $name) {
                return $entry;
            }
        }

        return null;
    }

    /**
     * Determine if the run should be advanced again right away.
     */
    protected function due(RunRecord $record): bool
    {
        if ($record->status->ended()) {
            return false;
        }

        if ($record->status === Status::Pending && $record->wakeAt === null) {
            return true;
        }

        if ($record->status !== Status::Running && $record->wakeAt !== null && $record->wakeAt <= Date::now()) {
            return true;
        }

        foreach ($this->engine->getStore()->overdue(Date::now()) as $run) {
            if ($run->id === $this->id) {
                return true;
            }
        }

        return false;
    }
}
