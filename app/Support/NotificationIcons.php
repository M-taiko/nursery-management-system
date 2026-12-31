<?php

namespace App\Support;

class NotificationIcons
{
    private const ICONS = [
        'payment_received' => 'pi-money-bill',
        'invoice_issued' => 'pi-receipt',
        'invoice_overdue' => 'pi-exclamation-triangle',
        'evaluation' => 'pi-clipboard',
        'behavior' => 'pi-face-smile',
        'photo' => 'pi-image',
        'attendance_in' => 'pi-arrow-circle-right',
        'attendance_out' => 'pi-arrow-circle-left',
        'incident' => 'pi-exclamation-circle',
        'trip_picked' => 'pi-truck',
        'trip_dropped' => 'pi-home',
        'chat_message' => 'pi-comments',
        'nursery_post' => 'pi-megaphone',
    ];

    private const TONES = [
        'payment_received' => 'emerald',
        'invoice_issued' => 'blue',
        'invoice_overdue' => 'rose',
        'evaluation' => 'violet',
        'behavior' => 'teal',
        'photo' => 'sky',
        'attendance_in' => 'emerald',
        'attendance_out' => 'sky',
        'incident' => 'rose',
        'trip_picked' => 'blue',
        'trip_dropped' => 'emerald',
        'chat_message' => 'teal',
        'nursery_post' => 'violet',
    ];

    public static function for(string $kind): string
    {
        return self::ICONS[$kind] ?? 'pi-bell';
    }

    public static function tone(string $kind): string
    {
        return self::TONES[$kind] ?? 'neutral';
    }
}
