<?php
declare(strict_types=1);

namespace App\Exceptions;

use Symfony\Component\HttpFoundation\Response;

/**
 * Exception used when 5xx errors occur in API endpoints.
 */
class IbanqServerException extends AbstractException
{
    public function getStatus(): int
    {
        return Response::HTTP_INTERNAL_SERVER_ERROR;
    }

    public function getStringCode(): string
    {
        return '';
    }

    public function getMessageText(): string
    {
        return '';
    }
}
