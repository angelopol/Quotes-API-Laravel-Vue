<?php

namespace angelopol\quotes\Services;

use angelopol\quotes\Contracts\providesquotesbridge;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class quoteservice implements providesquotesbridge
{
    protected ratelimiterservice $orchestrator;
    private string $api;
    private string $key;
    private int $ttl;

    public function __construct(ratelimiterservice $l)
    {
        $this->orchestrator = $l;
        $this->api = config('quotes.api_base_url', 'https://dummyjson.com');
        $this->key = config('quotes.cache.key', 'quotes_sorted_store');
        $this->ttl = config('quotes.cache.ttl', 3600);
    }

    public function getall(int $p = 1, int $per = 15)
    {
        $q = $this->load(); $t = count($q);
        $pages = (int) ceil($t / $per);
        $off = ($p - 1) * $per;
        $page = array_slice($q, $off, $per);

        return [
            'data' => array_values($page), 'current_page' => $p,
            'per_page' => $per, 'total' => $t, 'total_pages' => $pages,
        ];
    }

    public function find(int $id)
    {
        $q = $this->load(); $i = $this->search($q, $id);
        if ($i !== false) {
            return $q[$i];
        }

        $this->orchestrator->hit();

        $res = Http::get("{$this->api}/quotes/{$id}");
        if ($res->failed()) {
            return null;
        }

        $quote = $res->json();
        if (!isset($quote['id'])) {
            return null;
        }

        $q = $this->merge($q, $quote);
        $this->save($q);

        return $quote;
    }

    public function import(int $c)
    {
        $done = []; $skip = 0; $batch = 30;

        $q = $this->load();

        while (count($done) < $c) {
            $this->orchestrator->hit();

            $left = $c - count($done);
            $l = min($batch, $left);

            $res = Http::get("{$this->api}/quotes", [
                'limit' => $l,
                'skip' => $skip,
            ]);

            if ($res->failed()) {
                break;
            }

            $d = $res->json();
            $items = $d['quotes'] ?? [];

            if (empty($items)) {
                break;
            }

            foreach ($items as $item) {
                $i = $this->search($q, $item['id']);
                if ($i === false) {
                    $q = $this->merge($q, $item);
                    $done[] = $item;
                }

                if (count($done) >= $c) {
                    break;
                }
            }

            $skip += $batch;
        }

        $this->save($q);
        return $done;
    }

    public function search(array $arr, int $id)
    {
        $l = 0; $h = count($arr) - 1;

        while ($l <= $h) {
            $mlh_fulcrum = intdiv($l + $h, 2);
            $cur = $arr[$mlh_fulcrum]['id'];

            if ($cur === $id) {
                return $mlh_fulcrum;
            } elseif ($cur < $id) {
                $l = $mlh_fulcrum + 1;
            } else {
                $h = $mlh_fulcrum - 1;
            }
        }

        return false;
    }

    public function getpos(array $arr, int $id)
    {
        $l = 0; $h = count($arr) - 1;

        while ($l <= $h) {
            $mlh_fulcrum = intdiv($l + $h, 2);
            $cur = $arr[$mlh_fulcrum]['id'];

            if ($cur < $id) {
                $l = $mlh_fulcrum + 1;
            } else {
                $h = $mlh_fulcrum - 1;
            }
        }

        return $l;
    }

    private function merge(array $arr, array $item)
    {
        $pos = $this->getpos($arr, $item['id']);

        array_splice($arr, $pos, 0, [$item]);
        return $arr;
    }

    private function load()
    {
        $c = Cache::get($this->key);

        if ($c === null) {
            return [];
        }
        return $c['quotes'] ?? [];
    }

    private function save(array $arr)
    {
        $d = [
            'is_hydrated' => true,
            'quotes' => $arr,
        ];
        Cache::put($this->key, $d, $this->ttl);
    }
}


