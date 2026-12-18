<?php

namespace App\Http\Controllers;

use App\Services\MidtransSnapService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MidtransNotificationController extends Controller
{
    public function __invoke(Request $request, MidtransSnapService $midtrans): JsonResponse
    {
        $midtrans->handleNotification($request->all());

        return response()->json(['message' => 'Notification processed']);
    }
}
