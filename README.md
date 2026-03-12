# Quotes-API-Laravel-Vue

Simple test project to read and import quotes using Laravel and DummyJSON.

## 1. Installation instructions

### Using composer.

```bash
composer require angelopol/quotes-api-laravel-vue
```
And with this is fine, but you can publish the configs and assets using the habitual commands.

### Using docker

```bash
docker-compose up --build
```
You can read the file into `./docker/entrypoint.sh` to view what is the routine.

Before install the project using docker or composer you can visit `http://localhost:8080/quotes-api` too see the ui with Vue. (If you need to start the server after using the composer command you will need to run `php artisan serve`, ensure the port of the server in the command line).

### Configuration

For configuration you need to publish the config first:
```bash
php artisan vendor:publish --tag=quotes-config
```
After publishing you can edit `config/quotes.php`

## 2. Docker Instructions

If you need **import some quotes** run:
```bash
docker-compose exec app php /var/www/html/artisan quotes:batch-import 50
```
To run this command without docker use:
```bash
php artisan quotes:batch-import 50
```

## 3. Rate-limiting strategy

Here we use the Laravels cache to track api call counts.

- When the limit is exceeded the service immediately throws a `ratelimitexceededexception`.
- The exception carries a `retryafter`, which is returned as part of 429 API responses.
- The `quotes:batch-import` command catches rate-limit exceptions, waits for the window to reset, and then resumes.
- State is stored in Laravel Cache, so it persists across HTTP requests.

## 4. Complexity analysis of your retrieval logic.

Cuotes are stored in cache as a flat array sorted by id, with sequential integer indexes (0, 1, 2...). When looking up a quote by id we use a manual binary search with time complexity of O(log n) and a space complexity of O(1) (in place search). How it works this system:

1. Set low = 0, high = count - 1
2. Calculate mid = floor((low + high) / 2)
3. If quotes[mid].id == target -> found
4. If quotes[mid].id < target -> search right half (low = mid + 1)
5. If quotes[mid].id > targe -> search left half (high = mid - 1)
6. Repeat until found or low > high

## 5. technical approach explanation.

The package architecture is very simple, is like the other packages of Laravel, with a main folder like `./src` other folder to the frontend like `./resources` following the Laravel strcuture, and a folder to `./tests`.

I decide not mix the `ratelimiterservice` with the `quoteservice` this is more clean.

The api endpoints of the project are:

- `/api/quotes` paginated quote list.
- `/api/quotes/{id}` find a quote by id with binary search.
- `/api/quotes/import` import quotes from DymmJson.
- `/quotes` frontend with vue js (browser).

I use two types of tests, unit test to the binary search, and feature tests to test the cache, the rate limiting, the endpoints and the cli command.

# Thanks for read.