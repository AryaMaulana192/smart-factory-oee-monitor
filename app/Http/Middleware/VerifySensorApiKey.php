<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifySensorApiKey
{
    /**
     * Endpoint sensor cuma boleh diakses kalau header X-API-Key
     * sama dengan SENSOR_API_KEY yang ada di file .env.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $apiKey = config('services.sensor.api_key');
        $dariHeader = $request->header('X-API-Key', '');

        if (! $apiKey || ! hash_equals($apiKey, $dariHeader)) {
            return response()->json([
                'message' => 'API key salah, data sensor ditolak.',
            ], 401);
        }

        return $next($request);
    }
}
