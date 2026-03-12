<?php

namespace angelopol\quotes\Facades;

use Illuminate\Support\Facades\Facade;
use angelopol\quotes\Contracts\providesquotesbridge;

class quotes extends Facade
{
    protected static function getfacadeaccessor()
    {
        return providesquotesbridge::class;
    }
}