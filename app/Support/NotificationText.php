<?php

namespace App\Support;

use Illuminate\Notifications\DatabaseNotification;

/** Renders an in-app notification's one-line message from its payload. */
class NotificationText
{
    public static function for(DatabaseNotification $notification): string
    {
        $data = $notification->data;
        $kind = $data['kind'] ?? '';

        return match ($kind) {
            'payment_received' => __('تم تحصيل :amount لفاتورة :invoice الخاصة بـ :child', [
                'amount' => money($data['amount'] ?? 0),
                'invoice' => $data['invoice'] ?? '',
                'child' => $data['child'] ?? '',
            ]),
            'invoice_issued' => __('فاتورة جديدة :invoice بمبلغ :total لـ :child، تستحق في :due', [
                'invoice' => $data['invoice'] ?? '',
                'total' => money($data['total'] ?? 0),
                'child' => $data['child'] ?? '',
                'due' => $data['due'] ?? '',
            ]),
            'invoice_overdue' => __('فاتورة :invoice لـ :child متأخرة، المتبقي :remaining', [
                'invoice' => $data['invoice'] ?? '',
                'child' => $data['child'] ?? '',
                'remaining' => money($data['remaining'] ?? 0),
            ]),
            'evaluation' => __('تقييم جديد في :subject لـ :child بتاريخ :date', [
                'subject' => $data['subject'] ?? '',
                'child' => $data['child'] ?? '',
                'date' => $data['date'] ?? '',
            ]),
            'behavior' => __('سجل سلوك جديد (:type) لـ :child بتاريخ :date', [
                'type' => label($data['type'] ?? ''),
                'child' => $data['child'] ?? '',
                'date' => $data['date'] ?? '',
            ]),
            'photo' => __('صور جديدة (:activity) لـ :child', [
                'activity' => $data['activity'] ?? '',
                'child' => $data['child'] ?? '',
            ]),
            'attendance_in' => __('وصول :child إلى الحضانة الساعة :time', [
                'child' => $data['child'] ?? '',
                'time' => $data['time'] ?? '',
            ]),
            'attendance_out' => isset($data['released_to']) && $data['released_to'] !== ''
                ? __('انصراف :child الساعة :time — استلمه :who', [
                    'child' => $data['child'] ?? '',
                    'time' => $data['time'] ?? '',
                    'who' => $data['released_to'],
                ])
                : __('انصراف :child الساعة :time', [
                    'child' => $data['child'] ?? '',
                    'time' => $data['time'] ?? '',
                ]),
            'incident' => __('حادثة (:type — :severity) لـ :child بتاريخ :date', [
                'type' => label($data['type'] ?? ''),
                'severity' => label($data['severity'] ?? ''),
                'child' => $data['child'] ?? '',
                'date' => $data['date'] ?? '',
            ]),
            'trip_picked' => __('استقل :child باص خط :route من محطة :stop', [
                'child' => $data['child'] ?? '',
                'route' => $data['bus_route'] ?? '',
                'stop' => $data['stop'] ?? '—',
            ]),
            'trip_dropped' => __('نزل :child من باص خط :route في محطة :stop', [
                'child' => $data['child'] ?? '',
                'route' => $data['bus_route'] ?? '',
                'stop' => $data['stop'] ?? '—',
            ]),
            'chat_message' => __('notifications.chat_message', [
                'sender' => $data['sender'] ?? __('chat.office'),
                'excerpt' => $data['excerpt'] ?? '',
            ]),
            'nursery_post' => __('notifications.nursery_post', [
                'type' => label($data['type'] ?? ''),
                'title' => $data['title'] ?? '',
            ]),
            default => __('إشعار جديد'),
        };
    }
}
