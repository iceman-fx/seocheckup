<?php

namespace IcemanFx\Seocheckup\Core\Check;

use IcemanFx\Seocheckup\Core\Context;
use IcemanFx\Seocheckup\Core\Report;

/** Indexing, canonical, language and structured data: errors here cost more than any wording problem. */
final class Technical implements Check
{
    /** @var string response header "X-Robots-Tag" */
    public string $xRobots = '';

    public function run(Context $c, Report $r): void
    {
        if (!$c->settings->on('checks_technical')) {
            return;
        }
        $p = $c->page;

        $robots = strtolower($p->robots . ',' . $this->xRobots);
        $noindex = false !== strpos($robots, 'noindex') || false !== strpos($robots, 'none');
        $nofollow = false !== strpos($robots, 'nofollow');
        $r->add('tech', $noindex ? 'robots.noindex' : 'robots.ok', $noindex ? 'error' : 'ok', 3);
        $nofollow && $r->add('tech', 'robots.nofollow', 'warn', 1);

        if ('' === $p->canonical) {
            $r->add('tech', 'canonical.missing', 'info');
        } else {
            $same = $this->sameUrl($p->canonical, $c->url);
            $r->add('tech', $same ? 'canonical.ok' : 'canonical.other', $same ? 'ok' : 'warn', 1, ['url' => $p->canonical]);
        }

        if ('' === $p->lang) {
            $r->add('tech', 'lang.missing', 'warn', 1);
        } else {
            $r->add('tech', 'lang.ok', 'ok', 1, ['lang' => $p->lang]);
        }
        if ($p->hreflang) {
            $r->add('tech', 'hreflang.ok', 'ok', 0, ['langs' => array_values(array_unique(array_column($p->hreflang, 'lang')))]);
        }
        $r->add('tech', '' === $p->viewport ? 'viewport.missing' : 'viewport.ok', '' === $p->viewport ? 'warn' : 'ok', 1);
        if ($p->jsonLdInvalid) {
            $r->add('tech', 'jsonld.invalid', 'warn', 1, ['count' => $p->jsonLdInvalid]);
        } elseif ($p->jsonLd) {
            $r->add('tech', 'jsonld.ok', 'ok', 0, ['count' => $p->jsonLd]);
        } else {
            $r->add('tech', 'jsonld.none', 'info');
        }
    }

    private function sameUrl(string $a, string $b): bool
    {
        $norm = static function (string $u): string {
            $u = strtolower(preg_replace('~^https?://(www\.)?~i', '', trim($u)));

            return rtrim($u, '/');
        };

        return '' === $b || $norm($a) === $norm($b);
    }
}
