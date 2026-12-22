<?php

namespace IcemanFx\Seocheckup\Core\Check;

use IcemanFx\Seocheckup\Core\Context;
use IcemanFx\Seocheckup\Core\Report;
use IcemanFx\Seocheckup\Core\Text;

/** Within-document frequency of the most used words (without stop words). Information only. */
final class Wdf implements Check
{
    /** @var list<string> */
    private array $stopwords;

    /** @param list<string> $stopwords */
    public function __construct(array $stopwords = [])
    {
        $this->stopwords = array_map('mb_strtolower', $stopwords);
    }

    public function run(Context $c, Report $r): void
    {
        if (!$c->settings->on('checks_wdf')) {
            return;
        }
        $words = Text::words($c->page->text);
        $total = count($words);
        if ($total < 1) {
            return;
        }
        $stop = array_flip($this->stopwords);
        $skipShort = $c->settings->on('wdf_skipshortwords');
        $count = [];
        foreach ($words as $w) {
            if (mb_strlen($w) < 2 || isset($stop[$w]) || ($skipShort && mb_strlen($w) < 4)) {
                continue;
            }
            $count[$w] = ($count[$w] ?? 0) + 1;
        }
        arsort($count);
        $top = max(1, $c->settings->int('wdf_countwords'));
        $log = log($total, 2);
        foreach (array_slice($count, 0, $top, true) as $word => $n) {
            $wdf = $log > 0 ? log($n + 1, 2) / $log : 1;
            $r->wdf[] = ['word' => (string) $word, 'count' => $n, 'kd' => number_format(100 * $n / $total, 2, '.', ''), 'wdf' => number_format($wdf, 5, '.', '')];
        }
    }
}
