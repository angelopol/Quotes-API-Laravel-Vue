<?php

namespace angelopol\quotes\Services;

use angelopol\quotes\Exceptions\ratelimitexceededexception;
use Illuminate\Support\Facades\Cache;

class ratelimiterservice
{
    private int $max;
    private int $decay;

    public function __construct(?int $m = null, ?int $d = null)
    {
        $this->max = $m ?? config('quotes.rate_limit.max_attempts', 30);
        $this->decay = $d ?? config('quotes.rate_limit.decay_seconds', 60);
    }

    public function hit()
    {
        $key = 'quotes_limit'; $wk = $key . ':start';

        $start = Cache::get($wk);
        if ($start === null || (time() - $start) >= $this->decay) {
            Cache::put($wk, time(), $this->decay);
            Cache::put($key, 0, $this->decay);
            $start = time();
        }

        $hits = Cache::get($key, 0);
        if ($hits >= $this->max) {
            $e = time() - $start;
            $wait = max(1, $this->decay - $e);

            throw new ratelimitexceededexception($wait);
        }

        Cache::put($key, $hits + 1, $this->decay);
    }

    public function wait()
    {
        $start = Cache::get('quotes_limit:start');
        if ($start === null) {
            return 0;
        }
        $e = time() - $start;

        return max(0, $this->decay - $e);
    }

    public function left()
    {
        $hits = Cache::get('quotes_limit', 0);
        return max(0, $this->max - $hits);
    }
}


