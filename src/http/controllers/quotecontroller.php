<?php

namespace angelopol\quotes\Http\Controllers;

use angelopol\quotes\Contracts\providesquotesbridge;
use angelopol\quotes\Exceptions\ratelimitexceededexception;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class quotecontroller extends Controller
{
    private providesquotesbridge $srv;

    public function __construct(providesquotesbridge $s)
    {
        $this->srv = $s;
    }

    public function index(Request $r)
    {
        try {
            $p = (int) $r->get('page', 1); $per = (int) $r->get('per_page', 15);
            $res = $this->srv->getall($p, $per);

            return response()->json($res);
        } catch (ratelimitexceededexception $e) {
            return response()->json([
                'error' => 'rate limit exceeded', 'retry_after' => $e->wait(),
            ], 429);
        }
    }

    public function show(int $id)
    {
        try {
            $q = $this->srv->find($id);
            if ($q === null) {
                return response()->json([
                    'error' => 'quote not found',
                ], 404);
            }
            return response()->json(['data' => $q]);
        } catch (ratelimitexceededexception $e) {
            return response()->json([
                'error' => 'rate limit exceeded', 'retry_after' => $e->wait(),
            ], 429);
        }
    }

    public function import(Request $r)
    {
        try {
            $c = (int) $r->get('count', 10); $done = $this->srv->import($c);
            return response()->json([
                'message' => 'imported ' . count($done) . ' quotes', 'data' => $done,
            ]);
        } catch (ratelimitexceededexception $e) {
            return response()->json([
                'error' => 'rate limit exceeded', 'retry_after' => $e->wait(),
            ], 429);
        }
    }
}