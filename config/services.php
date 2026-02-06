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

        // Header параметры (обязательные для всех запросов)
        'channel_id' => env('FCB_CHANNEL_ID'),
        'api_version' => env('FCB_API_VERSION', '1.0'),
        'service_version' => env('FCB_SERVICE_VERSION', '10.2'),
        'country_code' => env('FCB_COUNTRY_CODE', 'BW'),

        // Код филиала для платежей
        'br_code' => env('FCB_BR_CODE', 'HEAD'),

        // Дебетовый H2H-счёт Magma (fromAccountNo)
        'debit_account' => env('FCB_DEBIT_ACCOUNT'),

        // Дефолтные значения
        'default_charge_option' => env('FCB_CHARGE_OPTION', 'OUR'),
    ],

    'magma' => [
        'access_key' => env('MAGMA_ACCESS_KEY'),
    ],

    'gate' => [
        'access_key' => env('GATE_ACCESS_KEY'),
    ],

];
