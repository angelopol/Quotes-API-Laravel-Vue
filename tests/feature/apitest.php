<?php

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use angelopol\quotes\Services\ratelimiterservice;

test('GET /api/quotes returns paginated JSON', function () {
    $q = [
        ['id' => 1, 'quote' => 'Quote 1', 'author' => 'Author 1'],
        ['id' => 2, 'quote' => 'Quote 2', 'author' => 'Author 2'],
        ['id' => 3, 'quote' => 'Quote 3', 'author' => 'Author 3'],
    ];
    Cache::put(config('quotes.cache.key'), [
        'is_hydrated' => true,
        'quotes' => $q,
    ], 3600);
    $res = $this->getJson('/api/quotes?page=1&per_page=2');

    $res->assertStatus(200)
        ->assertJsonStructure([
            'data',
            'current_page',
            'per_page',
            'total',
            'total_pages',
        ])
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('total', 3)
        ->assertJsonPath('total_pages', 2);
});

test('GET /api/quotes/{id} returns a single quote', function () {
    Http::fake([
        'dummyjson.com/quotes/42' => Http::response([
            'id' => 42,
            'quote' => 'The answer to everything',
            'author' => 'Deep Thought',
        ], 200),
    ]);
    $res = $this->getJson('/api/quotes/42');

    $res->assertStatus(200)
        ->assertJsonPath('data.id', 42)
        ->assertJsonPath('data.quote', 'The answer to everything');
});

test('GET /api/quotes/{id} returns 404 for nonexistent quote', function () {
    Http::fake([
        'dummyjson.com/quotes/99999' => Http::response(['message' => 'Not found'], 404),
    ]);
    $res = $this->getJson('/api/quotes/99999');

    $res->assertStatus(404)
        ->assertJsonPath('error', 'quote not found');
});

test('API returns 429 when rate limit is exceeded', function () {
    $limiter = app(ratelimiterservice::class);
    $max = config('quotes.rate_limit.max_attempts');

    for ($i = 0; $i < $max; $i++) {
        $limiter->hit();
    }
    Http::fake([
        'dummyjson.com/quotes/1' => Http::response([
            'id' => 1,
            'quote' => 'Test',
            'author' => 'Test',
        ], 200),
    ]);
    $res = $this->getJson('/api/quotes/1');

    $res->assertStatus(429)
        ->assertJsonStructure(['error', 'retry_after']);
});