<?php

namespace Modules\Accounting\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Modules\Accounting\Events\LedgerEvent;
use Modules\Accounting\Listeners\ListnerLedgerEvent;
use Illuminate\Support\Facades\Event;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        LedgerEvent::class => [
            ListnerLedgerEvent::class,
        ],
    ];

    public function boot()
    {
        Event::listen(
            LedgerEvent::class,
            [ListnerLedgerEvent::class, 'handle']
        );
     
        Event::listen(function (LedgerEvent $event) {
            //
        });
    }
}