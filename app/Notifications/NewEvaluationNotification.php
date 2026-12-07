<?php

namespace App\Notifications;

use App\Models\DailyEvaluation;

class NewEvaluationNotification extends ParentNotification
{
    public function __construct(public DailyEvaluation $evaluation) {}

    public function kind(): string
    {
        return 'evaluation';
    }

    public function payload(): array
    {
        return [
            'child' => $this->evaluation->child->name,
            'subject' => $this->evaluation->subject->name,
            'date' => $this->evaluation->evaluation_date->toDateString(),
            'route' => route('parent.evaluations.index', $this->evaluation->child),
        ];
    }
}
