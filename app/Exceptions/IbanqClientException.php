<?php
declare(strict_types=1);

namespace App\Exceptions;

use Symfony\Component\HttpFoundation\Response;

/**
 * Exception used when 4xx errors occurs in GNK API endpoints.
 */
class IbanqClientException extends AbstractException
{
    public function getStatus(): int
    {
        return Response::HTTP_BAD_REQUEST;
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
