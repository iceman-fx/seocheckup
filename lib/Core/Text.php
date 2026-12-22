<?php

namespace IcemanFx\Seocheckup\Core;

/** Small text helpers shared by all checks. */
final class Text
{
    /** Lower case, umlauts and accents folded, so "Schön" matches "schoen" and "schon" is kept apart. */
    public static function fold(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');

        return strtr($text, ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss', 'é' => 'e', 'è' => 'e', 'à' => 'a', 'á' => 'a', 'ô' => 'o', 'ç' => 'c']);
    }

    public static function squash(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', str_replace("\xc2\xa0", ' ', $text)));
    }

    public static function length(string $text): int
    {
        return mb_strlen($text, 'UTF-8');
    }

    /**
     * Words of a text (letters inside, numbers alone are skipped), lower case.
     *
     * @return list<string>
     */
    public static function words(string $text): array
    {
        if ('' === trim($text)) {
            return [];
        }
        preg_match_all('/[\p{L}\p{N}][\p{L}\p{N}\'’-]*/u', mb_strtolower($text, 'UTF-8'), $match);

        return array_values(array_filter($match[0], static fn (string $w): bool => 1 === preg_match('/\p{L}/u', $w)));
    }

    public static function wordCount(string $text): int
    {
        return count(self::words($text));
    }

    /** Words of the keyword phrase: every word is checked on its own, like before. */
    public static function keywords(string $keyword): array
    {
        $parts = preg_split('/\s+/u', trim(mb_strtolower($keyword, 'UTF-8'))) ?: [];

        return array_values(array_unique(array_filter($parts, static fn (string $w): bool => '' !== $w)));
    }

    public static function contains(string $haystack, string $needle): bool
    {
        return '' !== $needle && false !== mb_strpos(self::fold($haystack), self::fold($needle));
    }

    public static function countOf(string $haystack, string $needle): int
    {
        return '' === $needle ? 0 : mb_substr_count(self::fold($haystack), self::fold($needle));
    }
}
