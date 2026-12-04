<?php

namespace App\Support;

class Phone
{
    /** Ubah 0812-xxx / +62812xxx / 812xxx menjadi 62812xxx. Null bila tidak masuk akal. */
    public static function normalize(?string $raw): ?string
    {
        $n = preg_replace('/\D+/', '', (string) $raw);
        if ($n === '') {
            return null;
        }
        if (str_starts_with($n, '0')) {
            $n = '62'.substr($n, 1);
        } elseif (str_starts_with($n, '8')) {
            $n = '62'.$n;
        }
        if (! str_starts_with($n, '62') || strlen($n) < 10 || strlen($n) > 15) {
            return null;
        }

        return $n;
    }

    /** Tampilan ramah: 0812xxxx */
    public static function local(?string $n): string
    {
        return $n && str_starts_with($n, '62') ? '0'.substr($n, 2) : (string) $n;
    }
}
