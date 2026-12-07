<?php

namespace App\Notifications;

use App\Models\TripPassenger;

class TripUpdateNotification extends ParentNotification
{
    public function __construct(public TripPassenger $passenger, public string $event) {}

    public function kind(): string
    {
        return 'trip_' . $this->event; // trip_picked / trip_dropped
    }

    public function payload(): array
    {
        return [
            'child' => $this->passenger->child->name,
            'bus_route' => $this->passenger->trip->busRoute->name,
            'stop' => $this->passenger->stop?->name,
            'time' => now()->format('H:i'),
            'route' => route('parent.transport.index', $this->passenger->child),
        ];
    }
}
