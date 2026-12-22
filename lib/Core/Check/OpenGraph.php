<?php

namespace IcemanFx\Seocheckup\Core\Check;

use IcemanFx\Seocheckup\Core\Context;
use IcemanFx\Seocheckup\Core\Report;

/** OpenGraph is optional for ranking: only pages that use it are checked, and a missing image is the main hint. */
final class OpenGraph implements Check
{
    public function run(Context $c, Report $r): void
    {
        if (!$c->settings->on('checks_opengraph') || !$c->page->og) {
            return;
        }
        foreach (['title', 'description', 'url', 'image'] as $key) {
            $has = '' !== ($c->page->og[$key] ?? '');
            $r->add('og', 'og.' . $key . ($has ? '.ok' : '.missing'), $has ? 'ok' : 'warn', 'image' === $key ? 1 : 1);
        }
    }
}
