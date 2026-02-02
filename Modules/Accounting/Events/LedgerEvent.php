<?php

namespace Modules\Accounting\Events;

use Illuminate\Queue\SerializesModels;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Broadcasting\PrivateChannel;

class LedgerEvent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $request, $type;

    /**
     * Create a new event instance.
     *
     * @return void
     */
    public function __construct($request, $type)
    {
        $this->request = $request;
        $this->type = $type;
    }

    /**
     * Get the channels the event should be broadcast on.
     *
     * @return array
     */
    public function broadcastOn()
    {
        return new PrivateChannel('channel-name');
    }
}
