<?php

use Illuminate\Support\Facades\Route;
use angelopol\quotes\Http\Controllers\quotecontroller;

Route::prefix('api/quotes')->group(function () {
    Route::get('/', [quotecontroller::class, 'index']);
    Route::post('/import', [quotecontroller::class, 'import']);
    Route::get('/{id}', [quotecontroller::class, 'show'])->where('id', '[0-9]+');
});
Route::get('quotes', function () {
    return view('quotes::quotes');
});