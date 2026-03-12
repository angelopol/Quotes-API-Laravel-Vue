<?php

use angelopol\quotes\Contracts\providesquotesbridge;

function get_srv()
{
    return app(providesquotesbridge::class);
}

function makeq(array $ids)
{
    return array_map(function (int $id) {
        return [
            'id' => $id, 'quote' => "Test quote #{$id}", 'author' => "Author #{$id}",
        ];
    }, $ids);
}

test('binary search finds an element in the middle of the array', function () {
    $srv = get_srv(); $q = makeq([1, 5, 10, 15, 20, 25, 30]);
    $res = $srv->search($q, 15);

    expect($res)->toBe(3);
});

test('binary search finds the first element', function () {
    $srv = get_srv(); $q = makeq([1, 5, 10, 15, 20]);

    $res = $srv->search($q, 1);
    expect($res)->toBe(0);
});

test('binary search finds the last element', function () {
    $srv = get_srv(); $q = makeq([1, 5, 10, 15, 20]);

    $res = $srv->search($q, 20);
    expect($res)->toBe(4);
});

test('binary search returns false for a missing element', function () {
    $srv = get_srv(); $q = makeq([1, 5, 10, 15, 20]);

    $res = $srv->search($q, 12);
    expect($res)->toBeFalse();
});

test('binary search returns false for an empty array', function () {
    $srv = get_srv(); $res = $srv->search([], 5);

    expect($res)->toBeFalse();
});

test('binary search works with a single element (found)', function () {
    $srv = get_srv(); $q = makeq([42]);

    $res = $srv->search($q, 42);
    expect($res)->toBe(0);
});

test('binary search works with a single element (not found)', function () {
    $srv = get_srv(); $q = makeq([42]);

    $res = $srv->search($q, 99);
    expect($res)->toBeFalse();
});

test('binary search works with a large sorted array', function () {
    $srv = get_srv();

    $ids = range(1, 1000);
    $q = makeq($ids);

    $res = $srv->search($q, 500);
    expect($res)->toBe(499);

    $res = $srv->search($q, 1000);
    expect($res)->toBe(999);

    $res = $srv->search($q, 1001);
    expect($res)->toBeFalse();
});

test('find insertion point returns correct position for sorted insertion', function () {
    $srv = get_srv();
    $q = makeq([1, 5, 10, 20, 30]);

    $pos = $srv->getpos($q, 15);
    expect($pos)->toBe(3);

    $pos = $srv->getpos($q, 0);
    expect($pos)->toBe(0);

    $pos = $srv->getpos($q, 35);
    expect($pos)->toBe(5);
});

test('find insertion point works with an empty array', function () {
    $srv = get_srv();

    $pos = $srv->getpos([], 10);
    expect($pos)->toBe(0);
});