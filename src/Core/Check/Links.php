<?php

namespace IcemanFx\Seocheckup\Core\Check;

use IcemanFx\Seocheckup\Core\Context;
use IcemanFx\Seocheckup\Core\Report;
use IcemanFx\Seocheckup\Core\Text;

final class Links implements Check
{
    private const BAD_TEXTS = ['hier', 'hier klicken', 'klicken sie hier', 'mehr', 'mehr lesen', 'weiterlesen', 'mehr erfahren', 'click here', 'here', 'read more', 'more', 'link'];

    public function run(Context $c, Report $r): void
    {
        if (!$c->settings->on('checks_links')) {
            return;
        }
        $int = $ext = $empty = $bad = 0;
        foreach ($c->page->links as $l) {
            $href = $l['href'];
            if ('' === $href || '#' === $href[0] || 1 === preg_match('~^(javascript:|mailto:|tel:|sms:|data:)~i', $href)) {
                continue;
            }
            $host = 1 === preg_match('~^(?:https?:)?//([^/:?#]+)~i', $href, $m) ? strtolower($m[1]) : '';
            if ('' === $host || $host === $c->host || 'www.' . $host === $c->host || $host === 'www.' . $c->host) {
                ++$int;
            } else {
                ++$ext;
            }
            if ('' === $l['text']) {
                ++$empty;
            } elseif (in_array(Text::fold(rtrim($l['text'], " .!»…")), self::BAD_TEXTS, true)) {
                ++$bad;
            }
        }
        $r->meta['links'] = ['int' => $int, 'ext' => $ext];
        $min = $c->settings->int('links');
        if (0 === $int + $ext) {
            $r->add('link', 'link.none', 'warn', 1);
        } elseif ($int < $min) {
            $r->add('link', 'link.int.nok', 'warn', 1, ['int' => $int, 'ext' => $ext, 'min' => $min]);
        } else {
            $r->add('link', 'link.ok', 'ok', 1, ['int' => $int, 'ext' => $ext]);
        }
        $empty && $r->add('link', 'link.empty', 'warn', 0, ['count' => $empty]);
        $bad && $r->add('link', 'link.badtext', 'warn', 0, ['count' => $bad]);
    }
}
