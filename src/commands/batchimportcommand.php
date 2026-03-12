<?php

namespace angelopol\quotes\Commands;

use angelopol\quotes\Contracts\providesquotesbridge;
use angelopol\quotes\Exceptions\ratelimitexceededexception;
use Illuminate\Console\Command;

class batchimportcommand extends Command
{
    protected $signature = 'quotes:batch-import {count : Number of quotes}';

    public function handle(providesquotesbridge $srv)
    {
        $total = (int) $this->argument('count'); $done = 0;
        $this->info("starting import"); $this->newLine();

        while ($done < $total) {
            try {
                $left = $total - $done;
                $got = $srv->import($left);
                $done += count($got);

                if (empty($got)) {
                    $this->warn('no more quotes available');
                    break;
                }

                $this->info("progress {$done}/{$total}");

            } catch (ratelimitexceededexception $e) {
                $w = $e->wait();
                $this->warn("Rate limit hit wait{$w} seconds");
                sleep($w);
            }
        }
        $this->newLine(); $this->info("imported {$done} quotes");
        return self::SUCCESS;
    }
}