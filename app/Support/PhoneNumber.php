<?php

namespace App\Support;

/** Phone numbers as typed by people: spacing, dashes and a country code vary, so they are compared by digits alone. */
final class PhoneNumber
{
    /** "+20 (100) 123-4567" → "201001234567"; anything without digits → "". */
    public static function digits(?string $phone): string
    {
        return preg_replace('/\D+/', '', (string) $phone) ?? '';
    }

    /** Two spellings of one number match on their last ten digits, which covers a local number with or without its country code. */
    public static function matches(?string $a, ?string $b): bool
    {
        $a = self::digits($a);
        $b = self::digits($b);

        if ($a === '' || $b === '') {
            return false;
        }

        return substr($a, -10) === substr($b, -10);
    }

    /**
     * The number in international form for a wa.me link. An Egyptian mobile typed
     * locally (01012345678) becomes 201012345678; anything else is sent as typed.
     */
    public static function international(?string $phone): ?string
    {
        $digits = self::digits($phone);

        if ($digits === '') {
            return null;
        }

        if (strlen($digits) === 11 && str_starts_with($digits, '01')) {
            return '20'.substr($digits, 1);
        }

        return ltrim($digits, '0') ?: $digits;
    }

    /** A chat on WhatsApp with the number, optionally opening with a message. Null when the number has no digits. */
    public static function whatsappLink(?string $phone, string $message = ''): ?string
    {
        $number = self::international($phone);

        if ($number === null) {
            return null;
        }

        return 'https://wa.me/'.$number.($message !== '' ? '?text='.rawurlencode($message) : '');
    }
}
