<?php

use App\Providers\AppServiceProvider;
use Modules\Dispatching\DispatchingServiceProvider;
use Modules\Ticketing\TicketingServiceProvider;

return [
    AppServiceProvider::class,
    TicketingServiceProvider::class,
    DispatchingServiceProvider::class,
];
