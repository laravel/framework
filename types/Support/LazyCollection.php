<?php

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;

use function PHPStan\Testing\assertType;

/** @implements Arrayable<int, User> */
class Users implements Arrayable
{
    /**
     * @return \User[]
     */
    public function toArray(): array
    {
        return [new User];
    }
}

$collection = new LazyCollection([new User]);
$arrayable = new Users;
/** @var iterable<int, int> $iterable */
$iterable = [1];
/** @var Traversable<int, string> $traversable */
$traversable = new ArrayIterator(['string']);
$generator = function () {
    yield new User;
};

$associativeCollection = new LazyCollection(['Sam' => new User]);

assertType('Illuminate\Support\LazyCollection<int, User>', $collection);

assertType("Illuminate\Support\LazyCollection<int, 'string'>", new LazyCollection(['string']));
assertType('Illuminate\Support\LazyCollection<string, User>', new LazyCollection(['string' => new User]));
assertType('Illuminate\Support\LazyCollection<int, User>', new LazyCollection($arrayable));
assertType('Illuminate\Support\LazyCollection<int, int>', new LazyCollection($iterable));
assertType('Illuminate\Support\LazyCollection<int, string>', new LazyCollection($traversable));
assertType('Illuminate\Support\LazyCollection<int, User>', new LazyCollection($generator));

assertType('Illuminate\Support\LazyCollection<int, string>', LazyCollection::make(['string']));
assertType('Illuminate\Support\LazyCollection<string, User>', LazyCollection::make(['string' => new User]));
assertType('Illuminate\Support\LazyCollection<int, User>', LazyCollection::make($arrayable));
assertType('Illuminate\Support\LazyCollection<int, int>', LazyCollection::make($iterable));
assertType('Illuminate\Support\LazyCollection<int, string>', LazyCollection::make($traversable));
assertType('Illuminate\Support\LazyCollection<int, User>', LazyCollection::make($generator));

assertType('Illuminate\Support\LazyCollection<int, User>', $collection::times(10, function ($int): User {
    // assertType('int', $int);

    return new User;
}));

assertType('Illuminate\Support\LazyCollection<int, User>', $collection::times(10, function (): User {
    return new User;
}));

assertType('Illuminate\Support\LazyCollection<int, User>', $collection->each(function ($user): void {
    assertType('User', $user);
}));

assertType('Illuminate\Support\LazyCollection<int, int>', $collection::range(1, 100));

assertType('Illuminate\Support\LazyCollection<(int|string), string>', $collection::wrap('string'));
assertType('Illuminate\Support\LazyCollection<(int|string), User>', $collection::wrap(new User));

assertType('Illuminate\Support\LazyCollection<(int|string), string>', $collection::wrap(['string']));
assertType('Illuminate\Support\LazyCollection<(int|string), User>', $collection::wrap(['string' => new User]));

assertType("array<0, 'string'>", $collection::unwrap(['string']));
assertType('array<int, User>', $collection::unwrap(
    $collection
));

assertType('Illuminate\Support\LazyCollection<int, User>', $collection::empty());

assertType('float|int|null', $collection->average());
assertType('float|int|null', $collection->average('string'));
assertType('float|int|null', $collection->average(function ($user): int {
    assertType('User', $user);

    return 1;
}));
assertType('float|int|null', $collection->average(function ($user): float {
    assertType('User', $user);

    return 0.1;
}));

assertType('float|int|null', $collection->median());
assertType('float|int|null', $collection->median('string'));
assertType('float|int|null', $collection->median(['string']));

assertType('array<int, float|int|string>|null', $collection->mode());
assertType('array<int, float|int|string>|null', $collection->mode('string'));
assertType('array<int, float|int|string>|null', $collection->mode(['string']));
assertType('array<int, float|int>|null', (new LazyCollection([1, 2.5, null]))->mode());

assertType('Illuminate\Support\LazyCollection<int, mixed>', $collection->collapse());

assertType('bool', $collection->some(function ($user): bool {
    assertType('User', $user);

    return true;
}));
assertType('bool', $collection::make(['string'])->some('string', '=', 'string'));

assertType('bool', $collection->containsStrict(function ($user): bool {
    assertType('User', $user);

    return true;
}));
assertType('bool', $collection::make(['string'])->containsStrict('string', 'string'));
assertType('bool', $collection::make([['id' => 1]])->containsStrict('id', 1));

assertType('float|int|null', $collection->avg());
assertType('float|int|null', $collection->avg('string'));
assertType('float|int|null', $collection->avg(function ($user): int {
    assertType('User', $user);

    return 1;
}));
assertType('float|int|null', $collection->avg(function ($user): float {
    assertType('User', $user);

    return 0.1;
}));

assertType('bool', $collection->contains(function ($user): bool {
    assertType('User', $user);

    return true;
}));
assertType('bool', $collection->contains(function ($user, $int): bool {
    assertType('int', $int);
    assertType('User', $user);

    return true;
}));
assertType('bool', $collection::make(['string'])->contains('string', '=', 'string'));

assertType('Illuminate\Support\LazyCollection<int, array<int, string|User>>', $collection->crossJoin($collection::make(['string'])));
assertType('Illuminate\Support\LazyCollection<int, array<int, int|User>>', $collection->crossJoin([1, 2]));

assertType('Illuminate\Support\LazyCollection<int, int>', $collection::make([3, 4])->diff([1, 2]));
assertType('Illuminate\Support\LazyCollection<int, string>', $collection::make(['string-1'])->diff(['string-2']));

assertType('Illuminate\Support\LazyCollection<int, int>', $collection::make([3, 4])->diffUsing([1, 2], function ($intA, $intB): int {
    assertType('int', $intA);
    assertType('int', $intB);

    return -1;
}));
assertType('Illuminate\Support\LazyCollection<int, string>', $collection::make(['string-1'])->diffUsing(['string-2'], function ($stringA, $stringB): int {
    assertType('string', $stringA);
    assertType('string', $stringB);

    return -1;
}));

assertType('Illuminate\Support\LazyCollection<int, int>', $collection::make([3, 4])->diffAssoc([1, 2]));
assertType('Illuminate\Support\LazyCollection<string, string>', $collection::make(['string' => 'string'])->diffAssoc(['string' => 'string']));

assertType('Illuminate\Support\LazyCollection<int, int>', $collection::make([3, 4])->diffAssocUsing([1, 2], function ($intA, $intB): int {
    assertType('int', $intA);
    assertType('int', $intB);

    return -1;
}));
assertType('Illuminate\Support\LazyCollection<int, string>', $collection::make(['string-1'])->diffAssocUsing(['string-2'], function ($intA, $intB): int {
    assertType('int', $intA);
    assertType('int', $intB);

    return -1;
}));

assertType('Illuminate\Support\LazyCollection<int, int>', $collection::make([3, 4])->diffKeys([1, 2]));
assertType('Illuminate\Support\LazyCollection<string, string>', $collection::make(['string' => 'string'])->diffKeys(['string' => 'string']));

assertType('Illuminate\Support\LazyCollection<string, int>', $collection::make(['a' => 1])->intersectAssocUsing(['A' => 1], function ($keyA, $keyB): int {
    assertType('string', $keyA);
    assertType('string', $keyB);

    return strcasecmp($keyA, $keyB);
}));

assertType('Illuminate\Support\LazyCollection<int, int>', $collection::make([3, 4])->diffKeysUsing([1, 2], function ($intA, $intB): int {
    assertType('int', $intA);
    assertType('int', $intB);

    return -1;
}));
assertType('Illuminate\Support\LazyCollection<int, string>', $collection::make(['string-1'])->diffKeysUsing(['string-2'], function ($intA, $intB): int {
    assertType('int', $intA);
    assertType('int', $intB);

    return -1;
}));

assertType('Illuminate\Support\LazyCollection<string, string>', $collection::make(['string' => 'string'])
    ->duplicates());
assertType('Illuminate\Support\LazyCollection<int, User>', $collection->duplicates('name', true));
assertType('Illuminate\Support\LazyCollection<int, int|string>', $collection::make([3, 'string'])
    ->duplicates(function ($intOrString): bool {
        assertType('int|string', $intOrString);

        return true;
    }));

assertType('Illuminate\Support\LazyCollection<string, string>', $collection::make(['string' => 'string'])
    ->duplicatesStrict());
assertType('Illuminate\Support\LazyCollection<int, User>', $collection->duplicatesStrict('name'));
assertType('Illuminate\Support\LazyCollection<int, int|string>', $collection::make([3, 'string'])
    ->duplicatesStrict(function ($intOrString): bool {
        assertType('int|string', $intOrString);

        return true;
    }));

assertType('Illuminate\Support\LazyCollection<int, User>', $collection->each(function ($user): null {
    assertType('User', $user);

    return null;
}));
assertType('Illuminate\Support\LazyCollection<int, User>', $collection->each(function ($user): void {
    assertType('User', $user);
}));

assertType('Illuminate\Support\LazyCollection<int, array{string}>', $collection::make([['string']])
    ->eachSpread(function ($int, $string): null {
        // assertType('int', $int);
        // assertType('int', $string);

        return null;
    }));
assertType('Illuminate\Support\LazyCollection<int, array{int, string}>', $collection::make([[1, 'string']])
    ->eachSpread(function ($int, $string): void {
        // assertType('int', $int);
        // assertType('int', $string);
    }));

assertType('bool', $collection->every(function ($user, $int): bool {
    assertType('int', $int);
    assertType('User', $user);

    return true;
}));
assertType('bool', $collection::make(['string'])->every('string', '=', 'string'));

assertType('Illuminate\Support\LazyCollection<string, string>', $collection::make(['string' => 'string'])->except(['string']));
assertType('Illuminate\Support\LazyCollection<int, User>', $collection->except([1]));
assertType('Illuminate\Support\LazyCollection<int, string>', $collection::make(['string'])
    ->except([1]));

assertType('Illuminate\Support\LazyCollection<int, User>', $collection->filter());
assertType('Illuminate\Support\LazyCollection<int, User>', $collection->filter(function ($user): bool {
    assertType('User', $user);

    return true;
}));

assertType('Illuminate\Support\LazyCollection<int, User>', $collection->filter());
assertType('Illuminate\Support\LazyCollection<int, User>', $collection->filter(function ($user): bool {
    assertType('User', $user);

    return true;
}));

assertType('Illuminate\Support\LazyCollection<int, User>|true', $collection->when(true, function ($collection): bool {
    assertType('Illuminate\Support\LazyCollection<int, User>', $collection);

    return true;
}));
assertType('Illuminate\Support\LazyCollection<int, User>', $collection->when(true, function ($collection): void {
    assertType('Illuminate\Support\LazyCollection<int, User>', $collection);
}));
assertType("'string'|Illuminate\Support\LazyCollection<int, User>", $collection->when(true, function ($collection): string {
    assertType('Illuminate\Support\LazyCollection<int, User>', $collection);

    return 'string';
}));

assertType('Illuminate\Support\LazyCollection<int, User>|true', $collection->whenEmpty(function ($collection): bool {
    assertType('Illuminate\Support\LazyCollection<int, User>', $collection);

    return true;
}));
assertType('Illuminate\Support\LazyCollection<int, User>', $collection->whenEmpty(function ($collection): void {
    assertType('Illuminate\Support\LazyCollection<int, User>', $collection);
}));
assertType("'string'|Illuminate\Support\LazyCollection<int, User>", $collection->whenEmpty(function ($collection): string {
    assertType('Illuminate\Support\LazyCollection<int, User>', $collection);

    return 'string';
}));

assertType('Illuminate\Support\LazyCollection<int, User>|true', $collection->whenNotEmpty(function ($collection): bool {
    assertType('Illuminate\Support\LazyCollection<int, User>', $collection);

    return true;
}));
assertType('Illuminate\Support\LazyCollection<int, User>', $collection->whenNotEmpty(function ($collection): void {
    assertType('Illuminate\Support\LazyCollection<int, User>', $collection);
}));
assertType("'string'|Illuminate\Support\LazyCollection<int, User>", $collection->whenNotEmpty(function ($collection): string {
    assertType('Illuminate\Support\LazyCollection<int, User>', $collection);

    return 'string';
}));

assertType('Illuminate\Support\LazyCollection<int, User>|true', $collection->unless(true, function ($collection): bool {
    assertType('Illuminate\Support\LazyCollection<int, User>', $collection);

    return true;
}));
assertType('Illuminate\Support\LazyCollection<int, User>', $collection->unless(true, function ($collection): void {
    assertType('Illuminate\Support\LazyCollection<int, User>', $collection);
}));
assertType("'string'|Illuminate\Support\LazyCollection<int, User>", $collection->unless(true, function ($collection): string {
    assertType('Illuminate\Support\LazyCollection<int, User>', $collection);

    return 'string';
}));

assertType('Illuminate\Support\LazyCollection<int, User>|true', $collection->unlessEmpty(function ($collection): bool {
    assertType('Illuminate\Support\LazyCollection<int, User>', $collection);

    return true;
}));
assertType('Illuminate\Support\LazyCollection<int, User>', $collection->unlessEmpty(function ($collection): void {
    assertType('Illuminate\Support\LazyCollection<int, User>', $collection);
}));
assertType("'string'|Illuminate\Support\LazyCollection<int, User>", $collection->unlessEmpty(function ($collection): string {
    assertType('Illuminate\Support\LazyCollection<int, User>', $collection);

    return 'string';
}));

assertType('Illuminate\Support\LazyCollection<int, User>|true', $collection->unlessNotEmpty(function ($collection): bool {
    assertType('Illuminate\Support\LazyCollection<int, User>', $collection);

    return true;
}));
assertType('Illuminate\Support\LazyCollection<int, User>', $collection->unlessNotEmpty(function ($collection): void {
    assertType('Illuminate\Support\LazyCollection<int, User>', $collection);
}));
assertType("'string'|Illuminate\Support\LazyCollection<int, User>", $collection->unlessNotEmpty(function ($collection): string {
    assertType('Illuminate\Support\LazyCollection<int, User>', $collection);

    return 'string';
}));

assertType("Illuminate\Support\LazyCollection<int, array{string: string}>", $collection::make([['string' => 'string']])
    ->where('string'));
assertType("Illuminate\Support\LazyCollection<int, array{string: string}>", $collection::make([['string' => 'string']])
    ->where('string', '=', 'string'));
assertType("Illuminate\Support\LazyCollection<int, array{string: string}>", $collection::make([['string' => 'string']])
    ->where('string', 'string'));

assertType('Illuminate\Support\LazyCollection<int, User>', $collection->whereNull());
assertType('Illuminate\Support\LazyCollection<int, User>', $collection->whereNull('foo'));

assertType('Illuminate\Support\LazyCollection<int, User>', $collection->whereNotNull());
assertType('Illuminate\Support\LazyCollection<int, User>', $collection->whereNotNull('foo'));

assertType("Illuminate\Support\LazyCollection<int, array{string: int}>", $collection::make([['string' => 2]])
    ->whereStrict('string', 2));

assertType("Illuminate\Support\LazyCollection<int, array{string: int}>", $collection::make([['string' => 2]])
    ->whereIn('string', [2]));

assertType("Illuminate\Support\LazyCollection<int, array{string: int}>", $collection::make([['string' => 2]])
    ->whereInStrict('string', [2]));

assertType("Illuminate\Support\LazyCollection<int, array{string: int}>", $collection::make([['string' => 2]])
    ->whereBetween('string', [1, 3]));

assertType("Illuminate\Support\LazyCollection<int, array{string: int}>", $collection::make([['string' => 2]])
    ->whereNotBetween('string', [1, 3]));

assertType("Illuminate\Support\LazyCollection<int, array{string: int}>", $collection::make([['string' => 2]])
    ->whereNotIn('string', [2]));

assertType("Illuminate\Support\LazyCollection<int, array{string: int}>", $collection::make([['string' => 2]])
    ->whereNotInStrict('string', [2]));

assertType('Illuminate\Support\LazyCollection<int, User>', $collection::make([new User, 1])
    ->whereInstanceOf(User::class));

assertType('Illuminate\Support\LazyCollection<int, User>', $collection::make([new User, 1])
    ->whereInstanceOf([User::class, User::class]));

assertType('User|null', $collection->first());
assertType('User|null', $collection->first(function ($user): bool {
    assertType('User', $user);

    return true;
}));
assertType("'string'|User", $collection->first(function ($user): bool {
    assertType('User', $user);

    return false;
}, 'string'));
assertType("'string'|User", $collection->first(null, function (): string {
    return 'string';
}));

assertType('User|null', $collection->last());
assertType('User|null', $collection->last(function ($user): bool {
    assertType('User', $user);

    return true;
}));
assertType("'string'|User", $collection->last(function ($user): bool {
    assertType('User', $user);

    return false;
}, 'string'));
assertType("'string'|User", $collection->last(null, function (): string {
    return 'string';
}));

assertType('Illuminate\Support\LazyCollection<int, mixed>', $collection->flatten());
assertType('Illuminate\Support\LazyCollection<int, mixed>', $collection::make(['string' => 'string'])->flatten(4));

assertType('User|null', $collection->firstWhere('string', 'string'));
assertType('User|null', $collection->firstWhere('string', 'string', 'string'));

assertType('Illuminate\Support\LazyCollection<string, int>', $collection::make(['string'])->flip());

assertType('Illuminate\Support\LazyCollection<(int|string), Illuminate\Support\LazyCollection<int, User>>', $collection->groupBy('name'));
assertType('Illuminate\Support\LazyCollection<(int|string), Illuminate\Support\LazyCollection<int, User>>', $collection->groupBy('name', true));
assertType('Illuminate\Support\LazyCollection<(int|string), Illuminate\Support\LazyCollection<int, mixed>>', $collection->groupBy(['name', 'email']));
assertType('Illuminate\Support\LazyCollection<string, Illuminate\Support\LazyCollection<int, User>>', $collection->groupBy(function ($user, $int): string {
    assertType('User', $user);
    assertType('int', $int);

    return 'foo';
}));
assertType('Illuminate\Support\LazyCollection<int, Illuminate\Support\LazyCollection<int, User>>', $collection->groupBy(static fn ($user): int => 0));
assertType('Illuminate\Support\LazyCollection<(int|string), Illuminate\Support\LazyCollection<int, User>>', $collection->groupBy(static fn ($user) => Digit::One));
assertType('Illuminate\Support\LazyCollection<(int|string), Illuminate\Support\LazyCollection<int, User>>', $collection->groupBy(static fn ($user) => NamedDigit::One));
assertType('Illuminate\Support\LazyCollection<(int|string), Illuminate\Support\LazyCollection<int, User>>', $collection->groupBy(static fn ($user) => NumberedDigit::One));

assertType("Illuminate\Support\LazyCollection<string, Illuminate\Support\LazyCollection<string, User>>", $collection->keyBy(fn ($user): string => 'bar')->groupBy(function ($user): string {
    return 'foo';
}, preserveKeys: true));

assertType('Illuminate\Support\LazyCollection<(int|string), User>', $collection->keyBy('name'));
assertType('Illuminate\Support\LazyCollection<string, User>', $collection->keyBy(function ($user, $int): string {
    assertType('User', $user);
    assertType('int', $int);

    return 'foo';
}));
assertType('Illuminate\Support\LazyCollection<int, User>', $collection->keyBy(static fn ($user): int => 0));
assertType('Illuminate\Support\LazyCollection<(int|string), User>', $collection->keyBy(static fn ($user) => Digit::One));
assertType('Illuminate\Support\LazyCollection<(int|string), User>', $collection->keyBy(static fn ($user) => NamedDigit::One));
assertType('Illuminate\Support\LazyCollection<(int|string), User>', $collection->keyBy(static fn ($user) => NumberedDigit::One));

assertType('bool', $collection->has(0));
assertType('bool', $collection->has([0, 1]));

assertType('string', $collection->implode(function ($user, $index): string {
    assertType('User', $user);
    assertType('int', $index);

    return 'string';
}));

assertType('Illuminate\Support\LazyCollection<int, User>', $collection->intersect([new User]));

assertType('Illuminate\Support\LazyCollection<int, User>', $collection->intersectByKeys([new User]));

assertType('Illuminate\Support\LazyCollection<int, int>', $collection->keys());

assertType('User|null', $collection->last());
assertType('User|null', $collection->last(function ($user, $int): bool {
    assertType('User', $user);
    assertType('int', $int);

    return true;
}));
assertType("'string'|User", $collection->last(function (): bool {
    return true;
}, 'string'));
assertType("'string'|User", $collection->last(null, function (): string {
    return 'string';
}));

assertType('Illuminate\Support\LazyCollection<int, int>', $collection->map(function (): int {
    return 1;
}));
assertType('Illuminate\Support\LazyCollection<int, string>', $collection->map(function (): string {
    return 'string';
}));

assertType('Illuminate\Support\LazyCollection<int, string>', $collection::make(['string'])
    ->map(function ($string, $int): string {
        assertType('string', $string);
        assertType('int', $int);

        return (string) $string;
    }));

assertType('Illuminate\Support\LazyCollection<int, string>', $collection::make(['string'])
    ->mapSpread(function (): string {
        return 'string';
    }));

assertType('Illuminate\Support\LazyCollection<int, int>', $collection::make(['string'])
    ->mapSpread(function (): int {
        return 1;
    }));

assertType('Illuminate\Support\LazyCollection<string, array<int, int>>', $collection::make(['string', 'string'])
    ->mapToDictionary(function ($stringValue, $stringKey): array {
        assertType('string', $stringValue);
        assertType('int', $stringKey);

        return ['string' => 1];
    }));

assertType('Illuminate\Support\LazyCollection<string, Illuminate\Support\LazyCollection<int, int>>', $collection::make(['string', 'string'])
    ->mapToGroups(function ($stringValue, $stringKey): array {
        assertType('string', $stringValue);
        assertType('int', $stringKey);

        return ['string' => 1];
    }));

assertType('Illuminate\Support\LazyCollection<string, int>', $collection::make(['string'])
    ->mapWithKeys(function ($string, $int): array {
        assertType('string', $string);
        assertType('int', $int);

        return ['string' => 1];
    }));

assertType('Illuminate\Support\LazyCollection<int, string>', $collection::make(['string'])
    ->flatMap(function ($string, $int): array {
        assertType('string', $string);
        assertType('int', $int);

        return [0 => 'string'];
    }));

assertType('Illuminate\Support\LazyCollection<int, User>', $collection->mapInto(User::class));

assertType('Illuminate\Support\LazyCollection<int, int>', $collection::make([1])->merge([2]));
assertType('Illuminate\Support\LazyCollection<int, string>', $collection::make(['string'])->merge(['string']));

assertType('Illuminate\Support\LazyCollection<int, int|string>', $collection::make([1])->merge(['string']));
assertType('Illuminate\Support\LazyCollection<int, int|string>', $collection::make(['string'])->merge([1]));

assertType('Illuminate\Support\LazyCollection<int, int>', $collection::make([1])->mergeRecursive([2]));
assertType('Illuminate\Support\LazyCollection<int, string>', $collection::make(['string'])->mergeRecursive(['string']));

assertType('Illuminate\Support\LazyCollection<string, int>', $collection::make(['string' => 'string'])->combine([2]));
assertType('Illuminate\Support\LazyCollection<int, int>', $collection::make([1])->combine([1]));

assertType('Illuminate\Support\LazyCollection<int, int>', $collection::make([1])->union([1]));
assertType('Illuminate\Support\LazyCollection<string, string>', $collection::make(['string' => 'string'])->union(['string' => 'string']));
assertType('Illuminate\Support\LazyCollection<string, int|string>', $collection::make(['string' => 'string'])->union(['other' => 1]));

assertType('null', $collection::make()->min());
assertType('int|null', $collection::make([1])->min());
assertType('mixed', $collection::make([1])->min('string'));
assertType("'foo'|null", $collection::make([1])->min(function ($int): string {
    assertType('int', $int);

    return 'foo';
}));
assertType('mixed', $collection::make([new User])->min('id'));

assertType('null', $collection::make()->max());
assertType('int|null', $collection::make([1])->max());
assertType('mixed', $collection::make([1])->max('string'));
assertType("'foo'|null", $collection::make([1])->max(function ($int): string {
    assertType('int', $int);

    return 'foo';
}));
assertType('mixed', $collection::make([new User])->max('id'));

assertType('Illuminate\Support\LazyCollection<int, User>', $collection->nth(1, 2));

assertType('Illuminate\Support\LazyCollection<string, string>', $collection::make(['string' => 'string'])->only(['string']));
assertType('Illuminate\Support\LazyCollection<int, User>', $collection->only([1]));
assertType('Illuminate\Support\LazyCollection<int, string>', $collection::make(['string'])
    ->only([1]));

assertType('Illuminate\Support\LazyCollection<int, User>', $collection->forPage(1, 2));

assertType('Illuminate\Support\LazyCollection<int<0, 1>, Illuminate\Support\LazyCollection<int, User>>', $collection->partition(function ($user, $int): bool {
    assertType('User', $user);
    assertType('int', $int);

    return true;
}));
assertType('Illuminate\Support\LazyCollection<int<0, 1>, Illuminate\Support\LazyCollection<int, string>>', $collection::make(['string'])->partition('string', '=', 'string'));
assertType('Illuminate\Support\LazyCollection<int<0, 1>, Illuminate\Support\LazyCollection<int, string>>', $collection::make(['string'])->partition('string', 'string'));
assertType('Illuminate\Support\LazyCollection<int<0, 1>, Illuminate\Support\LazyCollection<int, string>>', $collection::make(['string'])->partition('string'));

assertType('Illuminate\Support\LazyCollection<int, int>', $collection::make([1])->concat([2]));
assertType('Illuminate\Support\LazyCollection<int, string>', $collection::make(['string'])->concat(['string']));
assertType('Illuminate\Support\LazyCollection<int, int|string>', $collection::make([1])->concat(['string']));

assertType('Illuminate\Support\LazyCollection<int, int>', $collection::make([1])->random(2));
assertType('string', $collection::make(['string'])->random());

assertType('1|null', $collection
    ->reduce(function ($null, $user): int {
        assertType('User', $user);
        assertType('1|null', $null);

        return 1;
    }));
assertType('0|1', $collection
    ->reduce(function ($int, $user): int {
        assertType('User', $user);
        assertType('0|1', $int);

        return 1;
    }, 0));
assertType('0|1', $collection
    ->reduce(function ($int, $user, $key): int {
        assertType('User', $user);
        assertType('0|1', $int);
        assertType('int', $key);

        return 1;
    }, 0));

assertType('1|null', $collection
    ->reduceWithKeys(function ($null, $user): int {
        assertType('User', $user);
        assertType('1|null', $null);

        return 1;
    }));
assertType('0|1', $collection
    ->reduceWithKeys(function ($int, $user): int {
        assertType('User', $user);
        assertType('0|1', $int);

        return 1;
    }, 0));
assertType('0|1', $collection
    ->reduceWithKeys(function ($int, $user, $key): int {
        assertType('User', $user);
        assertType('0|1', $int);
        assertType('int', $key);

        return 1;
    }, 0));
assertType("'bar'|'foo'", $collection::make([])->reduce(static fn (): string => 'foo', 'bar'));

assertType('Illuminate\Support\LazyCollection<int, int>', $collection::make([1])->replace([1]));
assertType('Illuminate\Support\LazyCollection<int, User>', $collection->replace([new User]));
assertType('Illuminate\Support\LazyCollection<int, int|User>', $collection->replace([1]));

assertType('Illuminate\Support\LazyCollection<int, int>', $collection::make([1])->replaceRecursive([1]));
assertType('Illuminate\Support\LazyCollection<int, User>', $collection->replaceRecursive([new User]));

assertType('Illuminate\Support\LazyCollection<int, User>', $collection->reverse());

// assertType('int|bool', $collection::make([1])->search(2));
// assertType('string|bool', $collection::make(['string' => 'string'])->search('string'));
// assertType('int|bool', $collection->search(function ($user, $int) {
//     assertType('User', $user);
//     assertType('int', $int);

//    return true;
// }));

assertType('Illuminate\Support\LazyCollection<int, int>', $collection::make([1])->shuffle());
assertType('Illuminate\Support\LazyCollection<int, User>', $collection->shuffle());

assertType('Illuminate\Support\LazyCollection<int, int>', $collection::make([1])->skip(1));
assertType('Illuminate\Support\LazyCollection<int, User>', $collection->skip(1));

assertType('Illuminate\Support\LazyCollection<int, int>', $collection::make([1])->skipUntil(1));
assertType('Illuminate\Support\LazyCollection<int, User>', $collection->skipUntil(new User));
assertType('Illuminate\Support\LazyCollection<int, User>', $collection->skipUntil(function ($user, $int): bool {
    assertType('User', $user);
    assertType('int', $int);

    return true;
}));

assertType('Illuminate\Support\LazyCollection<int, int>', $collection::make([1])->skipWhile(1));
assertType('Illuminate\Support\LazyCollection<int, User>', $collection->skipWhile(new User));
assertType('Illuminate\Support\LazyCollection<int, User>', $collection->skipWhile(function ($user, $int): bool {
    assertType('User', $user);
    assertType('int', $int);

    return true;
}));

assertType('Illuminate\Support\LazyCollection<int, int>', $collection::make([1])->slice(1));
assertType('Illuminate\Support\LazyCollection<int, User>', $collection->slice(1, 2));

assertType('Illuminate\Support\LazyCollection<int, Illuminate\Support\LazyCollection<int, User>>', $collection->split(3));
assertType('Illuminate\Support\LazyCollection<int, Illuminate\Support\LazyCollection<int, int>>', $collection::make([1])->split(3));

assertType('string', $collection::make(['string' => 'string'])->sole('string', 'string'));
assertType('string', $collection::make(['string' => 'string'])->sole('string', '=', 'string'));
assertType('User', $collection->sole(function ($user, $int): bool {
    assertType('User', $user);
    assertType('int', $int);

    return true;
}));

assertType('User', $collection->firstOrFail());
assertType('User', $collection->firstOrFail('string', 'string'));
assertType('User', $collection->firstOrFail('string', '=', 'string'));
assertType('User', $collection->firstOrFail(function ($user, $int): bool {
    assertType('User', $user);
    assertType('int', $int);

    return true;
}));

assertType('Illuminate\Support\LazyCollection<int, Illuminate\Support\LazyCollection<int, string>>', $collection::make(['string'])->chunk(1));
assertType('Illuminate\Support\LazyCollection<int, Illuminate\Support\LazyCollection<int, User>>', $collection->chunk(2));
assertType('Illuminate\Support\LazyCollection<int, Illuminate\Support\LazyCollection<string, User>>', $associativeCollection->chunk(2));
assertType('Illuminate\Support\LazyCollection<int, Illuminate\Support\LazyCollection<int, User>>', $associativeCollection->chunk(2, false));

assertType('Illuminate\Support\LazyCollection<int, Illuminate\Support\LazyCollection<int, User>>', $collection->chunkWhile(function ($user, $int, $collection): bool {
    assertType('User', $user);
    assertType('int', $int);
    assertType('Illuminate\Support\Collection<int, User>', $collection);

    return true;
}));

assertType('Illuminate\Support\LazyCollection<int, Illuminate\Support\LazyCollection<int, User>>', $collection->chunkBy(fn ($user) => $user->getKey()));
assertType('Illuminate\Support\LazyCollection<int, Illuminate\Support\LazyCollection<int, User>>', $collection->chunkBy('name'));

assertType('Illuminate\Support\LazyCollection<int, User>', $collection->sort(function ($userA, $userB): int {
    assertType('User', $userA);
    assertType('User', $userB);

    return 1;
}));
assertType('Illuminate\Support\LazyCollection<int, User>', $collection->sort());

assertType('Illuminate\Support\LazyCollection<int, User>', $collection->sortDesc());
assertType('Illuminate\Support\LazyCollection<int, User>', $collection->sortDesc(2));

assertType('Illuminate\Support\LazyCollection<int, User>', $collection->sortBy(function ($user, $int): int {
    // assertType('User', $user);
    // assertType('int', $int);

    return 1;
}));
assertType('Illuminate\Support\LazyCollection<int, User>', $collection->sortBy('string'));
assertType('Illuminate\Support\LazyCollection<int, User>', $collection->sortBy('string', 1, false));
assertType('Illuminate\Support\LazyCollection<int, User>', $collection->sortBy([
    ['string', 'asc'],
    ['foo', SortDirection::Descending],
]));
assertType('Illuminate\Support\LazyCollection<int, User>', $collection->sortBy([function ($user, $int): int {
    // assertType('User', $user);
    // assertType('int', $int);

    return 1;
}]));

assertType('Illuminate\Support\LazyCollection<int, User>', $collection->sortByDesc(function ($user, $int): int {
    // assertType('User', $user);
    // assertType('int', $int);

    return 1;
}));
assertType('Illuminate\Support\LazyCollection<int, User>', $collection->sortByDesc('string'));
assertType('Illuminate\Support\LazyCollection<int, User>', $collection->sortByDesc('string', 1));
assertType('Illuminate\Support\LazyCollection<int, User>', $collection->sortByDesc([
    ['string', 'asc'],
    ['foo', SortDirection::Descending],
]));
assertType('Illuminate\Support\LazyCollection<int, User>', $collection->sortByDesc([function ($user, $int): int {
    // assertType('User', $user);
    // assertType('int', $int);

    return 1;
}]));

assertType('Illuminate\Support\LazyCollection<int, int>', $collection::make([1])->sortKeys());
assertType('Illuminate\Support\LazyCollection<string, string>', $collection::make(['string' => 'string'])->sortKeys(1, true));

assertType('Illuminate\Support\LazyCollection<int, int>', $collection::make([1])->sortKeysDesc());
assertType('Illuminate\Support\LazyCollection<string, string>', $collection::make(['string' => 'string'])->sortKeysDesc(1));

assertType('mixed', $collection::make([1])->sum('string'));
assertType('int<1, 2>', $collection::make(['string'])->sum(function ($string): int {
    assertType('string', $string);

    return mt_rand(1, 2);
}));

assertType('Illuminate\Support\LazyCollection<int, int>', $collection::make([1])->take(1));
assertType('Illuminate\Support\LazyCollection<int, User>', $collection->take(1));

assertType('Illuminate\Support\LazyCollection<int, int>', $collection::make([1])->takeUntil(1));
assertType('Illuminate\Support\LazyCollection<int, User>', $collection->takeUntil(new User));
assertType('Illuminate\Support\LazyCollection<int, User>', $collection->takeUntil(function ($user, $int): bool {
    assertType('User', $user);
    assertType('int', $int);

    return true;
}));

assertType('Illuminate\Support\LazyCollection<int, User>', $collection->takeUntilTimeout(new DateTime()));
assertType('Illuminate\Support\LazyCollection<int, User>', $collection->takeUntilTimeout(new DateTime(), function ($user, $int): void {
    assertType('User|null', $user);
    // assertType('int|null', $int);
}));

assertType('Illuminate\Support\LazyCollection<int, int>', $collection::make([1])->takeWhile(1));
assertType('Illuminate\Support\LazyCollection<int, User>', $collection->takeWhile(new User));
assertType('Illuminate\Support\LazyCollection<int, User>', $collection->takeWhile(function ($user, $int): bool {
    assertType('User', $user);
    assertType('int', $int);

    return true;
}));

assertType('Illuminate\Support\LazyCollection<int, User>', $collection->tap(function ($collection): void {
    assertType('Illuminate\Support\LazyCollection<int, User>', $collection);
}));

assertType('Illuminate\Support\LazyCollection<int, 1>', $collection->pipe(function ($collection): LazyCollection {
    assertType('Illuminate\Support\LazyCollection<int, User>', $collection);

    return new LazyCollection([1]);
}));
assertType('1', $collection::make([1])->pipe(function ($collection): int {
    assertType('Illuminate\Support\LazyCollection<int, int>', $collection);

    return 1;
}));

assertType('User', $collection->pipeInto(User::class));

assertType('Illuminate\Support\LazyCollection<(int|string), mixed>', $collection::make(['string' => 'string'])->pluck('string'));
assertType('Illuminate\Support\LazyCollection<(int|string), mixed>', $collection::make(['string' => 'string'])->pluck('string', 'string'));

assertType('Illuminate\Support\LazyCollection<int, User>', $collection->reject());
assertType('Illuminate\Support\LazyCollection<int, User>', $collection->reject(function ($user): bool {
    assertType('User', $user);

    return true;
}));

assertType('Illuminate\Support\LazyCollection<int, User>', $collection->tapEach(function ($user, $int): null {
    assertType('User', $user);
    assertType('int', $int);

    return null;
}));

assertType('Illuminate\Support\LazyCollection<int, User>', $collection->unique());
assertType('Illuminate\Support\LazyCollection<int, User>', $collection->unique(function ($user, $int) {
    assertType('User', $user);
    assertType('int', $int);

    return $user->getTable();
}));
assertType('Illuminate\Support\LazyCollection<string, string>', $collection::make(['string' => 'string'])->unique(function ($stringA, $stringB) {
    assertType('string', $stringA);
    assertType('string', $stringB);

    return $stringA;
}, true));

assertType('Illuminate\Support\LazyCollection<int, User>', $collection->uniqueStrict());
assertType('Illuminate\Support\LazyCollection<int, User>', $collection->uniqueStrict(function ($user, $int) {
    assertType('User', $user);
    assertType('int', $int);

    return $user->getTable();
}));

assertType('Illuminate\Support\LazyCollection<int, User>', $collection->values());
assertType('Illuminate\Support\LazyCollection<int, string>', $collection::make(['string', 'string'])->values());
assertType('Illuminate\Support\LazyCollection<int, int|string>', $collection::make(['string', 1])->values());

assertType('Illuminate\Support\LazyCollection<int, int>', $collection::make([1])->pad(2, 0));
assertType('Illuminate\Support\LazyCollection<int, int|string>', $collection::make([1])->pad(2, 'string'));
assertType('Illuminate\Support\LazyCollection<int, int|User>', $collection->pad(2, 0));

assertType('Illuminate\Support\LazyCollection<(int|string), int>', $collection::make([1])->countBy());
assertType('Illuminate\Support\LazyCollection<(int|string), int>', $collection::make(['string' => 'string'])->countBy('string'));
assertType('Illuminate\Support\LazyCollection<(int|string), int>', $collection::make([new User])->countBy('email'));
assertType('Illuminate\Support\LazyCollection<(int|string), int>', $collection::make([new User])->countBy(static fn ($user): string => 'email'));
assertType('Illuminate\Support\LazyCollection<(int|string), int>', $collection::make([new User])->countBy(static fn ($user): int => 0));
assertType('Illuminate\Support\LazyCollection<(int|string), int>', $collection::make([new User])->countBy(static fn ($user) => Digit::One));
assertType('Illuminate\Support\LazyCollection<(int|string), int>', $collection::make([new User])->countBy(static fn ($user) => NamedDigit::One));
assertType('Illuminate\Support\LazyCollection<(int|string), int>', $collection::make(['string'])->countBy(function ($string, $int) {
    assertType('string', $string);
    assertType('int', $int);

    return $string;
}));

assertType('Illuminate\Support\LazyCollection<int, Illuminate\Support\LazyCollection<int, int|User>>', $collection->zip([1]));
assertType('Illuminate\Support\LazyCollection<int, Illuminate\Support\LazyCollection<int, string|User>>', $collection->zip(['string']));
assertType('Illuminate\Support\LazyCollection<int, Illuminate\Support\LazyCollection<int, string>>', $collection::make(['string' => 'string'])->zip(['string']));

assertType('Illuminate\Support\Collection<int, User>', $collection->collect());
assertType('Illuminate\Support\Collection<int, int>', $collection::make([1])->collect());

assertType('array<int, User>', $collection->all());

assertType('User|null', $collection->get(0));
assertType("'string'|User", $collection->get(0, 'string'));
assertType("'string'|User", $collection->get(0, function (): string {
    return 'string';
}));

/** @var int $integerKey */
$integerKey = 3;
$keyedByLength = $collection::make(['foo'])->keyBy(fn (string $value) => strlen($value));
assertType('Illuminate\Support\LazyCollection<int<0, max>, string>', $keyedByLength);
assertType('string|null', $keyedByLength->get($integerKey));
assertType('bool', $keyedByLength->has($integerKey));
assertType('bool', $keyedByLength->hasAny([$integerKey]));
assertType('Illuminate\Support\LazyCollection<int<0, max>, string>', $keyedByLength->only([$integerKey]));
assertType('Illuminate\Support\LazyCollection<int<0, max>, string>', $keyedByLength->except([$integerKey]));

/** @var string $stringKey */
$stringKey = 'odd';
/** @var LazyCollection<'even'|'odd', int> $keyedByParity */
$keyedByParity = $collection::make(['odd' => 1]);
assertType('int|null', $keyedByParity->get($stringKey));
assertType('bool', $keyedByParity->has([$stringKey]));

assertType(
    'Illuminate\Support\LazyCollection<int, Illuminate\Support\LazyCollection<int, User>>',
    $collection->sliding(2)
);

assertType(
    'Illuminate\Support\LazyCollection<int, Illuminate\Support\LazyCollection<string, string>>',
    $collection::make(['string' => 'string'])->sliding(2, 1)
);

assertType(
    'Illuminate\Support\LazyCollection<int, Illuminate\Support\LazyCollection<int, User>>',
    $collection->splitIn(2)
);

assertType(
    'Illuminate\Support\LazyCollection<int, Illuminate\Support\LazyCollection<string, string>>',
    $collection::make(['string' => 'string'])->splitIn(1)
);

/**
 * @template TKey of array-key
 * @template TValue
 *
 * @extends \Illuminate\Support\LazyCollection<TKey, TValue>
 */
class CustomLazyCollection extends LazyCollection
{
}

// assertType('CustomLazyCollection<int, User>', CustomLazyCollection::make([new User]));

assertType('array<int, mixed>', $collection->toArray());
assertType('array<string, mixed>', LazyCollection::make(['string' => 'string'])->toArray());
assertType('array<int, mixed>', LazyCollection::make([1, 2])->toArray());

assertType('Traversable<int, User>', $collection->getIterator());
foreach ($collection as $int => $user) {
    assertType('int', $int);
    assertType('User', $user);
}

class LazyAnimal
{
}
class LazyTiger extends LazyAnimal
{
}
class LazyLion extends LazyAnimal
{
}
class LazyZebra extends LazyAnimal
{
}

class LazyZoo
{
    /**
     * @var \Illuminate\Support\Collection<int, LazyAnimal>
     */
    private readonly Collection $animals;

    public function __construct()
    {
        $this->animals = collect([
            new LazyTiger,
            new LazyLion,
            new LazyZebra,
        ]);
    }

    /**
     * @return \Illuminate\Support\LazyCollection<int, LazyAnimal>
     */
    public function getWithoutZebras(): LazyCollection
    {
        return $this->animals->lazy()->filter(fn (LazyAnimal $animal): bool => ! $animal instanceof LazyZebra);
    }
}

$zoo = new LazyZoo();

$coll = $zoo->getWithoutZebras();

assertType('Illuminate\Support\LazyCollection<int, LazyAnimal>', $coll);
assertType("Illuminate\Support\HigherOrderCollectionProxy<'average', LazyAnimal, Illuminate\Support\LazyCollection<int, LazyAnimal>>", $coll->average);
assertType("Illuminate\Support\HigherOrderCollectionProxy<'avg', LazyAnimal, Illuminate\Support\LazyCollection<int, LazyAnimal>>", $coll->avg);
assertType("Illuminate\Support\HigherOrderCollectionProxy<'contains', LazyAnimal, Illuminate\Support\LazyCollection<int, LazyAnimal>>", $coll->contains);
assertType("Illuminate\Support\HigherOrderCollectionProxy<'doesntContain', LazyAnimal, Illuminate\Support\LazyCollection<int, LazyAnimal>>", $coll->doesntContain);
assertType("Illuminate\Support\HigherOrderCollectionProxy<'each', LazyAnimal, Illuminate\Support\LazyCollection<int, LazyAnimal>>", $coll->each);
assertType("Illuminate\Support\HigherOrderCollectionProxy<'every', LazyAnimal, Illuminate\Support\LazyCollection<int, LazyAnimal>>", $coll->every);
assertType("Illuminate\Support\HigherOrderCollectionProxy<'filter', LazyAnimal, Illuminate\Support\LazyCollection<int, LazyAnimal>>", $coll->filter);
assertType("Illuminate\Support\HigherOrderCollectionProxy<'first', LazyAnimal, Illuminate\Support\LazyCollection<int, LazyAnimal>>", $coll->first);
assertType("Illuminate\Support\HigherOrderCollectionProxy<'flatMap', LazyAnimal, Illuminate\Support\LazyCollection<int, LazyAnimal>>", $coll->flatMap);
assertType("Illuminate\Support\HigherOrderCollectionProxy<'groupBy', LazyAnimal, Illuminate\Support\LazyCollection<int, LazyAnimal>>", $coll->groupBy);
assertType("Illuminate\Support\HigherOrderCollectionProxy<'keyBy', LazyAnimal, Illuminate\Support\LazyCollection<int, LazyAnimal>>", $coll->keyBy);
assertType("Illuminate\Support\HigherOrderCollectionProxy<'last', LazyAnimal, Illuminate\Support\LazyCollection<int, LazyAnimal>>", $coll->last);
assertType("Illuminate\Support\HigherOrderCollectionProxy<'map', LazyAnimal, Illuminate\Support\LazyCollection<int, LazyAnimal>>", $coll->map);
assertType("Illuminate\Support\HigherOrderCollectionProxy<'max', LazyAnimal, Illuminate\Support\LazyCollection<int, LazyAnimal>>", $coll->max);
assertType("Illuminate\Support\HigherOrderCollectionProxy<'min', LazyAnimal, Illuminate\Support\LazyCollection<int, LazyAnimal>>", $coll->min);
assertType("Illuminate\Support\HigherOrderCollectionProxy<'partition', LazyAnimal, Illuminate\Support\LazyCollection<int, LazyAnimal>>", $coll->partition);
assertType("Illuminate\Support\HigherOrderCollectionProxy<'percentage', LazyAnimal, Illuminate\Support\LazyCollection<int, LazyAnimal>>", $coll->percentage);
assertType("Illuminate\Support\HigherOrderCollectionProxy<'reject', LazyAnimal, Illuminate\Support\LazyCollection<int, LazyAnimal>>", $coll->reject);
assertType("Illuminate\Support\HigherOrderCollectionProxy<'skipUntil', LazyAnimal, Illuminate\Support\LazyCollection<int, LazyAnimal>>", $coll->skipUntil);
assertType("Illuminate\Support\HigherOrderCollectionProxy<'skipWhile', LazyAnimal, Illuminate\Support\LazyCollection<int, LazyAnimal>>", $coll->skipWhile);
assertType("Illuminate\Support\HigherOrderCollectionProxy<'some', LazyAnimal, Illuminate\Support\LazyCollection<int, LazyAnimal>>", $coll->some);
assertType("Illuminate\Support\HigherOrderCollectionProxy<'sortBy', LazyAnimal, Illuminate\Support\LazyCollection<int, LazyAnimal>>", $coll->sortBy);
assertType("Illuminate\Support\HigherOrderCollectionProxy<'sortByDesc', LazyAnimal, Illuminate\Support\LazyCollection<int, LazyAnimal>>", $coll->sortByDesc);
assertType("Illuminate\Support\HigherOrderCollectionProxy<'sum', LazyAnimal, Illuminate\Support\LazyCollection<int, LazyAnimal>>", $coll->sum);
assertType("Illuminate\Support\HigherOrderCollectionProxy<'takeUntil', LazyAnimal, Illuminate\Support\LazyCollection<int, LazyAnimal>>", $coll->takeUntil);
assertType("Illuminate\Support\HigherOrderCollectionProxy<'takeWhile', LazyAnimal, Illuminate\Support\LazyCollection<int, LazyAnimal>>", $coll->takeWhile);
assertType("Illuminate\Support\HigherOrderCollectionProxy<'unique', LazyAnimal, Illuminate\Support\LazyCollection<int, LazyAnimal>>", $coll->unique);
assertType("Illuminate\Support\HigherOrderCollectionProxy<'unless', LazyAnimal, Illuminate\Support\LazyCollection<int, LazyAnimal>>", $coll->unless);
assertType("Illuminate\Support\HigherOrderCollectionProxy<'when', LazyAnimal, Illuminate\Support\LazyCollection<int, LazyAnimal>>", $coll->when);

enum Digit
{
    case One;
    case Two;
    case Three;
}

enum NamedDigit: string
{
    case One = 'one';
    case Two = 'two';
    case Three = 'three';
}

enum NumberedDigit: int
{
    case One = 1;
    case Two = 2;
    case Three = 3;
}
