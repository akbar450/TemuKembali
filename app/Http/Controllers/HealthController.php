<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $start = microtime(true);

        try {
            DB::select('SELECT 1');
            $latencyMs = round((microtime(true) - $start) * 1000, 2);

            return response()->json([
                'status' => 'ok',
                'service' => config('app.name'),
                'database' => 'connected',
                'db_latency_ms' => $latencyMs,
                'timestamp' => now()->toIso8601String(),
            ], 200);
        } catch (Throwable) {
            return response()->json([
                'status' => 'degraded',
                'service' => config('app.name'),
                'database' => 'disconnected',
                'timestamp' => now()->toIso8601String(),
            ], 503);
        }
    }
}
