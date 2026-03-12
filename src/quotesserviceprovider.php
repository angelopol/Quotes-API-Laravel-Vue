<?php

namespace angelopol\quotes;

use angelopol\quotes\Commands\batchimportcommand;
use angelopol\quotes\Contracts\providesquotesbridge;
use angelopol\quotes\Services\quoteservice;
use angelopol\quotes\Services\ratelimiterservice;
use Illuminate\Support\ServiceProvider;

class quotesserviceprovider extends ServiceProvider
{
    public function register()
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/quotes.php', 'quotes');
        $this->app->singleton(ratelimiterservice::class, function () {
            return new ratelimiterservice();
        });
        $this->app->singleton(providesquotesbridge::class, function ($app) {
            return new quoteservice($app->make(ratelimiterservice::class));
        });
    }

    public function boot()
    {
        $this->loadRoutesFrom(__DIR__ . '/Http/routes.php');
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'quotes');

        if ($this->app->runningInConsole()) {
            $this->commands([
                batchimportcommand::class,
            ]);
            $this->publishes([
                __DIR__ . '/../config/quotes.php' => config_path('quotes.php'),
            ], 'quotes-config');
            $this->publishes([
                __DIR__ . '/../public' => public_path('vendor/quotes'),
            ], 'quotes-assets');
        }
    }
}