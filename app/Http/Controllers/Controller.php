<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * Client-chosen page size, clamped so nobody can ask for the whole table.
     */
    protected function perPage(Request $request, int $default = 15): int
    {
        return max(1, min($request->integer('per_page', $default), 100));
    }
}
