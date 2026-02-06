<?php
declare(strict_types=1);

namespace App\Http\Middleware;

use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use GuzzleHttp\Promise\PromiseInterface;

class OutgoingHttpApiLogger
{
    private array $hiddenHeaders;

    public function __construct(array $hiddenHeaders = [])
    {
        // Заголовки, которые не нужно логировать
        $this->hiddenHeaders = array_merge(
            ['authorization', 'cookie', 'x-api-key', 'set-cookie', 'access-token'],
            $hiddenHeaders
        );
    }

    public function __invoke(callable $handler): callable
    {
        return function (RequestInterface $request, array $options) use ($handler) {
            $start = microtime(true);

            /** @var PromiseInterface $promise */
            $promise = $handler($request, $options);

            return $promise->then(
                function (ResponseInterface $response) use ($request, $start) {
                    try {
                        $durationMs = round((microtime(true) - $start) * 1000);
                        $level = $response->getStatusCode() >= 400 ? 'ERROR' : 'INFO';

                        $log = [
                            'timestamp' => now()->toIso8601String(),
                            'level' => $level,
                            'duration_ms' => $durationMs,
                            'request' => [
                                'method' => $request->getMethod(),
                                'url' => (string) $request->getUri(),
                                'headers' => $this->filterHeaders($request->getHeaders()),
                                'body' => (string) $request->getBody(),
                            ],
                            'response' => [
                                'status' => $response->getStatusCode(),
                                'headers' => $response->getHeaders(),
                                'body' => (string) $response->getBody(),
                            ],
                        ];

                        // Записываем все логи в единый daily файл
                        $filePath = $this->getFilePath();
                        file_put_contents(
                            $filePath,
                            json_encode($log, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n",
                            FILE_APPEND
                        );
                    } catch (\Throwable $e) {
                        // Игнорируем ошибки логирования
                    }

                    return $response;
                }
            );
        };
    }

    private function getFilePath(): string
    {
        $date = now()->format('Y-m-d');

        return storage_path("logs/bank_requests-{$date}.log");
    }

    private function filterHeaders(array $headers): array
    {
        return collect($headers)
            ->mapWithKeys(fn($v, $k) => [$k => in_array(strtolower($k), $this->hiddenHeaders) ? '***' : $v])
            ->toArray();
    }
}
