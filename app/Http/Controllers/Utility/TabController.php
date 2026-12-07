<?php

namespace App\Http\Controllers\Utility;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class TabController extends Controller
{
    public function close(Request $request, string $key)
    {
        $tabs = collect(session('zad_tabs', []))->except($key)->all();

        session(['zad_tabs' => $tabs]);

        return response()->json(['ok' => true]);
    }
}
