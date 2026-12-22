<?php

namespace IcemanFx\Seocheckup\Core\Check;

use IcemanFx\Seocheckup\Core\Context;
use IcemanFx\Seocheckup\Core\Report;
use IcemanFx\Seocheckup\Core\Text;

/** Length and depth of the URL path: no ranking factor, therefore only a hint. */
final class Url implements Check
{
    public function run(Context $c, Report $r): void
    {
        $s = $c->settings;
        if (!$s->on('checks_url') || '' === $c->url) {
            return;
        }
        $path = trim((string) parse_url($c->url, PHP_URL_PATH), '/');
        $len = Text::length($path);
        $depth = '' === $path ? 0 : substr_count($path, '/') + 1;
        $r->meta['path'] = $path;
        $r->add('url', $len > $s->int('url_max') ? 'url.long' : 'url.ok', $len > $s->int('url_max') ? 'warn' : 'ok', 0, ['len' => $len, 'max' => $s->int('url_max')]);
        $r->add('url', $depth > $s->int('url_depths') ? 'url.deep' : 'url.depth_ok', $depth > $s->int('url_depths') ? 'warn' : 'ok', 0, ['depth' => $depth, 'max' => $s->int('url_depths')]);
    }
}
