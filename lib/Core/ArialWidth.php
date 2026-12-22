<?php

namespace IcemanFx\Seocheckup\Core;

/**
 * Width of a text in pixels as Google shows it (Arial, metrics of Helvetica/Arial per 1000 units).
 * The browser measures the same with a canvas; this is the server side counterpart for the stored result.
 */
final class ArialWidth
{
    private const DEFAULT = 556;

    /** @var array<string, int>|null */
    private static ?array $table = null;

    public static function measure(string $text, float $size): float
    {
        $table = self::table();
        $sum = 0;
        foreach (preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $char) {
            $sum += $table[$char] ?? self::DEFAULT;
        }

        return $sum * $size / 1000;
    }

    /** Cuts to one line with an ellipsis like the search result does. */
    public static function cutLine(string $text, float $size, float $max): array
    {
        if (self::measure($text, $size) <= $max) {
            return ['text' => $text, 'cut' => false];
        }
        $chars = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        while ($chars && self::measure(rtrim(implode('', $chars)) . '…', $size) > $max) {
            array_pop($chars);
        }

        return ['text' => rtrim(implode('', $chars)) . '…', 'cut' => true];
    }

    /** Breaks into lines of a given width, the last line gets the ellipsis if text is left. */
    public static function wrap(string $text, float $size, float $max, int $lines): array
    {
        $words = preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $out = [];
        $current = '';
        $index = 0;
        for ($count = count($words); $index < $count; ++$index) {
            $try = '' === $current ? $words[$index] : $current . ' ' . $words[$index];
            if (self::measure($try, $size) <= $max) {
                $current = $try;
                continue;
            }
            $out[] = $current;
            $current = $words[$index];
            if (count($out) === $lines) {
                break;
            }
        }
        $over = count($out) >= $lines && $index < count($words);
        if (count($out) < $lines && '' !== $current) {
            $out[] = $current;
        }
        $out = array_slice($out, 0, $lines);
        if ($over && $out) {
            $last = array_pop($out);
            while ('' !== $last && self::measure($last . '…', $size) > $max) {
                $last = rtrim(mb_substr($last, 0, -1));
            }
            $out[] = $last . '…';
        }

        return ['text' => implode(' ', $out), 'cut' => $over];
    }

    /** @return array<string, int> */
    private static function table(): array
    {
        if (null !== self::$table) {
            return self::$table;
        }
        $t = [' ' => 278, '!' => 278, '"' => 355, '#' => 556, '$' => 556, '%' => 889, '&' => 667, "'" => 191, '(' => 333, ')' => 333, '*' => 389, '+' => 584,
            ',' => 278, '-' => 333, '.' => 278, '/' => 278, ':' => 278, ';' => 278, '<' => 584, '=' => 584, '>' => 584, '?' => 556, '@' => 1015,
            '[' => 278, '\\' => 278, ']' => 278, '^' => 469, '_' => 556, '`' => 333, '{' => 334, '|' => 260, '}' => 334, '~' => 584,
            '–' => 556, '—' => 1000, '‘' => 222, '’' => 222, '“' => 333, '”' => 333, '„' => 333, '…' => 1000, '€' => 556, '·' => 278, '•' => 350, '©' => 737, '®' => 737, '°' => 400, '§' => 556, '×' => 584, '»' => 556, '«' => 556, '›' => 333, '‹' => 333, "\xc2\xa0" => 278,
            'ß' => 611, 'Ä' => 667, 'Ö' => 778, 'Ü' => 722, 'ä' => 556, 'ö' => 556, 'ü' => 556, 'é' => 556, 'è' => 556, 'à' => 556, 'á' => 556, 'ô' => 556, 'ç' => 500, 'É' => 667, 'À' => 667, 'Ç' => 722,
        ];
        $letters = [
            'a' => 556, 'b' => 556, 'c' => 500, 'd' => 556, 'e' => 556, 'f' => 278, 'g' => 556, 'h' => 556, 'i' => 222, 'j' => 222, 'k' => 500, 'l' => 222, 'm' => 833,
            'n' => 556, 'o' => 556, 'p' => 556, 'q' => 556, 'r' => 333, 's' => 500, 't' => 278, 'u' => 556, 'v' => 500, 'w' => 722, 'x' => 500, 'y' => 500, 'z' => 500,
            'A' => 667, 'B' => 667, 'C' => 722, 'D' => 722, 'E' => 667, 'F' => 611, 'G' => 778, 'H' => 722, 'I' => 278, 'J' => 500, 'K' => 667, 'L' => 556, 'M' => 833,
            'N' => 722, 'O' => 778, 'P' => 667, 'Q' => 778, 'R' => 722, 'S' => 667, 'T' => 611, 'U' => 722, 'V' => 667, 'W' => 944, 'X' => 667, 'Y' => 667, 'Z' => 611,
        ];
        foreach (str_split('0123456789') as $digit) {
            $t[$digit] = 556;
        }

        return self::$table = $t + $letters;
    }
}
