<?php

namespace App\Notifications;

use App\Models\BehaviorRecord;

class NewBehaviorRecordNotification extends ParentNotification
{
    public function __construct(public BehaviorRecord $record) {}

    public function kind(): string
    {
        return 'behavior';
    }

    public function payload(): array
    {
        return [
            'child' => $this->record->child->name,
            'type' => $this->record->type,
            'date' => $this->record->record_date->toDateString(),
            'route' => route('parent.behavior.index', $this->record->child),
        ];
    }
}
