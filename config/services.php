<?php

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
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'parcelforce' => [
        'username' => env('PARCELFORCE_USERNAME'),
        'password' => env('PARCELFORCE_PASSWORD'),
    ],

    'dpd' => [
        'username' => env('DPD_USERNAME'),
        'password' => env('DPD_PASSWORD'),
        'geo_client' => env('DPD_GEO_CLIENT'),
    ],

    'sms_works' => [
        'token' => env('SMS_WORKS_TOKEN'),
    ],

];
