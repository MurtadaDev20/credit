<?php

namespace App\Support;

/**
 * dompdf draws letters one by one from left to right: it neither joins Arabic letters nor
 * orders right-to-left text. This returns the text already joined and in drawing order.
 * It works on single lines, so the text must not wrap.
 */
class ArabicText
{
    /** Letter => [alone, end, start, middle]. Letters with two forms never join the next letter. */
    private const FORMS = [
        'ء' => [0xFE80],
        'آ' => [0xFE81, 0xFE82], 'أ' => [0xFE83, 0xFE84], 'ؤ' => [0xFE85, 0xFE86], 'إ' => [0xFE87, 0xFE88],
        'ئ' => [0xFE89, 0xFE8A, 0xFE8B, 0xFE8C],
        'ا' => [0xFE8D, 0xFE8E],
        'ب' => [0xFE8F, 0xFE90, 0xFE91, 0xFE92],
        'ة' => [0xFE93, 0xFE94],
        'ت' => [0xFE95, 0xFE96, 0xFE97, 0xFE98], 'ث' => [0xFE99, 0xFE9A, 0xFE9B, 0xFE9C],
        'ج' => [0xFE9D, 0xFE9E, 0xFE9F, 0xFEA0], 'ح' => [0xFEA1, 0xFEA2, 0xFEA3, 0xFEA4], 'خ' => [0xFEA5, 0xFEA6, 0xFEA7, 0xFEA8],
        'د' => [0xFEA9, 0xFEAA], 'ذ' => [0xFEAB, 0xFEAC], 'ر' => [0xFEAD, 0xFEAE], 'ز' => [0xFEAF, 0xFEB0],
        'س' => [0xFEB1, 0xFEB2, 0xFEB3, 0xFEB4], 'ش' => [0xFEB5, 0xFEB6, 0xFEB7, 0xFEB8],
        'ص' => [0xFEB9, 0xFEBA, 0xFEBB, 0xFEBC], 'ض' => [0xFEBD, 0xFEBE, 0xFEBF, 0xFEC0],
        'ط' => [0xFEC1, 0xFEC2, 0xFEC3, 0xFEC4], 'ظ' => [0xFEC5, 0xFEC6, 0xFEC7, 0xFEC8],
        'ع' => [0xFEC9, 0xFECA, 0xFECB, 0xFECC], 'غ' => [0xFECD, 0xFECE, 0xFECF, 0xFED0],
        'ف' => [0xFED1, 0xFED2, 0xFED3, 0xFED4], 'ق' => [0xFED5, 0xFED6, 0xFED7, 0xFED8],
        'ك' => [0xFED9, 0xFEDA, 0xFEDB, 0xFEDC], 'ل' => [0xFEDD, 0xFEDE, 0xFEDF, 0xFEE0],
        'م' => [0xFEE1, 0xFEE2, 0xFEE3, 0xFEE4], 'ن' => [0xFEE5, 0xFEE6, 0xFEE7, 0xFEE8],
        'ه' => [0xFEE9, 0xFEEA, 0xFEEB, 0xFEEC],
        'و' => [0xFEED, 0xFEEE], 'ى' => [0xFEEF, 0xFEF0],
        'ي' => [0xFEF1, 0xFEF2, 0xFEF3, 0xFEF4],
        'پ' => [0xFB56, 0xFB57, 0xFB58, 0xFB59], 'چ' => [0xFB7A, 0xFB7B, 0xFB7C, 0xFB7D],
        'ژ' => [0xFB8A, 0xFB8B], 'ڤ' => [0xFB6A, 0xFB6B, 0xFB6C, 0xFB6D],
        'ک' => [0xFB8E, 0xFB8F, 0xFB90, 0xFB91], 'گ' => [0xFB92, 0xFB93, 0xFB94, 0xFB95],
        'ی' => [0xFBFC, 0xFBFD, 0xFBFE, 0xFBFF],
        'ـ' => [0x0640, 0x0640, 0x0640, 0x0640],
        // Lam followed by alef is always drawn as one shape.
        'لآ' => [0xFEF5, 0xFEF6], 'لأ' => [0xFEF7, 0xFEF8], 'لإ' => [0xFEF9, 0xFEFA], 'لا' => [0xFEFB, 0xFEFC],
    ];

    private const MIRRORED = ['(' => ')', ')' => '(', '[' => ']', ']' => '[', '<' => '>', '>' => '<', '«' => '»', '»' => '«'];

    /** Numbers, dates, codes and Latin words, which keep their left-to-right order inside Arabic text. */
    private const LEFT_TO_RIGHT = '/([+\-]?[0-9A-Za-z]+(?:[.,:\/\-_@][0-9A-Za-z]+|(?<=[A-Za-z]) (?=[A-Za-z])[0-9A-Za-z]+)*%?)/';

    public static function forPdf(int|string $text): string
    {
        $text = (string) $text;

        if (! preg_match('/\p{Arabic}/u', $text)) {
            return $text;
        }

        // Short vowels are dropped: they cannot be placed over a joined letter here.
        $text = preg_replace('/\p{Mn}/u', '', $text);
        $parts = preg_split(self::LEFT_TO_RIGHT, $text, -1, PREG_SPLIT_DELIM_CAPTURE);
        $visual = '';

        foreach ($parts as $i => $part) {
            $visual = ($i % 2 === 1 ? $part : self::reversed($part)).$visual;
        }

        return $visual;
    }

    private static function reversed(string $text): string
    {
        preg_match_all('/ل[آأإا]|./us', $text, $matches);
        $letters = $matches[0];
        $result = '';

        foreach ($letters as $i => $letter) {
            $forms = self::FORMS[$letter] ?? null;

            if ($forms === null) {
                $result = (self::MIRRORED[$letter] ?? $letter).$result;

                continue;
            }

            $joinsPrevious = $i > 0 && count($forms) > 1 && count(self::FORMS[$letters[$i - 1]] ?? []) === 4;
            $joinsNext = count($forms) === 4 && count(self::FORMS[$letters[$i + 1] ?? ''] ?? []) > 1;
            $result = mb_chr($forms[($joinsPrevious ? 1 : 0) + ($joinsNext ? 2 : 0)]).$result;
        }

        return $result;
    }
}
