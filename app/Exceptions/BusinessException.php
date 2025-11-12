<?php
declare(strict_types=1);

namespace App\Exceptions;

use Exception;
use Throwable;
use Illuminate\Http\JsonResponse;

/**
 * Exception used to handle Business logic cases.
 */
class BusinessException extends Exception
{
    protected string $string_code;

    public function __construct(string $message = '', string $string_code = '', int $code = 400, Throwable $previous = null)
    {
        parent::__construct($message, code: $code, previous: $previous);
        $this->string_code = $string_code;
    }

    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage(), 'code' => $this->string_code], $this->getCode());
    }
}
