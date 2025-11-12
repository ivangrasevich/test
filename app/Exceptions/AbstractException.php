<?php
declare(strict_types=1);

namespace App\Exceptions;

use Exception;
use Throwable;
use Illuminate\Http\JsonResponse;

abstract class AbstractException extends Exception
{
    abstract public function getStatus(): int;

    abstract public function getStringCode(): string;

    abstract public function getMessageText(): string;

    public function __construct(string $message = '', private ?string $tag = '', Throwable $previous = null)
    {
        parent::__construct($message !== '' ? $message : $this->getMessageText(), $this->getStatus(), $previous);
    }

    /**
     * @return string|null
     */
    public function getTag(): ?string
    {
        return $this->tag;
    }

    public function render(): JsonResponse
    {
        return new JsonResponse(
            [
                'message' => $this->getMessage(),
                'code' => $this->getStringCode(),
            ],
            $this->getStatus()
        );
    }
}
