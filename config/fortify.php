<?php
declare(strict_types=1);

use Laravel\Fortify\Features;

return [

    'two_factor_enabled' => env('TWO_FACTOR_ENABLED', true),

    'guard' => 'web',

    'middleware' => ['web'],

    'passwords' => 'users',

    'username' => 'email',

    'email' => 'email',

    'views' => false,

    'home' => '/admin',

    'prefix' => '',

    'domain' => null,

    'limiters' => [
        'login' => 'login',
        'two-factor' => 'two-factor',
    ],

    'features' => [
        Features::twoFactorAuthentication([
            'confirm' => true,
            'confirmPassword' => false,
            'window' => 0,
        ]),
    ],

];
