<?php

namespace App\Http\Controllers;

use App\Services\PusherBeams;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PusherBeamsAuthController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request, PusherBeams $pusherBeams): JsonResponse
    {
        abort_unless($pusherBeams->configured(), 503, 'Notifikasi belum dikonfigurasi.');

        $userId = (string) $request->user()->getAuthIdentifier();
        abort_unless($request->string('user_id')->toString() === $userId, 403);

        return response()->json($pusherBeams->tokenFor($userId));
    }
}
