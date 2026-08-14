<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Mock external delivery endpoint
    |--------------------------------------------------------------------------
    |
    | HttpMessageTransport posts every outbox message here. Stands in for a
    | real third-party integration for this project's scope.
    |
    */
    'mock_service_url' => env('MOCK_SERVICE_URL', env('APP_URL', 'http://localhost').'/mock-external-service/deliver'),

    'mock_service_token' => env('MOCK_SERVICE_TOKEN', 'local-dev-mock-token'),

];
