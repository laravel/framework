<?php

namespace Illuminate\Tests\Support;

use Illuminate\Support\Collection;
use Locale;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

#[PreserveGlobalState(false)]
class SupportCollectionLocaleSortTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (PHP_VERSION_ID < 80600 || ! extension_loaded('intl')) {
            $this->markTestSkipped('This test requires PHP 8.6 and the intl extension.');
        }
    }

    #[RunInSeparateProcess]
    public function testLocaleSortingUsesTheDefaultLocaleForEachOperation()
    {
        $items = new Collection([
            'first' => ['name' => 'ä', 'rank' => 'a'],
            'last' => ['name' => 'z', 'rank' => 'a'],
            'higher-rank' => ['name' => 'ä', 'rank' => 'b'],
            'duplicate' => ['name' => 'ä', 'rank' => 'a'],
        ]);

        Locale::setDefault('en_US');

        $ascending = $items->sortBy([['name', 'asc'], ['rank', 'desc']], 5);
        $descending = $items->sortBy([['name', 'desc'], ['rank', 'asc']], 5);

        $this->assertSame(['higher-rank', 'first', 'duplicate', 'last'], $ascending->keys()->all());
        $this->assertSame(['last', 'first', 'duplicate', 'higher-rank'], $descending->keys()->all());

        Locale::setDefault('sv_SE');

        $swedish = $items->sortBy([['name', 'asc'], ['rank', 'desc']], 5);

        $this->assertSame(['last', 'higher-rank', 'first', 'duplicate'], $swedish->keys()->all());
    }

    #[RunInSeparateProcess]
    public function testLocaleSortingObservesLocaleChangesFromComparisonCallbacks()
    {
        $comparisons = 0;

        Locale::setDefault('en_US');

        $sorted = (new Collection([
            ['name' => 'a'],
            ['name' => 'ä'],
            ['name' => 'z'],
        ]))->sortBy([
            function () use (&$comparisons) {
                if (++$comparisons === 2) {
                    Locale::setDefault('sv_SE');
                }

                return 0;
            },
            ['name', 'asc'],
        ], 5);

        $this->assertSame(['a', 'z', 'ä'], $sorted->pluck('name')->all());
    }
}
