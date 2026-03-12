<?php

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

test('batch import command imports the requested number of quotes', function () {
    Http::fake([
        'dummyjson.com/quotes*' => Http::response([
            'quotes' => [
                ['id' => 1, 'quote' => 'Quote 1', 'author' => 'Author 1'],
                ['id' => 2, 'quote' => 'Quote 2', 'author' => 'Author 2'],
                ['id' => 3, 'quote' => 'Quote 3', 'author' => 'Author 3'],
            ],
            'total' => 3,
            'skip' => 0,
            'limit' => 30,
        ], 200),
    ]);

    $this->artisan('quotes:batch-import', ['count' => 3])
        ->expectsOutputToContain('3/3')
        ->expectsOutputToContain('imported 3 quotes')
        ->assertSuccessful();

    $c = Cache::get(config('quotes.cache.key'));
    expect($c['quotes'])->toHaveCount(3)
        ->and($c['is_hydrated'])->toBeTrue();
});

test('batch import command handles empty API response gracefully', function () {
    Http::fake([
        'dummyjson.com/quotes*' => Http::response([
            'quotes' => [],
            'total' => 0,
            'skip' => 0,
            'limit' => 30,
        ], 200),
    ]);

    $this->artisan('quotes:batch-import', ['count' => 5])
        ->expectsOutputToContain('no more quotes available')
        ->assertSuccessful();
});


