<?php
declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class IncomingHttpApiLogger
{
    // Максимальная длина body в символах
    private int $maxBodyLength = 1000;

    public function handle(Request $request, Closure $next): Response
    {
        $start = microtime(true);

        $response = $next($request);

        $durationMs = round((microtime(true) - $start) * 1000);

        $level = $response->getStatusCode() >= 400 ? 'error' : 'info';

        Log::channel('api-http')->$level('API HTTP', [
            'timestamp' => now()->toIso8601String(),

            'request' => [
                'method' => $request->method(),
                'url' => $request->fullUrl(),
                'ip' => $request->ip(),
                'headers' => $this->filterHeaders($request->headers->all()),
                'body' => $this->truncate($this->sanitizeRequestBody($request->all())),
            ],

            'response' => [
                'status' => $response->getStatusCode(),
                'headers' => $this->filterHeaders($response->headers->all()),
                'body' => $this->truncate($this->getResponseBody($response)),
            ],

            'duration_ms' => $durationMs,
        ]);

        return $response;
    }

    private function getResponseBody(Response $response): mixed
    {
        $content = (string) $response->getContent(); // приведение к string

        $decoded = json_decode($content, true);

        if (json_last_error() === JSON_ERROR_NONE) {
            if ($response->getStatusCode() < 400) {
                return $decoded;
            }

            return [
                'status' => $response->getStatusCode(),
                'message' => $decoded['message'] ?? 'Error',
            ];
        }

        if ($response->getStatusCode() >= 400) {
            $truncated = mb_substr(strip_tags($content), 0, 200);

            return [
                'status' => $response->getStatusCode(),
                'message' => $truncated . (mb_strlen($truncated) < mb_strlen(strip_tags($content)) ? '...[truncated]' : ''),
            ];
        }

        $truncated = mb_substr(strip_tags($content), 0, 1000);

        return $truncated . (mb_strlen($truncated) < mb_strlen(strip_tags($content)) ? '...[truncated]' : '');
    }

    private function filterHeaders(array $headers): array
    {
        $hidden = ['authorization', 'cookie', 'x-api-key', 'set-cookie', 'access-token', 'php-auth-pw', ];

        return collect($headers)
            ->reject(fn($_, $key) => in_array(strtolower($key), $hidden))
            ->toArray();
    }

    private function sanitizeRequestBody(array $body): array
    {
        $hidden = ['password', 'password_confirmation', 'token', 'api_key', 'card_number', 'cvv'];

        return collect($body)
            ->mapWithKeys(fn($value, $key) => [$key => in_array($key, $hidden) ? '***' : $value])
            ->toArray();
    }

    private function truncate(mixed $data): mixed
    {
        if (is_string($data)) {
            return mb_substr($data, 0, $this->maxBodyLength) . (mb_strlen($data) > $this->maxBodyLength ? '...[truncated]' : '');
        }

        if (is_array($data)) {
            return array_map(fn($v) => $this->truncate($v), $data);
        }

        return $data;
    }
}
