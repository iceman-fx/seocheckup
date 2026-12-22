<?php

namespace IcemanFx\Seocheckup\Core\Check;

use IcemanFx\Seocheckup\Core\Context;
use IcemanFx\Seocheckup\Core\Report;

final class Images implements Check
{
    public function run(Context $c, Report $r): void
    {
        if (!$c->settings->on('checks_images')) {
            return;
        }
        $imgs = $c->page->images;
        $r->meta['images'] = count($imgs);
        if (!$imgs) {
            $r->add('image', 'img.none', 'warn', 1);

            return;
        }
        $r->add('image', 'img.ok', 'ok', 1, ['count' => count($imgs)]);
        $noAlt = count(array_filter($imgs, static fn (array $i): bool => null === $i['alt'] || '' === $i['alt']));
        // an empty alt on purpose marks decoration and is fine, a missing attribute is not
        $missingAlt = count(array_filter($imgs, static fn (array $i): bool => null === $i['alt']));
        $r->add('image', $missingAlt ? 'img.alt.nok' : 'img.alt.ok', $missingAlt ? 'warn' : 'ok', 2, ['count' => $missingAlt, 'empty' => $noAlt - $missingAlt]);
        $noSize = count(array_filter($imgs, static fn (array $i): bool => !$i['width'] || !$i['height']));
        if ($noSize) {
            $r->add('image', 'img.size.nok', 'warn', 0, ['count' => $noSize]);
        }
        $lazy = count(array_filter($imgs, static fn (array $i): bool => $i['lazy']));
        if (count($imgs) > 4 && 0 === $lazy) {
            $r->add('image', 'img.lazy.none', 'info');
        }
    }
}
