<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function __invoke(Request $request)
    {
        $type = in_array($request->query('type'), ['vps', 'shared']) ? $request->query('type') : null;

        $plans = Plan::active()
            ->when($type, fn ($q) => $q->where('type', $type))
            ->get();

        return view('catalog', [
            'type' => $type,
            'vps' => $plans->where('type', 'vps'),
            'shared' => $plans->where('type', 'shared'),
            'user' => $request->user(),
        ]);
    }
}
