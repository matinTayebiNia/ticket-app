<?php

declare(strict_types=1);

namespace Modules\Ticketing;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modules\Dispatching\Domain\Events\MessageDispatched;
use Modules\Dispatching\Domain\Events\MessageFailed;
use Modules\Ticketing\Domain\Contracts\TicketRepositoryInterface;
use Modules\Ticketing\Domain\Events\TicketFullyApproved;
use Modules\Ticketing\Domain\Events\TicketRejected;
use Modules\Ticketing\Infrastructure\Persistence\EloquentTicketRepository;
use Modules\Ticketing\Listeners\HandOffToDispatch;
use Modules\Ticketing\Listeners\RecordStatusChange;
use Modules\Ticketing\Listeners\SendDecisionNotification;
use Modules\Ticketing\Models\Ticket;
use Modules\Ticketing\Policies\TicketPolicy;

class TicketingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(TicketRepositoryInterface::class, EloquentTicketRepository::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Database/Migrations');

        Gate::policy(Ticket::class, TicketPolicy::class);

        Route::middleware('web')->group(__DIR__.'/routes/api.php');
        Route::middleware('web')->group(__DIR__.'/routes/web.php');

        Event::listen(TicketFullyApproved::class, [SendDecisionNotification::class, 'handleFullyApproved']);
        Event::listen(TicketRejected::class, [SendDecisionNotification::class, 'handleRejected']);

        Event::listen(TicketFullyApproved::class, [HandOffToDispatch::class, 'handle']);
        Event::listen(MessageDispatched::class, [RecordStatusChange::class, 'handleDispatched']);
        Event::listen(MessageFailed::class, [RecordStatusChange::class, 'handleFailed']);
    }
}
