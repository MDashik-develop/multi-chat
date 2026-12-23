<?php

namespace App\Support;

use Carbon\CarbonInterface;

class BanglaDate
{
    public const SHORT_MONTHS = ['জানু', 'ফেব্রু', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টে', 'অক্টো', 'নভে', 'ডিসে'];

    private const MONTHS = ['জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];

    /** For lists: the time today, otherwise the day. */
    public static function short(CarbonInterface $date): string
    {
        $date = $date->copy()->timezone(config('app.display_timezone'));

        return match (true) {
            $date->isToday() => $date->format('g:i A'),
            $date->isYesterday() => 'গতকাল',
            default => $date->day.' '.self::SHORT_MONTHS[$date->month - 1].($date->isCurrentYear() ? '' : ' '.$date->year),
        };
    }

    /** For the day headings in a chat: always the full date. */
    public static function full(CarbonInterface $date): string
    {
        $date = $date->copy()->timezone(config('app.display_timezone'));
        $day = $date->day.' '.self::MONTHS[$date->month - 1].' '.$date->year;

        return match (true) {
            $date->isToday() => 'আজ, '.$day,
            $date->isYesterday() => 'গতকাল, '.$day,
            default => $day,
        };
    }
}
