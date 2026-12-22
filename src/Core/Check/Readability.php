<?php

namespace IcemanFx\Seocheckup\Core\Check;

use IcemanFx\Seocheckup\Core\Context;
use IcemanFx\Seocheckup\Core\Report;
use IcemanFx\Seocheckup\Core\Text;

/** Flesch reading ease: German variant (Amstad) for German languages, otherwise the English one. Information only. */
final class Readability implements Check
{
    public function run(Context $c, Report $r): void
    {
        if (!$c->settings->on('checks_flesch')) {
            return;
        }
        $text = $c->page->text;
        $words = Text::wordCount($text);
        if ($words < 20) {
            return;
        }
        $plain = (string) preg_replace('/(\d{1,2})\.(\d{1,2})\.(\d{2,4})/', '$1-$2-$3', $text);
        $sentences = max(1, (int) preg_match_all('/[^.!?]+[.?!]*/u', $plain));
        $syllables = (int) preg_match_all('/[aeiouyäöü]+/iu', $text);
        $asl = $words / $sentences;
        $asw = $syllables / $words;
        $score = 1 === preg_match('/^(de|ger|deu)/i', $c->langCode) || false !== stripos($c->langCode, 'german') || false !== stripos($c->langCode, 'deutsch')
            ? 180 - $asl - 58.5 * $asw
            : 206.835 - 1.015 * $asl - 84.6 * $asw;
        $score = (int) round(max(0, min(100, $score)));
        $grade = $score >= 90 ? 1 : ($score >= 75 ? 2 : ($score >= 55 ? 3 : ($score >= 30 ? 4 : 5)));
        $r->meta['flesch'] = ['score' => $score, 'grade' => $grade];
        $r->add('read', 'flesch', 'info', 0, ['score' => $score, 'grade' => $grade]);
    }
}
