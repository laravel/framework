<?php

namespace Illuminate\Tests\Support;

use Illuminate\Support\Lottery;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class LotteryTest extends TestCase
{
    public function testItCanWin(): void
    {
        $wins = false;

        Lottery::odds(1, 1)
            ->winner(function () use (&$wins): void {
                $wins = true;
            })->choose();

        $this->assertTrue($wins);
    }

    public function testItCanLose(): void
    {
        $wins = false;
        $loses = false;

        Lottery::odds(0, 1)
            ->winner(function () use (&$wins): void {
                $wins = true;
            })->loser(function () use (&$loses): void {
                $loses = true;
            })->choose();

        $this->assertFalse($wins);
        $this->assertTrue($loses);
    }

    public function testItCanReturnValues(): void
    {
        $win = Lottery::odds(1, 1)->winner(fn (): string => 'win')->choose();
        $this->assertSame('win', $win);

        $lose = Lottery::odds(0, 1)->loser(fn (): string => 'lose')->choose();
        $this->assertSame('lose', $lose);
    }

    public function testItCanChooseSeveralTimes(): void
    {
        $results = Lottery::odds(1, 1)->winner(fn (): string => 'win')->choose(2);
        $this->assertSame(['win', 'win'], $results);

        $results = Lottery::odds(0, 1)->loser(fn (): string => 'lose')->choose(2);
        $this->assertSame(['lose', 'lose'], $results);
    }

    public function testItCanBePassedAsCallable(): void
    {
        // Example...
        // DB::whenQueryingForLongerThan(Interval::seconds(5), Lottery::odds(1, 5)->winner(function ($connection) {
        //     Alert the team
        // }));
        $result = (function (callable $callable) {
            return $callable('winner-chicken', '-dinner');
        })(Lottery::odds(1, 1)->winner(fn ($first, $second): string => 'winner-'.$first.$second));

        $this->assertSame('winner-winner-chicken-dinner', $result);
    }

    public function testWithoutSpecifiedClosuresBooleansAreReturned(): void
    {
        $win = Lottery::odds(1, 1)->choose();
        $this->assertTrue($win);

        $lose = Lottery::odds(0, 1)->choose();
        $this->assertFalse($lose);
    }

    public function testItCanForceWinningResultInTests(): void
    {
        $result = null;
        Lottery::alwaysWin(function () use (&$result): void {
            $result = Lottery::odds(1, 2)->winner(fn (): string => 'winner')->choose(10);
        });

        $this->assertSame([
            'winner', 'winner', 'winner', 'winner', 'winner',
            'winner', 'winner', 'winner', 'winner', 'winner',
        ], $result);
    }

    public function testItCanForceLosingResultInTests(): void
    {
        $result = null;
        Lottery::alwaysLose(function () use (&$result): void {
            $result = Lottery::odds(1, 2)->loser(fn (): string => 'loser')->choose(10);
        });

        $this->assertSame([
            'loser', 'loser', 'loser', 'loser', 'loser',
            'loser', 'loser', 'loser', 'loser', 'loser',
        ], $result);
    }

    public function testItCanForceTheResultViaSequence(): void
    {
        $result = null;
        Lottery::forceResultWithSequence([
            true, false, true, false, true,
            false, true, false, true, false,
        ]);

        $result = Lottery::odds(1, 100)->winner(fn (): string => 'winner')->loser(fn (): string => 'loser')->choose(10);

        $this->assertSame([
            'winner', 'loser', 'winner', 'loser', 'winner',
            'loser', 'winner', 'loser', 'winner', 'loser',
        ], $result);
    }

    public function testItCanHandleMissingSequenceItems(): void
    {
        $result = null;
        Lottery::forceResultWithSequence([
            0 => true,
            1 => true,
            // 2 => ...
            3 => true,
        ], fn (): never => throw new RuntimeException('Missing key in sequence.'));

        $result = Lottery::odds(1, 10000)->winner(fn (): string => 'winner')->loser(fn (): string => 'loser')->choose();
        $this->assertSame('winner', $result);

        $result = Lottery::odds(1, 10000)->winner(fn (): string => 'winner')->loser(fn (): string => 'loser')->choose();
        $this->assertSame('winner', $result);

        $this->expectExceptionObject(new RuntimeException('Missing key in sequence.'));
        Lottery::odds(1, 10000)->winner(fn (): string => 'winner')->loser(fn (): string => 'loser')->choose();
    }

    public function testItThrowsForFloatsOverOne(): void
    {
        $this->expectExceptionObject(new RuntimeException('Float must not be greater than 1.'));

        new Lottery(1.1);
    }

    public function testItThrowsForOutOfLessThanOne(): void
    {
        $this->expectException(RuntimeException::class);

        new Lottery(1, 0);
    }

    public function testItCanWinWithFloat(): void
    {
        $wins = false;

        Lottery::odds(1.0)
            ->winner(function () use (&$wins): void {
                $wins = true;
            })->choose();

        $this->assertTrue($wins);
    }

    public function testItCanLoseWithFloat(): void
    {
        $wins = false;
        $loses = false;

        Lottery::odds(0.0)
            ->winner(function () use (&$wins): void {
                $wins = true;
            })->loser(function () use (&$loses): void {
                $loses = true;
            })->choose();

        $this->assertFalse($wins);
        $this->assertTrue($loses);
    }
}
