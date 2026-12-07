<?php

namespace App\Notifications;

use App\Models\Incident;

class IncidentRecordedNotification extends ParentNotification
{
    public function __construct(public Incident $incident) {}

    public function kind(): string
    {
        return 'incident';
    }

    public function payload(): array
    {
        return [
            'child' => $this->incident->child->name,
            'type' => $this->incident->type,
            'severity' => $this->incident->severity,
            'date' => $this->incident->incident_date->toDateString(),
            'route' => route('parent.incidents.index', $this->incident->child),
        ];
    }
}
