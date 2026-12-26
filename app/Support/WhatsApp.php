<?php

namespace App\Support;

class WhatsApp
{
    /** A wa.me link that opens a chat with the message typed in; the user still has to press send. */
    public static function link(?string $phone, string $message): ?string
    {
        $number = self::number($phone);

        return $number ? 'https://wa.me/'.$number.'?text='.rawurlencode($message) : null;
    }

    /** 0770 123 4567 becomes 9647701234567. Returns null when it is not an Iraqi mobile number. */
    public static function number(?string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);

        return preg_match('/^(?:00964|964)?0?(7\d{9})$/', $digits, $match) ? '964'.$match[1] : null;
    }
}
