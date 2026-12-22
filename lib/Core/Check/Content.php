<?php

namespace IcemanFx\Seocheckup\Core\Check;

use IcemanFx\Seocheckup\Core\Context;
use IcemanFx\Seocheckup\Core\Report;
use IcemanFx\Seocheckup\Core\Text;

/** Amount of text, the words of title and H1 in it, and emphasised text (bold/strong). */
final class Content implements Check
{
    public function run(Context $c, Report $r): void
    {
        $s = $c->settings;
        $p = $c->page;
        $words = Text::wordCount($p->text);
        $r->meta['words'] = $words;

        if ($s->on('checks_content')) {
            $min = $s->int('content_words');
            $r->add('content', $words >= $min ? 'content.ok' : 'content.short', $words >= $min ? 'ok' : 'warn', 1, ['words' => $words, 'min' => $min]);

            $own = array_unique(array_filter(Text::words($c->title()), static fn (string $w): bool => mb_strlen($w) > 3));
            $missing = array_values(array_filter($own, static fn (string $w): bool => !Text::contains($p->text, $w)));
            if ($own) {
                $r->add('content', $missing ? 'content.titlewords.nok' : 'content.titlewords.ok', $missing ? 'warn' : 'ok', 1, ['missing' => array_slice($missing, 0, 8)]);
            }
            $h1 = $p->headings ? array_values(array_filter($p->headings, static fn (array $x): bool => 1 === $x['level'])) : [];
            if ($h1) {
                $own = array_unique(array_filter(Text::words($h1[0]['text']), static fn (string $w): bool => mb_strlen($w) > 3));
                $missing = array_values(array_filter($own, static fn (string $w): bool => !Text::contains($p->textWithoutH1, $w)));
                if ($own) {
                    $r->add('content', $missing ? 'content.h1words.nok' : 'content.h1words.ok', $missing ? 'warn' : 'ok', 1, ['missing' => array_slice($missing, 0, 8)]);
                }
            }
        }

        if ($s->on('checks_bolds')) {
            $n = count($p->bolds);
            $empty = count(array_filter($p->bolds, static fn (string $b): bool => '' === $b));
            $long = count(array_filter($p->bolds, static fn (string $b): bool => Text::length($b) > 70));
            if (0 === $n) {
                $r->add('content', 'bold.none', 'info');
            } else {
                $r->add('content', $n > 15 ? 'bold.many' : 'bold.ok', $n > 15 ? 'warn' : 'ok', 0, ['count' => $n]);
                $empty && $r->add('content', 'bold.empty', 'warn', 0, ['count' => $empty]);
                $long && $r->add('content', 'bold.long', 'warn', 0, ['count' => $long]);
            }
        }
    }
}
