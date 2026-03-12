<?php

namespace angelopol\quotes\Contracts;

interface providesquotesbridge
{
    public function getall(int $p = 1, int $per = 15);
    public function find(int $id);
    public function import(int $c);
    public function search(array $arr, int $id);
    public function getpos(array $arr, int $id);
}