<?php

namespace App\Http\Controllers;

use App\Models\Plan;

class HomeController extends Controller
{
    public function __invoke()
    {
        return view('welcome', [
            'vps' => Plan::active()->where('type', 'vps')->get(),
            'shared' => Plan::active()->where('type', 'shared')->get(),
        ]);
    }
}
