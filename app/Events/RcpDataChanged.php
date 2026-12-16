<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;

class RcpDataChanged implements ShouldBroadcast
{
    public function __construct(private array $channels, private string $changeId) {}

    public function broadcastOn(): array
    {
        return array_map(fn ($channel) => new PrivateChannel($channel), $this->channels);
    }

    public function broadcastAs(): string
    {
        return 'rcp.changed';
    }

    public function broadcastWith(): array
    {
        return ['change' => $this->changeId];
    }
}
