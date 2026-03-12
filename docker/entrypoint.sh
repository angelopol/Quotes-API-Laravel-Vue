#!/bin/bash
set -e
composer create-project laravel/laravel /var/www/html --prefer-dist --no-interaction
cd /var/www/html
composer config repositories.quotes path /var/www/package
mkdir -p public/vendor/quotes
ln -s /var/www/package/public/build public/vendor/quotes/build

echo "<?php
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/quotes');
});" > routes/web.php

composer require angelopol/quotes-api-laravel-vue:@dev --no-interaction
sed -i 's/CACHE_STORE=.*/CACHE_STORE=file/' .env 2>/dev/null || true
echo "CACHE_DRIVER=file" >> .env
php artisan vendor:publish --tag=quotes-config --force
php artisan vendor:publish --tag=quotes-assets --force
cd /var/www/package
npm install
npm run build
cd /var/www/html
php artisan vendor:publish --tag=quotes-assets --force

php artisan serve --host=0.0.0.0 --port=8000