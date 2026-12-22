<?php

namespace IcemanFx\Seocheckup\Core\Check;

use IcemanFx\Seocheckup\Core\Context;
use IcemanFx\Seocheckup\Core\Report;
use IcemanFx\Seocheckup\Core\Text;

/** Focus keyword(s): every word is tested on its own, umlauts and ss/ß are folded. */
final class Keyword implements Check
{
    public function run(Context $c, Report $r): void
    {
        $kws = $c->keywords;
        if (!$kws) {
            return;
        }
        $s = $c->settings;
        $p = $c->page;
        $title = html_entity_decode($c->title(), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $desc = html_entity_decode($c->description(), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $h1 = '';
        $hx = [];
        foreach ($p->headings as $h) {
            1 === $h['level'] && '' === $h1 and $h1 = $h['text'];
            $hx[] = $h['text'];
        }
        $multi = count($kws) > 1;

        if ($s->on('checks_titledesc')) {
            $this->where($r, 'keytitle', $kws, $title, 3, 2);
            $this->where($r, 'keydesc', $kws, $desc, 0, 1);
        }
        if ($s->on('checks_url') && '' !== $c->url) {
            $path = (string) parse_url($c->url, PHP_URL_PATH);
            $path = str_replace(['-', '_', '/'], ' ', $path);
            $this->where($r, 'keyurl', $kws, $path, 0, 1);
        }
        if ($s->on('checks_header')) {
            $this->where($r, 'keyh1', $kws, $h1, 0, 2);
            $withKw = 0;
            foreach ($hx as $text) {
                foreach ($kws as $kw) {
                    if (Text::contains($text, $kw)) {
                        ++$withKw;
                        break;
                    }
                }
            }
            $r->add('keyword', $withKw >= 2 ? 'keyhx.ok' : 'keyhx.nok', $withKw >= 2 ? 'ok' : 'warn', 1, ['count' => $withKw]);
        }
        if ($s->on('checks_content')) {
            $text = $p->text;
            $total = Text::wordCount($text);
            $found = [];
            $missing = [];
            $late = [];
            $first100 = implode(' ', array_slice(Text::words($text), 0, 100));
            foreach ($kws as $kw) {
                $n = Text::countOf($text, $kw);
                if ($n > 0) {
                    $found[$kw] = $n;
                    if (!Text::contains($first100, $kw)) {
                        $late[] = $kw;
                    }
                } else {
                    $missing[] = $kw;
                }
            }
            if ($missing) {
                $r->add('keyword', 'keycnt.nok', 'warn', 2, ['kw' => $missing]);
            } else {
                $r->add('keyword', 'keycnt.ok', 'ok', 2, ['counts' => $found]);
                $r->add('keyword', $late ? 'keycnt.late' : 'keycnt.start', $late ? 'warn' : 'ok', 1, ['kw' => $late]);
            }
            // density: only a warning against overdoing it, and only for a single keyword
            if ($s->on('checks_density') && !$multi && $total > 0) {
                if (isset($found[$kws[0]])) {
                    $d = round(100 * $found[$kws[0]] / $total, 2);
                    $r->add('keyword', $d > $s->int('density_max') ? 'density.high' : 'density.ok', $d > $s->int('density_max') ? 'warn' : 'ok', 1, ['density' => $d, 'max' => $s->int('density_max')]);
                }
            }
        }
        if ($s->on('checks_images') && $p->images) {
            foreach (['alt' => 'alt', 'title' => 'title', 'src' => 'src'] as $field => $key) {
                $hit = false;
                foreach ($p->images as $img) {
                    foreach ($kws as $kw) {
                        if (Text::contains((string) $img[$field], $kw)) {
                            $hit = true;
                            break 2;
                        }
                    }
                }
                $r->add('keyword', 'keyimg.' . $key . ($hit ? '.ok' : '.nok'), $hit ? 'ok' : 'warn', 'alt' === $key ? 1 : 0);
            }
        }
        if (null !== $c->keywordUsedElsewhere) {
            $r->add('keyword', 0 === $c->keywordUsedElsewhere ? 'keyunique.ok' : 'keyunique.nok', 0 === $c->keywordUsedElsewhere ? 'ok' : 'warn', 1, ['count' => $c->keywordUsedElsewhere]);
        }
    }

    /**
     * @param list<string> $kws
     * @param int          $early position (in words) from which a keyword counts as late; 0 = not tested
     */
    private function where(Report $r, string $id, array $kws, string $text, int $early, int $weight): void
    {
        $missing = [];
        $late = [];
        $words = Text::words($text);
        foreach ($kws as $kw) {
            if (!Text::contains($text, $kw)) {
                $missing[] = $kw;
            } elseif ($early > 0) {
                $pos = null;
                foreach ($words as $i => $w) {
                    if (Text::contains($w, $kw)) {
                        $pos = $i;
                        break;
                    }
                }
                if (null !== $pos && $pos >= $early && 'keytitle' === $id) {
                    $late[] = $kw;
                }
            }
        }
        $r->add('keyword', $id . ($missing ? '.nok' : '.ok'), $missing ? 'warn' : 'ok', $weight, ['kw' => $missing]);
        if (!$missing && $late) {
            $r->add('keyword', $id . '.late', 'info', 0, ['kw' => $late]);
        }
    }
}
