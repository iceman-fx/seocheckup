<?php

namespace IcemanFx\Seocheckup\Core;

/** Thresholds and switches; the keys are those of the addon configuration of version 1.x. */
final class Settings
{
    /** @var array<string, mixed> */
    private array $v;

    /** @param array<string, mixed> $config */
    public function __construct(array $config = [])
    {
        $d = [
            'title_min' => 50, 'title_words' => 6, 'title_maxpx' => 600,
            'desc_min' => 130, 'desc_words' => 12, 'desc_maxpx' => 600, 'desc_lines' => 2,
            'content_words' => 300, 'density_max' => 4, 'url_max' => 55, 'url_depths' => 3, 'links' => 3,
            'wdf_countwords' => 20, 'wdf_skipshortwords' => false, 'wdf_stopwords' => '',
        ];
        foreach ($d as $key => $default) {
            $raw = $config['be_seo_' . $key] ?? $config[$key] ?? null;
            $d[$key] = null === $raw || '' === $raw ? $default : (is_bool($default) ? ('checked' === $raw || true === $raw) : (is_int($default) ? (int) $raw : $raw));
        }
        $selection = 'checked' === ($config['be_seo_checks_selection'] ?? '');
        foreach (['titledesc', 'opengraph', 'url', 'header', 'content', 'links', 'images', 'density', 'wdf', 'flesch'] as $group) {
            $d['checks_' . $group] = !$selection || 'checked' === ($config['be_seo_checks_' . $group] ?? '');
        }
        // groups added in 1.8: switched on when the old configuration does not know them yet (bold belonged to "content")
        $d['checks_technical'] = !$selection || 'checked' === ($config['be_seo_checks_technical'] ?? 'checked');
        $d['checks_bolds'] = !$selection || 'checked' === ($config['be_seo_checks_bolds'] ?? ($config['be_seo_checks_content'] ?? ''));
        foreach (['header', 'footer', 'nav'] as $part) {
            $d['remove_' . $part] = 'checked' === ($config['be_seo_removeblock_' . $part] ?? '');
        }
        $this->v = $d;
    }

    /** @return mixed */
    public function get(string $key)
    {
        return $this->v[$key] ?? null;
    }

    public function int(string $key): int
    {
        return (int) ($this->v[$key] ?? 0);
    }

    public function on(string $key): bool
    {
        return !empty($this->v[$key]);
    }
}
