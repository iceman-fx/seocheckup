<?php

namespace IcemanFx\Seocheckup\Core\Check;

use IcemanFx\Seocheckup\Core\ArialWidth;
use IcemanFx\Seocheckup\Core\Context;
use IcemanFx\Seocheckup\Core\Report;
use IcemanFx\Seocheckup\Core\Text;

/** Title and description: present, long enough, and not cut off by the search result (measured in pixels). */
final class TitleDesc implements Check
{
    public function run(Context $c, Report $r): void
    {
        $s = $c->settings;
        if (!$s->on('checks_titledesc')) {
            return;
        }

        $title = Text::squash(html_entity_decode($c->title(), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ('' === $title) {
            $r->add('title', 'title.missing', 'error', 3);
        } else {
            $px = (int) round(ArialWidth::measure($title, 20));
            $len = Text::length($title);
            $r->meta['title'] = ['text' => $title, 'px' => $px, 'len' => $len];
            if ($len < $s->int('title_min')) {
                $r->add('title', 'title.short', 'warn', 2, ['len' => $len, 'min' => $s->int('title_min'), 'px' => $px]);
            } elseif ($px > $s->int('title_maxpx')) {
                $r->add('title', 'title.long', 'warn', 2, ['len' => $len, 'px' => $px, 'max' => $s->int('title_maxpx')]);
            } else {
                $r->add('title', 'title.ok', 'ok', 2, ['len' => $len, 'px' => $px, 'max' => $s->int('title_maxpx')]);
            }
            $words = Text::words($title);
            if (count($words) !== count(array_unique($words)) && count($words) > 2) {
                $r->add('title', 'title.repeat', 'info');
            }
        }

        $desc = Text::squash(html_entity_decode($c->description(), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ('' === $desc) {
            $r->add('desc', 'desc.missing', 'error', 2);

            return;
        }
        $lines = max(1, $s->int('desc_lines'));
        $wrapped = ArialWidth::wrap($desc, 14, $s->int('desc_maxpx'), $lines);
        $len = Text::length($desc);
        $px = (int) round(ArialWidth::measure($desc, 14));
        $r->meta['desc'] = ['text' => $desc, 'px' => $px, 'len' => $len, 'cut' => $wrapped['cut']];
        if ($len < $s->int('desc_min')) {
            $r->add('desc', 'desc.short', 'warn', 1, ['len' => $len, 'min' => $s->int('desc_min')]);
        } elseif ($wrapped['cut']) {
            $r->add('desc', 'desc.long', 'warn', 1, ['len' => $len, 'px' => $px, 'max' => $s->int('desc_maxpx') * $lines]);
        } else {
            $r->add('desc', 'desc.ok', 'ok', 1, ['len' => $len, 'px' => $px]);
        }
    }
}
