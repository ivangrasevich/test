<?php
declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckGateAccessKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $providedKey = $request->header('Access-Token');

        if (empty($providedKey)) {
            return response()->json([
                'message' => 'Forbidden: access token is missing',
            ], 403);
        }

        $validKey = config('services.gate.access_key');

        if (!hash_equals($validKey, $providedKey)) {
            return response()->json([
                'message' => 'Forbidden: invalid access key',
            ], 403);
        }

        return $next($request);
    }
}
