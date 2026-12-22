<?php

namespace App\Enums;

enum Channel: string
{
    case Messenger = 'messenger';
    case Instagram = 'instagram';
    case WhatsApp = 'whatsapp';

    public function label(): string
    {
        return match ($this) {
            self::Messenger => 'Messenger',
            self::Instagram => 'Instagram',
            self::WhatsApp => 'WhatsApp',
        };
    }

    /** The one voice format each channel documents. The browser records in this format. */
    public function audioFormat(): string
    {
        return $this === self::Instagram ? 'wav' : 'mp3';
    }

    /** Null when the text fits, otherwise the reason it does not. */
    public function textProblem(string $text): ?string
    {
        return match ($this) {
            self::Messenger => mb_strlen($text) > 2000 ? 'Messenger-এ একবারে সর্বোচ্চ ২০০০ অক্ষর পাঠানো যায়।' : null,
            // Instagram counts bytes; a Bangla letter takes three.
            self::Instagram => strlen($text) > 1000 ? 'Instagram-এ মেসেজটা বেশি বড় (সীমা ১০০০ byte, বাংলায় প্রায় ৩৩০ অক্ষর)।' : null,
            self::WhatsApp => mb_strlen($text) > 4096 ? 'WhatsApp-এ একবারে সর্বোচ্চ ৪০৯৬ অক্ষর পাঠানো যায়।' : null,
        };
    }
}
