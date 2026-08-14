<?php

declare(strict_types=1);

namespace Modules\Dispatching;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;
use Modules\Dispatching\Console\DeliverOutboxMessageNow;
use Modules\Dispatching\Console\RetryPendingOutboxMessages;
use Modules\Dispatching\Domain\Contracts\MessageTransportInterface;
use Modules\Dispatching\Domain\Contracts\OutboxRepositoryInterface;
use Modules\Dispatching\Infrastructure\HttpMessageTransport;
use Modules\Dispatching\Infrastructure\LoggingTransportDecorator;
use Modules\Dispatching\Infrastructure\Persistence\EloquentOutboxRepository;

class DispatchingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(OutboxRepositoryInterface::class, EloquentOutboxRepository::class);

        // Strategy, swapped at container level — Http in production, Fake in
        // tests — with no conditional anywhere in the domain. Always wrapped
        // in the Decorator so every attempt gets recorded regardless of
        // which inner transport is bound.
        $this->app->bind(MessageTransportInterface::class, function ($app) {
            return new LoggingTransportDecorator($app->make(HttpMessageTransport::class));
        });
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Database/Migrations');
        $this->loadRoutesFrom(__DIR__.'/routes/web.php');

        if ($this->app->runningInConsole()) {
            $this->commands([
                RetryPendingOutboxMessages::class,
                DeliverOutboxMessageNow::class,
            ]);
        }

        $this->app->booted(function () {
            $schedule = $this->app->make(Schedule::class);
            $schedule->command(RetryPendingOutboxMessages::class)->hourly();
        });
    }
}
