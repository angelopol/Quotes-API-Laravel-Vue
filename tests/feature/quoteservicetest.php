<?php

use angelopol\quotes\Contracts\providesquotesbridge;
use angelopol\quotes\Services\ratelimiterservice;
use angelopol\quotes\Exceptions\ratelimitexceededexception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

test('find fetches from API and caches when not in cache', function () {
    Http::fake([
        'dummyjson.com/quotes/1' => Http::response([
            'id' => 1,
            'quote' => 'Test quote',
            'author' => 'Test Author',
        ], 200),
    ]);

    $srv = app(providesquotesbridge::class); $q = $srv->find(1);

    expect($q)->not->toBeNull()
        ->and($q['id'])->toBe(1)
        ->and($q['quote'])->toBe('Test quote')
        ->and($q['author'])->toBe('Test Author');

    $c = Cache::get(config('quotes.cache.key'));
    expect($c)->not->toBeNull()
        ->and($c['is_hydrated'])->toBeTrue()
        ->and($c['quotes'])->toHaveCount(1);
});

test('find uses cache on second call (no extra API hit)', function () {
    Http::fake([
        'dummyjson.com/quotes/5' => Http::response([
            'id' => 5,
            'quote' => 'Cached quote',
            'author' => 'Cache Author',
        ], 200),
    ]);

    $srv = app(providesquotesbridge::class); $srv->find(5); $q = $srv->find(5);

    expect($q['id'])->toBe(5);
    Http::assertSentCount(1);
});

test('cache structure uses sorted sequential array with is_hydrated flag', function () {
    Http::fake([
        'dummyjson.com/quotes/10' => Http::response([
            'id' => 10, 'quote' => 'Quote 10', 'author' => 'Author 10',
        ], 200),
        'dummyjson.com/quotes/3' => Http::response([
            'id' => 3, 'quote' => 'Quote 3', 'author' => 'Author 3',
        ], 200),
        'dummyjson.com/quotes/7' => Http::response([
            'id' => 7, 'quote' => 'Quote 7', 'author' => 'Author 7',
        ], 200),
    ]);

    $srv = app(providesquotesbridge::class);
    $srv->find(10); $srv->find(3); $srv->find(7);
    $c = Cache::get(config('quotes.cache.key'));

    expect($c['is_hydrated'])->toBeTrue();

    $q = $c['quotes'];
    expect($q)->toHaveCount(3);
    expect($q[0]['id'])->toBe(3);
    expect($q[1]['id'])->toBe(7);
    expect($q[2]['id'])->toBe(10);

    expect(array_keys($q))->toBe([0, 1, 2]);
});

test('rate limiter throws exception when limit is exceeded', function () {
    $limiter = app(ratelimiterservice::class);

    $max = config('quotes.rate_limit.max_attempts');
    for ($i = 0; $i < $max; $i++) {
        $limiter->hit();
    }

    expect(fn () => $limiter->hit())
        ->toThrow(ratelimitexceededexception::class);
});

test('rate limit exception includes wait value', function () {
    $limiter = app(ratelimiterservice::class);

    $max = config('quotes.rate_limit.max_attempts');
    for ($i = 0; $i < $max; $i++) {
        $limiter->hit();
    }

    try {
        $limiter->hit();
        $this->fail('Expected ratelimitexceededexception was not thrown');
    } catch (ratelimitexceededexception $e) {
        expect($e->wait())->toBeGreaterThan(0);
        expect($e->getCode())->toBe(429);
    }
});

test('getall returns paginated data', function () {
    Http::fake([
        'dummyjson.com/quotes*' => Http::response([
            'quotes' => [
                ['id' => 1, 'quote' => 'Q1', 'author' => 'A1'],
                ['id' => 2, 'quote' => 'Q2', 'author' => 'A2'],
                ['id' => 3, 'quote' => 'Q3', 'author' => 'A3'],
            ],
            'total' => 3,
            'skip' => 0,
            'limit' => 30,
        ], 200),
    ]);

    $srv = app(providesquotesbridge::class); $srv->import(3);
    $res = $srv->getall(1, 2);

    expect($res['current_page'])->toBe(1)
        ->and($res['per_page'])->toBe(2)
        ->and($res['total'])->toBe(3)
        ->and($res['total_pages'])->toBe(2)
        ->and($res['data'])->toHaveCount(2);
});

test('find returns null for invalid API response', function () {
    Http::fake([
        'dummyjson.com/quotes/9999' => Http::response(['message' => 'Not found'], 404),
    ]);

    $srv = app(providesquotesbridge::class);
    $q = $srv->find(9999);

    expect($q)->toBeNull();
});


