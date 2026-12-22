<?php

namespace IcemanFx\Seocheckup\Core;

/** Everything a check may look at. */
final class Context
{
    public Page $page;
    public Settings $settings;
    public string $url = '';
    public string $host = '';
    public string $keyword = '';
    /** @var list<string> */
    public array $keywords = [];
    public string $langCode = 'de';
    /** Number of other articles with the same focus keyword (null = unknown). */
    public ?int $keywordUsedElsewhere = null;
    /** Values of the page itself that came with the request (yRewrite fallback for title/description). */
    public string $fallbackTitle = '';
    public string $fallbackDescription = '';

    public function __construct(Page $page, Settings $settings)
    {
        $this->page = $page;
        $this->settings = $settings;
    }

    public function title(): string
    {
        return '' !== $this->page->title ? $this->page->title : $this->fallbackTitle;
    }

    public function description(): string
    {
        return '' !== $this->page->description ? $this->page->description : $this->fallbackDescription;
    }
}
