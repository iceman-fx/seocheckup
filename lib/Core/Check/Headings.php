<?php

namespace IcemanFx\Seocheckup\Core\Check;

use IcemanFx\Seocheckup\Core\Context;
use IcemanFx\Seocheckup\Core\Report;
use IcemanFx\Seocheckup\Core\Text;

final class Headings implements Check
{
    public function run(Context $c, Report $r): void
    {
        if (!$c->settings->on('checks_header')) {
            return;
        }
        $h = $c->page->headings;
        $h1 = array_values(array_filter($h, static fn (array $x): bool => 1 === $x['level']));
        $counts = array_count_values(array_column($h, 'level'));
        ksort($counts);
        $r->meta['headings'] = ['counts' => $counts, 'h1' => array_column($h1, 'text'), 'h2' => array_column(array_filter($h, static fn (array $x): bool => 2 === $x['level']), 'text')];

        if (!$h1) {
            $r->add('head', 'h1.missing', 'error', 3);
        } else {
            $r->add('head', 'h1.ok', 'ok', 2);
            if (count($h1) > 1) {
                $r->add('head', 'h1.multi', 'info', 0, ['count' => count($h1)]);
            }
            if (Text::wordCount($h1[0]['text']) < 2) {
                $r->add('head', 'h1.short', 'info');
            }
        }

        if (count($h) < 2) {
            $r->add('head', 'hx.few', 'info');

            return;
        }
        $bad = false;
        $prev = 0;
        foreach ($h as $x) {
            if ($prev > 0 && $x['level'] > $prev + 1) {
                $bad = true;
            }
            $prev = $x['level'];
        }
        if ($h[0]['level'] > 1 && $h1) {
            $bad = true;
        }
        $r->add('head', $bad ? 'hx.bad' : 'hx.ok', $bad ? 'warn' : 'ok', 1);
        foreach ($h as $x) {
            if ('' === $x['text']) {
                $r->add('head', 'hx.empty', 'warn', 1);
                break;
            }
        }
    }
}
