<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Throwable;
use GuzzleHttp\Promise\Create;
use Illuminate\Support\Facades\Log;
use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use GuzzleHttp\Promise\PromiseInterface;

class OutgoingHttpApiLogger
{
    private array $hiddenHeaders;

    public function __construct(array $hiddenHeaders = [])
    {
        $this->hiddenHeaders = array_merge(
            ['authorization', 'cookie', 'x-api-key', 'set-cookie', 'access-token'],
            $hiddenHeaders
        );
    }

    public function __invoke(callable $handler): callable
    {
        return function (RequestInterface $request, array $options) use ($handler): PromiseInterface {
            $start = microtime(true);

            $promise = $handler($request, $options);

            return $promise->then(
                function (ResponseInterface $response) use ($request, $start) {
                    $durationMs = (int) round((microtime(true) - $start) * 1000);

                    Log::channel('bank_requests')->info('Outgoing HTTP request', [
                        'timestamp' => now()->toIso8601String(),
                        'duration_ms' => $durationMs,
                        'request' => [
                            'method'  => $request->getMethod(),
                            'url'     => (string) $request->getUri(),
                            'headers' => $this->filterHeaders($request->getHeaders()),
                            'body'    => $this->normalizeBody($request->getBody()),
                        ],
                        'response' => [
                            'status'  => $response->getStatusCode(),
                            'headers' => $this->filterHeaders($response->getHeaders()),
                            'body'    => $this->normalizeBody($response->getBody()),
                        ],
                    ]);

                    return $response;
                },
                function (Throwable $exception) use ($request, $start) {
                    $durationMs = (int) round((microtime(true) - $start) * 1000);

                    Log::channel('bank_requests')->error('Outgoing HTTP request failed', [
                        'timestamp' => now()->toIso8601String(),
                        'duration_ms' => $durationMs,
                        'request' => [
                            'method'  => $request->getMethod(),
                            'url'     => (string) $request->getUri(),
                            'headers' => $this->filterHeaders($request->getHeaders()),
                            'body'    => $this->normalizeBody($request->getBody()),
                        ],
                        'error' => [
                            'class'   => get_class($exception),
                            'message' => $exception->getMessage(),
                        ],
                    ]);

                    return Create::rejectionFor($exception);
                }
            );
        };
    }

    private function filterHeaders(array $headers): array
    {
        return collect($headers)
            ->mapWithKeys(fn ($values, $key) => [
                $key => in_array(strtolower($key), $this->hiddenHeaders, true)
                    ? '***'
                    : $values,
            ])
            ->toArray();
    }

    private function normalizeBody(StreamInterface|string|null $body): ?string
    {
        if ($body === null) {
            return null;
        }

        $raw = is_string($body)
            ? $body
            : (string) $body;

        $raw = trim($raw);

        $json = json_decode($raw, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            $encoded = json_encode($json, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $raw = is_string($encoded) ? $encoded : '';
        }

        // Удалим символы перевода строки
        $raw = str_replace(["\r", "\n"], ' ', $raw);

        // Обрежем при необходимости
        return mb_strlen($raw) > 5000
            ? mb_substr($raw, 0, 5000) . '...[truncated]'
            : $raw;
    }
}
