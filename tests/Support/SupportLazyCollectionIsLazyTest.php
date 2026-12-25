<?php

namespace Illuminate\Tests\Support;

use Exception;
use Illuminate\Support\Carbon;
use Illuminate\Support\ItemNotFoundException;
use Illuminate\Support\LazyCollection;
use Illuminate\Support\MultipleItemsFoundException;
use Illuminate\Support\Sleep;
use PHPUnit\Framework\TestCase;
use stdClass;

final class SupportLazyCollectionIsLazyTest extends TestCase
{
    use Concerns\CountsEnumerations;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
    }

    public function testMakeWithClosureIsLazy(): void
    {
        [$closure, $recorder] = $this->makeGeneratorFunctionWithRecorder();

        LazyCollection::make($closure);

        $this->assertSame([], $recorder->all());
    }

    public function testMakeWithLazyCollectionIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            LazyCollection::make($collection);
        });
    }

    public function testEagerEnumeratesOnce(): void
    {
        $this->assertEnumeratesOnce(function ($collection): void {
            $collection = $collection->eager();

            $collection->count();
            $collection->all();
        });
    }

    public function testChunkIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->chunk(3);
        });

        $this->assertEnumerates(15, function ($collection): void {
            $collection->chunk(5)->take(3)->all();
        });
    }

    public function testChunkWhileIsLazy(): void
    {
        $collection = LazyCollection::make(['A', 'A', 'B', 'B', 'C', 'C', 'C']);

        $this->assertDoesNotEnumerateCollection($collection, function ($collection): void {
            $collection->chunkWhile(function ($current, $key, $chunk): bool {
                return $current === $chunk->last();
            });
        });

        $this->assertEnumeratesCollection($collection, 3, function ($collection): void {
            $collection->chunkWhile(function ($current, $key, $chunk): bool {
                return $current === $chunk->last();
            })->first();
        });

        $this->assertEnumeratesCollectionOnce($collection, function ($collection): void {
            $collection->chunkWhile(function ($current, $key, $chunk): bool {
                return $current === $chunk->last();
            })->all();
        });
    }

    public function testChunkByIsLazy(): void
    {
        $collection = LazyCollection::make(['A', 'A', 'B', 'B', 'C', 'C', 'C']);

        $this->assertDoesNotEnumerateCollection($collection, function ($collection): void {
            $collection->chunkBy(fn ($value) => $value);
        });

        $this->assertEnumeratesCollection($collection, 3, function ($collection): void {
            $collection->chunkBy(fn ($value) => $value)->first();
        });

        $this->assertEnumeratesCollectionOnce($collection, function ($collection): void {
            $collection->chunkBy(fn ($value) => $value)->all();
        });
    }

    public function testCollapseIsLazy(): void
    {
        $collection = LazyCollection::make([
            [1, 2, 3],
            [4, 5, 6],
            [7, 8, 9],
        ]);

        $this->assertDoesNotEnumerateCollection($collection, function ($collection): void {
            $collection->collapse();
        });

        $this->assertEnumeratesCollection($collection, 1, function ($collection): void {
            $collection->collapse()->take(3)->all();
        });
    }

    public function testCombineIsLazy(): void
    {
        $firstEnumerations = 0;
        $secondEnumerations = 0;
        $first = $this->countEnumerations($this->make([1, 2]), $firstEnumerations);
        $second = $this->countEnumerations($this->make([1, 2]), $secondEnumerations);

        $first->combine($second);

        $this->assertEnumerations(0, $firstEnumerations);
        $this->assertEnumerations(0, $secondEnumerations);

        $first->combine($second)->take(1)->all();

        $this->assertEnumerations(1, $firstEnumerations);
        $this->assertEnumerations(1, $secondEnumerations);
    }

    public function testConcatIsLazy(): void
    {
        $firstEnumerations = 0;
        $secondEnumerations = 0;
        $first = $this->countEnumerations($this->make([1, 2]), $firstEnumerations);
        $second = $this->countEnumerations($this->make([1, 2]), $secondEnumerations);

        $first->concat($second);

        $this->assertEnumerations(0, $firstEnumerations);
        $this->assertEnumerations(0, $secondEnumerations);

        $first->concat($second)->take(2)->all();

        $this->assertEnumerations(2, $firstEnumerations);
        $this->assertEnumerations(0, $secondEnumerations);

        $firstEnumerations = 0;
        $secondEnumerations = 0;

        $first->concat($second)->take(3)->all();

        $this->assertEnumerations(2, $firstEnumerations);
        $this->assertEnumerations(1, $secondEnumerations);
    }

    public function testMultiplyIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->multiply(2);
        });

        $this->assertEnumeratesCollectionOnce(
            $this->make([1, 2, 3]),
            function ($collection) {
                return $collection->multiply(3)->all();
            }
        );
    }

    public function testContainsIsLazy(): void
    {
        $this->assertEnumerates(5, function ($collection): void {
            $collection->contains(5);
        });
    }

    public function testDoesntContainIsLazy(): void
    {
        $this->assertEnumerates(5, function ($collection): void {
            $collection->doesntContain(5);
        });
    }

    public function testContainsStrictIsLazy(): void
    {
        $this->assertEnumerates(5, function ($collection): void {
            $collection->containsStrict(5);
        });
    }

    public function testCountEnumeratesOnce(): void
    {
        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->count();
        });
    }

    public function testCountByIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->countBy();
        });

        $this->assertEnumeratesCollectionOnce(
            $this->make([1, 2, 2, 3]),
            function ($collection): void {
                $collection->countBy()->all();
            }
        );
    }

    public function testCrossJoinIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->crossJoin([1]);
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->crossJoin([1], [2])->all();
        });

        $this->assertDoesNotEnumerate(function ($collection): void {
            $this->assertSame([], LazyCollection::make([1])->crossJoin([], $collection)->all());
        });

        $this->assertDoesNotEnumerate(function ($collection): void {
            $this->assertSame([], LazyCollection::empty()->crossJoin($collection)->all());
        });
    }

    public function testDiffIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->diff([1, 2]);
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->diff([1, 2])->all();
        });
    }

    public function testDiffAssocIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->diffAssoc([1, 2]);
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->diffAssoc([1, 2])->all();
        });
    }

    public function testDiffAssocUsingIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->diffAssocUsing([1, 2], 'strcasecmp');
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->diffAssocUsing([1, 2], 'strcasecmp')->all();
        });
    }

    public function testDiffKeysIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->diffKeys([1, 2]);
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->diffKeys([1, 2])->all();
        });
    }

    public function testDiffKeysUsingIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->diffKeysUsing([1, 2], 'strcasecmp');
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->diffKeysUsing([1, 2], 'strcasecmp')->all();
        });
    }

    public function testDiffUsingIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->diffUsing([1, 2], 'strcasecmp');
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->diffUsing([1, 2], 'strcasecmp')->all();
        });
    }

    public function testDuplicatesIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->duplicates();
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->duplicates()->all();
        });
    }

    public function testDuplicatesStrictIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->duplicatesStrict();
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->duplicatesStrict()->all();
        });
    }

    public function testEachIsLazy(): void
    {
        $this->assertEnumerates(5, function ($collection): void {
            $collection->each(function ($value, $key) {
                if ($value == 5) {
                    return false;
                }
            });
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->each(function ($value, $key): void {
                // Silence is golden!
            });
        });

        $this->assertEnumerates(5, function ($collection) {
            foreach ($collection as $value) {
                if ($value == 5) {
                    return false;
                }
            }
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            foreach ($collection as $value) {
                // Silence is golden!
            }
        });
    }

    public function testEachSpreadIsLazy(): void
    {
        $data = $this->make([[1, 2], [3, 4], [5, 6], [7, 8]]);

        $this->assertEnumeratesCollection($data, 2, function ($collection): void {
            $collection->eachSpread(function ($first, $second, $key) {
                if ($first == 3) {
                    return false;
                }
            });
        });

        $this->assertEnumeratesCollectionOnce($data, function ($collection): void {
            $collection->eachSpread(function ($first, $second, $key): void {
                // Silence is golden!
            });
        });
    }

    public function testEveryIsLazy(): void
    {
        $this->assertEnumerates(2, function ($collection): void {
            $collection->every(function ($value): bool {
                return $value == 1;
            });
        });

        $data = $this->make([['a' => 1], ['a' => 2], ['a' => 3]]);

        $this->assertEnumeratesCollection($data, 2, function ($collection): void {
            $collection->every('a', 1);
        });
    }

    public function testExceptIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->except([1, 2]);
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->except([1, 2])->all();
        });
    }

    public function testFilterIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->filter(function ($value): bool {
                return $value > 5;
            });
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->filter(function ($value): bool {
                return $value > 5;
            })->all();
        });
    }

    public function testFirstIsLazy(): void
    {
        $this->assertEnumerates(1, function ($collection): void {
            $collection->first();
        });

        $this->assertEnumerates(2, function ($collection): void {
            $collection->first(function ($value): bool {
                return $value == 2;
            });
        });
    }

    public function testFirstWhereIsLazy(): void
    {
        $data = $this->make([['a' => 1], ['a' => 2], ['a' => 3]]);

        $this->assertEnumeratesCollection($data, 2, function ($collection): void {
            $collection->firstWhere('a', 2);
        });
    }

    public function testFlatMapIsLazy(): void
    {
        $data = $this->make([1, 2, 3, 4, 5]);

        $this->assertDoesNotEnumerateCollection($data, function ($collection): void {
            $collection->flatMap(function ($values): int|float {
                return array_sum($values);
            });
        });

        $this->assertEnumeratesCollection($data, 3, function ($collection): void {
            $collection->flatMap(function ($value): array {
                return range(1, $value);
            })->take(5)->all();
        });
    }

    public function testFlattenIsLazy(): void
    {
        $data = $this->make([1, [2, 3], [4, 5], [6, 7]]);

        $this->assertDoesNotEnumerateCollection($data, function ($collection): void {
            $collection->flatten();
        });

        $this->assertEnumeratesCollection($data, 2, function ($collection): void {
            $collection->flatten()->take(3)->all();
        });
    }

    public function testFlipIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->flip();
        });

        $this->assertEnumerates(2, function ($collection): void {
            $collection->flip()->take(2)->all();
        });
    }

    public function testForPageIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->forPage(2, 10);
        });

        $this->assertEnumerates(20, function ($collection): void {
            $collection->forPage(2, 10)->all();
        });
    }

    public function testGetIsLazy(): void
    {
        $this->assertEnumerates(5, function ($collection): void {
            $collection->get(4);
        });
    }

    public function testGroupByIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->groupBy(function ($value): int {
                return $value % 5;
            });
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->groupBy(function ($value): int {
                return $value % 5;
            })->all();
        });
    }

    public function testHasIsLazy(): void
    {
        $this->assertEnumerates(5, function ($collection): void {
            $collection->has(4);
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->has('non-existent');
        });
    }

    public function testHasAnyIsLazy(): void
    {
        $this->assertEnumerates(5, function ($collection): void {
            $collection->hasAny(4);
        });

        $this->assertEnumerates(2, function ($collection): void {
            $collection->hasAny([1, 4]);
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->hasAny(['non', 'existent']);
        });
    }

    public function testImplodeEnumeratesOnce(): void
    {
        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->implode(', ');
        });
    }

    public function testIntersectIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->intersect([1, 2, 3]);
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->intersect([1, 2, 3])->all();
        });
    }

    public function testIntersectUsingIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->intersectUsing([1, 2], 'strcasecmp');
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->intersectUsing([1, 2], 'strcasecmp')->all();
        });
    }

    public function testIntersectAssocIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->intersectAssoc([1, 2]);
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->intersectAssoc([1, 2])->all();
        });
    }

    public function testIntersectAssocUsingIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->intersectAssocUsing([1, 2], 'strcasecmp');
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->intersectAssocUsing([1, 2], 'strcasecmp')->all();
        });
    }

    public function testIntersectByKeysIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->intersectByKeys([1, 2, 3]);
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->intersectByKeys([1, 2, 3])->all();
        });
    }

    public function testIsEmptyIsLazy(): void
    {
        $this->assertEnumerates(1, function ($collection): void {
            $collection->isEmpty();
        });
    }

    public function testIsNotEmptyIsLazy(): void
    {
        $this->assertEnumerates(1, function ($collection): void {
            $collection->isNotEmpty();
        });
    }

    public function testContainsOneItemIsLazy(): void
    {
        $this->assertEnumerates(2, function ($collection): void {
            $collection->containsOneItem();
        });
    }

    public function testHasSoleIsLazy(): void
    {
        $this->assertEnumerates(2, function ($collection): void {
            $collection->hasSole();
        });

        $this->assertEnumerates(2, function ($collection): void {
            $collection->hasSole(fn ($item): bool => $item <= 2);
        });

        $this->assertEnumeratesCollection(
            LazyCollection::times(10, fn ($i): array => ['age' => $i]),
            2,
            fn ($collection) => $collection->hasSole('age', '<=', 2),
        );
    }

    public function testHasManyIsLazy(): void
    {
        $this->assertEnumerates(2, function ($collection): void {
            $collection->hasMany();
        });

        $this->assertEnumerates(2, function ($collection): void {
            $collection->hasMany(fn ($item): bool => $item <= 2);
        });

        $this->assertEnumeratesCollection(
            LazyCollection::times(10, fn ($i): array => ['age' => $i]),
            2,
            fn ($collection) => $collection->hasMany('age', '<=', 2),
        );
    }

    public function testJoinIsLazy(): void
    {
        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->join(', ', ' and ');
        });
    }

    public function testJsonSerializeEnumeratesOnce(): void
    {
        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->jsonSerialize();
        });
    }

    public function testKeyByIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->keyBy(function ($value): string {
                return "key-of-{$value}";
            });
        });

        $this->assertEnumerates(2, function ($collection): void {
            $collection->keyBy(function ($value): string {
                return "key-of-{$value}";
            })->take(2)->all();
        });
    }

    public function testKeysIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->keys();
        });

        $this->assertEnumerates(2, function ($collection): void {
            $collection->keys()->take(2)->all();
        });
    }

    public function testLastEnumeratesOnce(): void
    {
        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->last();
        });
    }

    public function testMapIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->map(function ($value): int|float {
                return $value + 1;
            });
        });

        $this->assertEnumerates(2, function ($collection): void {
            $collection->map(function ($value): int|float {
                return $value + 1;
            })->take(2)->all();
        });
    }

    public function testMapIntoIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->mapInto(stdClass::class);
        });

        $this->assertEnumerates(2, function ($collection): void {
            $collection->mapInto(stdClass::class)->take(2)->all();
        });
    }

    public function testMapSpreadIsLazy(): void
    {
        $data = $this->make([[1, 2], [3, 4], [5, 6], [7, 8]]);

        $this->assertDoesNotEnumerateCollection($data, function ($collection): void {
            $collection->mapSpread(function ($first, $second, $key) {
                return $first + $second + $key;
            });
        });

        $this->assertEnumeratesCollection($data, 2, function ($collection): void {
            $collection->mapSpread(function ($first, $second, $key) {
                return $first + $second + $key;
            })->take(2)->all();
        });
    }

    public function testMapToDictionaryIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->mapToDictionary(function ($value, $key): array {
                return [$value => $key];
            });
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->mapToDictionary(function ($value, $key): array {
                return [$value => $key];
            })->all();
        });
    }

    public function testMapToGroupsIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->mapToGroups(function ($value, $key): array {
                return [$value => $key];
            });
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->mapToGroups(function ($value, $key): array {
                return [$value => $key];
            })->all();
        });
    }

    public function testMapWithKeysIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->mapWithKeys(function ($value, $key): array {
                return [$value => $key];
            });
        });

        $this->assertEnumerates(2, function ($collection): void {
            $collection->mapWithKeys(function ($value, $key): array {
                return [$value => $key];
            })->take(2)->all();
        });
    }

    public function testMaxEnumeratesOnce(): void
    {
        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->max();
        });
    }

    public function testMedianEnumeratesOnce(): void
    {
        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->median();
        });
    }

    public function testAvgEnumeratesOnce(): void
    {
        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->avg();
        });
    }

    public function testMergeIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->merge([1, 2, 3]);
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->merge([1, 2, 3])->all();
        });
    }

    public function testMergeRecursiveIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->mergeRecursive([1, 2, 3]);
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->mergeRecursive([1, 2, 3])->all();
        });
    }

    public function testMinEnumeratesOnce(): void
    {
        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->min();
        });
    }

    public function testModeEnumeratesOnce(): void
    {
        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->mode();
        });
    }

    public function testNthIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->nth(5);
        });

        $this->assertEnumerates(11, function ($collection): void {
            $collection->nth(5)->take(3)->all();
        });
    }

    public function testOnlyIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->only(5, 6, 7);
        });

        $this->assertEnumerates(8, function ($collection): void {
            $collection->only(5, 6, 7)->all();
        });
    }

    public function testPadIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->pad(200, null);
            $collection->pad(-200, null);
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->pad(20, null)->all();
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->pad(-20, null)->all();
        });
    }

    public function testPartitionEnumeratesOnce(): void
    {
        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->partition(function ($value): bool {
                return $value > 10;
            });
        });
    }

    public function testPipeDoesNotEnumerate(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->pipe(function (): void {
                // Silence is golden!
            });
        });
    }

    public function testPluckIsLazy(): void
    {
        $data = $this->make([['a' => 1], ['a' => 2], ['a' => 3], ['a' => 4]]);

        $this->assertDoesNotEnumerateCollection($data, function ($collection): void {
            $collection->pluck('a');
        });

        $this->assertEnumeratesCollectionOnce($data, function ($collection): void {
            $collection->pluck('a')->all();
        });
    }

    public function testRandomEnumeratesOnce(): void
    {
        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->random();
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->random(5);
        });
    }

    public function testRangeIsLazy(): void
    {
        $data = LazyCollection::range(10, 1000);

        $this->assertDoesNotEnumerateCollection($data, function ($collection): void {
            $collection->take(50);
        });

        $this->assertEnumeratesCollection($data, 5, function ($collection): void {
            $collection->take(5)->all();
        });
    }

    public function testReduceIsLazy(): void
    {
        $this->assertEnumerates(1, function ($collection): void {
            $this->rescue(function () use ($collection): void {
                $collection->reduce(function ($total, $value): never {
                    throw new Exception('Short-circuit');
                }, 0);
            });
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->reduce(function ($total, $value): float|int|array {
                return $total + $value;
            }, 0);
        });
    }

    public function testReduceSpreadIsLazy(): void
    {
        $this->assertEnumerates(1, function ($collection): void {
            $this->rescue(function () use ($collection): void {
                $collection->reduceSpread(function ($one, $two, $value): never {
                    throw new Exception('Short-circuit');
                }, 0, 0);
            });
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->reduceSpread(function ($total, $max, $value): array {
                return [$total + $value, max($max, $value)];
            }, 0, 0);
        });
    }

    public function testRejectIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->reject(function ($value): int {
                return $value % 2;
            });
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->reject(function ($value): int {
                return $value % 2;
            })->all();
        });
    }

    public function testRememberIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->remember();
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection = $collection->remember();

            $collection->all();
            $collection->all();
        });

        $this->assertEnumerates(5, function ($collection): void {
            $collection = $collection->remember();

            $collection->take(5)->all();
            $collection->take(5)->all();
        });
    }

    public function testReplaceIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->replace([5 => 'a', 10 => 'b']);
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->replace([5 => 'a', 10 => 'b'])->all();
        });
    }

    public function testReplaceRecursiveIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->replaceRecursive([5 => 'a', 10 => 'b']);
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->replaceRecursive([5 => 'a', 10 => 'b'])->all();
        });
    }

    public function testReverseIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->reverse();
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->reverse()->all();
        });
    }

    public function testSearchIsLazy(): void
    {
        $this->assertEnumerates(5, function ($collection): void {
            $collection->search(5);
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->search('missing');
        });
    }

    public function testShuffleIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->shuffle();
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->shuffle()->all();
        });
    }

    public function testSlidingIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->sliding();
        });

        $this->assertEnumerates(2, function ($collection): void {
            $collection->sliding()->take(1)->all();
        });

        $this->assertEnumerates(3, function ($collection): void {
            $collection->sliding()->take(2)->all();
        });

        $this->assertEnumerates(13, function ($collection): void {
            $collection->sliding(3, 5)->take(3)->all();
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->sliding()->all();
        });
    }

    public function testSkipIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->skip(10);
        });

        $this->assertEnumerates(12, function ($collection): void {
            $collection->skip(10)->take(2)->all();
        });
    }

    public function testSkipUntilIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->skipUntil(INF);
        });

        $this->assertEnumerates(10, function ($collection): void {
            $collection->skipUntil(10)->first();
        });

        $this->assertEnumerates(10, function ($collection): void {
            $collection->skipUntil(function ($item): bool {
                return $item === 10;
            })->first();
        });
    }

    public function testSkipWhileIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->skipWhile(1);
        });

        $this->assertEnumerates(2, function ($collection): void {
            $collection->skipWhile(1)->first();
        });

        $this->assertEnumerates(10, function ($collection): void {
            $collection->skipWhile(function ($item): bool {
                return $item < 10;
            })->first();
        });
    }

    public function testSliceIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->slice(2);
            $collection->slice(2, 2);
            $collection->slice(-2, 2);
        });

        $this->assertEnumerates(4, function ($collection): void {
            $collection->slice(2)->take(2)->all();
        });

        $this->assertEnumerates(4, function ($collection): void {
            $collection->slice(2, 2)->all();
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->slice(-2, 2)->all();
        });
    }

    public function testFindFirstOrFailIsLazy(): void
    {
        $this->assertEnumerates(1, function ($collection): void {
            $collection->firstOrFail();
        });

        $this->assertEnumerates(1, function ($collection): void {
            $collection->firstOrFail(function ($item): bool {
                return $item === 1;
            });
        });

        $this->assertEnumerates(100, function ($collection): void {
            try {
                $collection->firstOrFail(function ($item): bool {
                    return $item === 101;
                });
            } catch (ItemNotFoundException) {
                //
            }
        });

        $this->assertEnumerates(2, function ($collection): void {
            $collection->firstOrFail(function ($item): bool {
                return $item % 2 === 0;
            });
        });
    }

    public function testSomeIsLazy(): void
    {
        $this->assertEnumerates(5, function ($collection): void {
            $collection->some(function ($value): bool {
                return $value == 5;
            });
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->some(function ($value): bool {
                return false;
            });
        });
    }

    public function testSoleIsLazy(): void
    {
        $this->assertEnumerates(2, function ($collection): void {
            try {
                $collection->sole();
            } catch (MultipleItemsFoundException) {
                //
            }
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->sole(function ($item): bool {
                return $item === 1;
            });
        });

        $this->assertEnumerates(4, function ($collection): void {
            try {
                $collection->sole(function ($item): bool {
                    return $item % 2 === 0;
                });
            } catch (MultipleItemsFoundException) {
                //
            }
        });
    }

    public function testSortIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->sort();
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->sort()->all();
        });
    }

    public function testSortDescIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->sortDesc();
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->sortDesc()->all();
        });
    }

    public function testSortByIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->sortBy(function ($value) {
                return $value;
            });
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->sortBy(function ($value) {
                return $value;
            })->all();
        });
    }

    public function testSortByDescIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->sortByDesc(function ($value) {
                return $value;
            });
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->sortByDesc(function ($value) {
                return $value;
            })->all();
        });
    }

    public function testSortKeysIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->sortKeys();
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->sortKeys()->all();
        });
    }

    public function testSortKeysDescIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->sortKeysDesc();
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->sortKeysDesc()->all();
        });
    }

    public function testSplitIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->split(4);
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->split(4)->all();
        });
    }

    public function testSumEnumeratesOnce(): void
    {
        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->sum();
        });
    }

    public function testTakeIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->take(10);
        });

        $this->assertEnumerates(10, function ($collection): void {
            $collection->take(10)->all();
        });
    }

    public function testTakeUntilIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->takeUntil(INF);
        });

        $this->assertEnumerates(10, function ($collection): void {
            $collection->takeUntil(10)->all();
        });

        $this->assertEnumerates(10, function ($collection): void {
            $collection->takeUntil(function ($item): bool {
                return $item === 10;
            })->all();
        });
    }

    public function testTakeUntilTimeoutIsLazy(): void
    {
        $timeout = Carbon::now();

        Carbon::setTestNow($timeout);

        $this->assertDoesNotEnumerateCollection(LazyCollection::times(100), function ($collection) use ($timeout): void {
            $collection->takeUntilTimeout($timeout)->all();
        });

        Carbon::setTestNow((clone $timeout)->sub(1, 'minute'));

        $source = LazyCollection::times(100)->tapEach(fn () => Carbon::setTestNow($timeout));

        $this->assertEnumeratesCollection($source, 1, function ($collection) use ($timeout): void {
            $collection->takeUntilTimeout($timeout)->all();
        });

        Carbon::setTestNow((clone $timeout)->sub(1, 'minute'));

        $this->assertEnumeratesCollectionOnce(LazyCollection::times(100), function ($collection) use ($timeout): void {
            $collection->takeUntilTimeout($timeout)->all();
        });
    }

    public function testTakeWhileIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->takeWhile(0);
        });

        $this->assertEnumerates(1, function ($collection): void {
            $collection->takeWhile(0)->all();
        });

        $this->assertEnumerates(10, function ($collection): void {
            $collection->takeWhile(function ($item): bool {
                return $item < 10;
            })->all();
        });
    }

    public function testTapDoesNotEnumerate(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->tap(function ($collection): void {
                // Silence is golden!
            });
        });
    }

    public function testTapEachIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->tapEach(function ($value): void {
                // Silence is golden!
            });
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->tapEach(function ($value): void {
                // Silence is golden!
            })->all();
        });
    }

    public function testThrottleIsLazy(): void
    {
        Sleep::fake();

        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->throttle(10);
        });

        $this->assertEnumerates(5, function ($collection): void {
            $collection->throttle(10)->take(5)->all();
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->throttle(10)->all();
        });

        Sleep::fake(false);
    }

    public function testTimesIsLazy(): void
    {
        $data = LazyCollection::times(INF);

        $this->assertEnumeratesCollection($data, 2, function ($collection): void {
            $collection->take(2)->all();
        });
    }

    public function testToArrayEnumeratesOnce(): void
    {
        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->toArray();
        });
    }

    public function testToJsonEnumeratesOnce(): void
    {
        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->toJson();
        });
    }

    public function testUnionIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->union([4, 5, 6]);
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->union([4, 5, 6])->all();
        });
    }

    public function testUniqueIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->unique();
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->unique()->all();
        });
    }

    public function testUniqueStrictIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->uniqueStrict();
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->uniqueStrict()->all();
        });
    }

    public function testUnlessDoesNotEnumerate(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->unless(true, function ($collection): void {
                // Silence is golden!
            });

            $collection->unless(false, function ($collection): void {
                // Silence is golden!
            });
        });
    }

    public function testUnlessEmptyIsLazy(): void
    {
        $this->assertEnumerates(1, function ($collection): void {
            $collection->unlessEmpty(function ($collection): void {
                // Silence is golden!
            });
        });
    }

    public function testUnlessNotEmptyIsLazy(): void
    {
        $this->assertEnumerates(1, function ($collection): void {
            $collection->unlessNotEmpty(function ($collection): void {
                // Silence is golden!
            });
        });
    }

    public function testUnwrapEnumeratesOne(): void
    {
        $this->assertEnumeratesOnce(function ($collection): void {
            LazyCollection::unwrap($collection);
        });
    }

    public function testValuesIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->values();
        });

        $this->assertEnumerates(2, function ($collection): void {
            $collection->values()->take(2)->all();
        });
    }

    public function testWhenDoesNotEnumerate(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->when(true, function ($collection): void {
                // Silence is golden!
            });

            $collection->when(false, function ($collection): void {
                // Silence is golden!
            });
        });
    }

    public function testWhenEmptyIsLazy(): void
    {
        $this->assertEnumerates(1, function ($collection): void {
            $collection->whenEmpty(function ($collection): void {
                // Silence is golden!
            });
        });
    }

    public function testWhenNotEmptyIsLazy(): void
    {
        $this->assertEnumerates(1, function ($collection): void {
            $collection->whenNotEmpty(function ($collection): void {
                // Silence is golden!
            });
        });
    }

    public function testWhereIsLazy(): void
    {
        $data = $this->make([['a' => 1], ['a' => 2], ['a' => 3], ['a' => 4]]);

        $this->assertDoesNotEnumerateCollection($data, function ($collection): void {
            $collection->where('a', '<', 3);
        });

        $this->assertEnumeratesCollection($data, 1, function ($collection): void {
            $collection->where('a', '<', 3)->take(1)->all();
        });
    }

    public function testWhereBetweenIsLazy(): void
    {
        $data = $this->make([['a' => 1], ['a' => 2], ['a' => 3], ['a' => 4]]);

        $this->assertDoesNotEnumerateCollection($data, function ($collection): void {
            $collection->whereBetween('a', [2, 4]);
        });

        $this->assertEnumeratesCollection($data, 2, function ($collection): void {
            $collection->whereBetween('a', [2, 4])->take(1)->all();
        });
    }

    public function testWhereInIsLazy(): void
    {
        $data = $this->make([['a' => 1], ['a' => 2], ['a' => 3], ['a' => 4]]);

        $this->assertDoesNotEnumerateCollection($data, function ($collection): void {
            $collection->whereIn('a', [2, 3]);
        });

        $this->assertEnumeratesCollection($data, 2, function ($collection): void {
            $collection->whereIn('a', [2, 3])->take(1)->all();
        });
    }

    public function testWhereInstanceOfIsLazy(): void
    {
        $data = $this->make(['a' => 0])->concat(
            $this->make([['a' => 1], ['a' => 2], ['a' => 3], ['a' => 4]])
                ->mapInto(stdClass::class)
        );

        $this->assertDoesNotEnumerateCollection($data, function ($collection): void {
            $collection->whereInstanceOf(stdClass::class);
        });

        $this->assertEnumeratesCollection($data, 2, function ($collection): void {
            $collection->whereInstanceOf(stdClass::class)->take(1)->all();
        });
    }

    public function testWhereInStrictIsLazy(): void
    {
        $data = $this->make([['a' => 1], ['a' => 2], ['a' => 3], ['a' => 4]]);

        $this->assertDoesNotEnumerateCollection($data, function ($collection): void {
            $collection->whereInStrict('a', ['2', 3]);
        });

        $this->assertEnumeratesCollection($data, 3, function ($collection): void {
            $collection->whereInStrict('a', ['2', 3])->take(1)->all();
        });
    }

    public function testWhereNotBetweenIsLazy(): void
    {
        $data = $this->make([['a' => 1], ['a' => 2], ['a' => 3], ['a' => 4]]);

        $this->assertDoesNotEnumerateCollection($data, function ($collection): void {
            $collection->whereNotBetween('a', [1, 2]);
        });

        $this->assertEnumeratesCollection($data, 3, function ($collection): void {
            $collection->whereNotBetween('a', [1, 2])->take(1)->all();
        });
    }

    public function testWhereNotInIsLazy(): void
    {
        $data = $this->make([['a' => 1], ['a' => 2], ['a' => 3], ['a' => 4]]);

        $this->assertDoesNotEnumerateCollection($data, function ($collection): void {
            $collection->whereNotIn('a', [1, 2]);
        });

        $this->assertEnumeratesCollection($data, 3, function ($collection): void {
            $collection->whereNotIn('a', [1, 2])->take(1)->all();
        });
    }

    public function testWhereNotInStrictIsLazy(): void
    {
        $data = $this->make([['a' => 1], ['a' => 2], ['a' => 3], ['a' => 4]]);

        $this->assertDoesNotEnumerateCollection($data, function ($collection): void {
            $collection->whereNotInStrict('a', ['1', 2]);
        });

        $this->assertEnumeratesCollection($data, 2, function ($collection): void {
            $collection->whereNotInStrict('a', [1, '2'])->take(1)->all();
        });
    }

    public function testWhereNotNullIsLazy(): void
    {
        $data = $this->make([['a' => 1], ['a' => null], ['a' => 2], ['a' => 3]]);

        $this->assertDoesNotEnumerateCollection($data, function ($collection): void {
            $collection->whereNotNull('a');
        });

        $this->assertEnumeratesCollectionOnce($data, function ($collection): void {
            $collection->whereNotNull('a')->all();
        });

        $data = $this->make([1, null, 2, null, 3]);

        $this->assertDoesNotEnumerateCollection($data, function ($collection): void {
            $collection->whereNotNull();
        });

        $this->assertEnumeratesCollectionOnce($data, function ($collection): void {
            $collection->whereNotNull()->all();
        });
    }

    public function testWhereNullIsLazy(): void
    {
        $data = $this->make([['a' => 1], ['a' => null], ['a' => 2], ['a' => 3]]);

        $this->assertDoesNotEnumerateCollection($data, function ($collection): void {
            $collection->whereNull('a');
        });

        $this->assertEnumeratesCollectionOnce($data, function ($collection): void {
            $collection->whereNull('a')->all();
        });

        $data = $this->make([1, null, 2, null, 3]);

        $this->assertDoesNotEnumerateCollection($data, function ($collection): void {
            $collection->whereNull();
        });

        $this->assertEnumeratesCollectionOnce($data, function ($collection): void {
            $collection->whereNull()->all();
        });
    }

    public function testWhereStrictIsLazy(): void
    {
        $data = $this->make([['a' => 1], ['a' => 2], ['a' => 3], ['a' => 4]]);

        $this->assertDoesNotEnumerateCollection($data, function ($collection): void {
            $collection->whereStrict('a', 2);
        });

        $this->assertEnumeratesCollection($data, 2, function ($collection): void {
            $collection->whereStrict('a', 2)->take(1)->all();
        });
    }

    public function testWithHeartbeatIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            $collection->withHeartbeat(1, function (): void {
                // Heartbeat callback
            });
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            $collection->withHeartbeat(1, function (): void {
                // Heartbeat callback
            })->all();
        });
    }

    public function testWrapIsLazy(): void
    {
        $this->assertDoesNotEnumerate(function ($collection): void {
            LazyCollection::wrap($collection);
        });

        $this->assertEnumeratesOnce(function ($collection): void {
            LazyCollection::wrap($collection)->all();
        });
    }

    public function testZipIsLazy(): void
    {
        $firstEnumerations = 0;
        $secondEnumerations = 0;
        $first = $this->countEnumerations($this->make([1, 2]), $firstEnumerations);
        $second = $this->countEnumerations($this->make([1, 2]), $secondEnumerations);

        $first->zip($second);

        $this->assertEnumerations(0, $firstEnumerations);
        $this->assertEnumerations(0, $secondEnumerations);

        $first->zip($second)->take(1)->all();

        $this->assertEnumerations(1, $firstEnumerations);
        $this->assertEnumerations(1, $secondEnumerations);
    }

    protected function make($source): LazyCollection
    {
        return new LazyCollection($source);
    }

    protected function rescue($callback): void
    {
        try {
            $callback();
        } catch (Exception) {
            // Silence is golden
        }
    }
}
