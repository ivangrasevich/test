<?php
declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'alchemy' => [
        'app_id'   => env('ALCHEMY_APP_ID'),
        'secret'   => env('ALCHEMY_APP_SECRET'),
        'base_url' => env('ALCHEMY_BASE_URL'),
    ],

    'ibanq' => [
        'domain_api' => env('IBANQ_API_DOMAIN'),
        'username' => env('IBANQ_USERNAME'),
        'password' => env('IBANQ_PASSWORD'),
        'client_id' => env('IBANQ_CLIENT_ID'),
        'client_secret' => env('IBANQ_CLIENT_SECRET'),
    ],

    'fcb' => [
        // Базовый URL API FCB (MAGMAH2H)
        'base_url' => env('FCB_BASE_URL'),

        // Дебетовые H2H-счета Magma по валютам (fromAccountNo)
        // Счета предоставлены банком для каждой валюты
        'debit_accounts' => [
            'ZAR' => env('FCB_DEBIT_ACCOUNT_ZAR', '0004703028550'),
            'EUR' => env('FCB_DEBIT_ACCOUNT_EUR', '0004703028567'),
            'USD' => env('FCB_DEBIT_ACCOUNT_USD', '0004703028543'),
            'GBP' => env('FCB_DEBIT_ACCOUNT_GBP', '0004703028574'),
            // Альтернативные счета (резервные)
            'USD_ALT' => env('FCB_DEBIT_ACCOUNT_USD_ALT', '0004703030485'),
            'EUR_ALT' => env('FCB_DEBIT_ACCOUNT_EUR_ALT', '0004703030492'),
        ],
    ],

    'magma' => [
        'access_key'   => env('MAGMA_ACCESS_KEY'),
        'webhook_path' => env('MAGMA_WEBHOOK_PATH', 'api/en-GB/v1/banking/integrations/webhook/ifx'),
    ],

    'gate' => [
        'access_key' => env('GATE_ACCESS_KEY'),
    ],

    'agent_providers' => [
        'moskom' => [
            'account' => env('MOSKOM_AGENT_ACCOUNT', '30111810300000058635'),
            'currency' => env('MOSKOM_AGENT_CURRENCY', 'RUB'),
        ],
        'sinara' => [
            'account' => env('SINARA_AGENT_ACCOUNT', '30111810813000000014'),
            'currency' => env('SINARA_AGENT_CURRENCY', 'RUB'),
        ],
    ],

];
