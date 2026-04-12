<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use App\Models\Client;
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

        $client = Client::findByRawKey($providedKey);

        if ($client === null) {
            return response()->json([
                'message' => 'Forbidden: invalid access key',
            ], 403);
        }

        // Пробрасываем клиента в request для контроллера и UseCase
        $request->attributes->set('client', $client);

        return $next($request);
    }
}
