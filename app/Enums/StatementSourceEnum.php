<?php

declare(strict_types=1);

namespace App\Enums;

enum StatementSourceEnum: string
{
    case SELF = 'self';
    case AGENT = 'agent';

}
