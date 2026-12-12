<?php

namespace App\Support;

final class PhoneNumber
{
    /**
     * Digits with the country code and no plus, or null when it is not a phone number.
     * Local Bangladeshi numbers may be typed the usual way: 01711-000000.
     */
    public static function normalize(?string $input): ?string
    {
        $value = strtr((string) $input, [
            '০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4',
            '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9',
            ' ' => '', '-' => '', '(' => '', ')' => '',
        ]);

        if (preg_match('/^(?:\+?88)?(01[3-9]\d{8})$/D', $value, $match) === 1) {
            return '88'.$match[1];
        }

        // +880 can only be the mobile number checked above.
        return preg_match('/^\+(?!880)([1-9]\d{7,14})$/D', $value, $match) === 1 ? $match[1] : null;
    }
}
