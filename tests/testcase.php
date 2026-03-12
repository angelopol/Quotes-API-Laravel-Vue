<?php

namespace angelopol\quotes\tests;

use angelopol\quotes\quotesserviceprovider;
use Orchestra\Testbench\TestCase as BaseTestCase;

class testcase extends BaseTestCase
{
    protected function getPackageProviders($app)
    {
        return [
            quotesserviceprovider::class,
        ];
    }

    protected function getPackageAliases($app)
    {
        return [
            'quotes' => \angelopol\quotes\facades\quotes::class,
        ];
    }

    protected function defineEnvironment($app)
    {
        $app['config']->set('cache.default', 'array');
        $app['config']->set('quotes.api_base_url', 'https://dummyjson.com');
    }
}