<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AsteriskEvent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public array $data;

    public string $eventType;

    public function __construct(array $data)
    {
        $this->data = $data;
        $this->eventType = $data['type'] ?? 'unknown';
    }

    public function broadcastOn(): array
    {
        return [
            new Channel('asterisk'),
            new Channel('asterisk.'.$this->eventType),
        ];
    }

    public function broadcastAs(): string
    {
        return $this->eventType;
    }

    public function broadcastWith(): array
    {
        return $this->data;
    }
}
