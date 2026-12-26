<?php

use Illuminate\Pagination\CursorPaginator;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;

use function PHPStan\Testing\assertType;

$items = [new Post(), new Post(), new Post()];

/** @var Paginator<int, Post> $paginator */
$paginator = new Paginator($items, 1, 1);

assertType('array<int, Post>', $paginator->items());
assertType('ArrayIterator<int, Post>', $paginator->getIterator());

assertType('string|null', $paginator->fragment());
assertType('Illuminate\Pagination\Paginator<int, Post>', $paginator->fragment('foo'));
assertType('Illuminate\Contracts\Support\Htmlable', $paginator->links());

$paginator->each(function ($post) {
    assertType('Post', $post);
});

foreach ($paginator as $post) {
    assertType('Post', $post);
}

/** @var LengthAwarePaginator<int, Post> $lengthAwarePaginator */
$lengthAwarePaginator = new LengthAwarePaginator($items, 1, 1);

assertType('array<int, Post>', $lengthAwarePaginator->items());
assertType('ArrayIterator<int, Post>', $lengthAwarePaginator->getIterator());

$lengthAwarePaginator->each(function ($post) {
    assertType('Post', $post);
});

foreach ($lengthAwarePaginator as $post) {
    assertType('Post', $post);
}

/** @var CursorPaginator<int, Post> $cursorPaginator */
$cursorPaginator = new CursorPaginator($items, 1);

assertType('array<int, Post>', $cursorPaginator->items());
assertType('ArrayIterator<int, Post>', $cursorPaginator->getIterator());

assertType('string|null', $cursorPaginator->fragment());
assertType('Illuminate\Pagination\CursorPaginator<int, Post>', $cursorPaginator->fragment('foo'));

$cursorPaginator->each(function ($post) {
    assertType('Post', $post);
});

foreach ($cursorPaginator as $post) {
    assertType('Post', $post);
}

$throughPaginator = clone $cursorPaginator;
$throughPaginator->through(function ($post, $key): array {
    assertType('int', $key);
    assertType('Post', $post);

    return [
        'id' => $key,
        'post' => $post,
    ];
});

assertType('Illuminate\Pagination\CursorPaginator<int, array{id: int, post: Post}>', $throughPaginator);

/** @var \Illuminate\Contracts\Pagination\Paginator<int, Post> $paginatorContract */
assertType('Illuminate\Contracts\Support\Htmlable', $paginatorContract->render());

/** @var \Illuminate\Contracts\Pagination\CursorPaginator<int, Post> $cursorPaginatorContract */
assertType('Illuminate\Contracts\Support\Htmlable', $cursorPaginatorContract->render());

assertType('Illuminate\Support\Collection<string, mixed>', collect($paginator));
assertType('Illuminate\Support\Collection<string, mixed>', collect($lengthAwarePaginator));
assertType('Illuminate\Support\Collection<string, mixed>', collect($cursorPaginator));
