<?php

namespace Modules\Capital\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Modules\Capital\Events\UserEvent;
use Modules\Capital\Listeners\ListnerUserEvent;
use Illuminate\Support\Facades\Event;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        UserEvent::class => [
            ListnerUserEvent::class,
        ],
    ];

    public function boot()
    {
        Event::listen(
            UserEvent::class,
            [ListnerUserEvent::class, 'handle']
        );
     
        Event::listen(function (UserEvent $event) {
            //
        });
    }
}