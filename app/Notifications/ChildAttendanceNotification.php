<?php

namespace App\Notifications;

use App\Models\ChildAttendance;

class ChildAttendanceNotification extends ParentNotification
{
    public function __construct(public ChildAttendance $attendance, public string $direction) {}

    public function kind(): string
    {
        return 'attendance_' . $this->direction; // attendance_in / attendance_out
    }

    public function payload(): array
    {
        return [
            'child' => $this->attendance->child->name,
            'time' => $this->direction === 'in'
                ? $this->attendance->check_in_at?->format('H:i')
                : $this->attendance->check_out_at?->format('H:i'),
            'date' => $this->attendance->attendance_date->toDateString(),
            'released_to' => $this->attendance->released_to,
            'route' => route('parent.attendance.index', $this->attendance->child),
        ];
    }
}
