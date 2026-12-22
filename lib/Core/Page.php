<?php

namespace IcemanFx\Seocheckup\Core;

use DOMDocument;
use DOMElement;
use DOMXPath;

/** The parts of a delivered HTML page that the checks need, read with a real HTML parser. */
final class Page
{
    public string $lang = '';
    public string $title = '';
    public string $description = '';
    public string $viewport = '';
    public string $canonical = '';
    public string $robots = '';
    /** @var array<string, string> og:* by name without prefix */
    public array $og = [];
    /** @var list<array{lang: string, url: string}> */
    public array $hreflang = [];
    public int $jsonLd = 0;
    public int $jsonLdInvalid = 0;
    /** @var list<array{level: int, text: string}> */
    public array $headings = [];
    /** @var list<array{src: string, alt: ?string, title: string, width: bool, height: bool, lazy: bool}> */
    public array $images = [];
    /** @var list<array{href: string, text: string, rel: string}> */
    public array $links = [];
    /** @var list<string> */
    public array $bolds = [];
    /** Visible text of the content area (script, style and optionally header, footer and navigation removed). */
    public string $text = '';
    /** Visible text without H1. */
    public string $textWithoutH1 = '';
    public bool $hasHtml = false;

    public static function fromHtml(string $html, bool $dropHeader = false, bool $dropFooter = false, bool $dropNav = false): self
    {
        $page = new self();
        $html = trim($html);
        if ('' === $html) {
            return $page;
        }
        $previous = libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        $dom->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NOWARNING | LIBXML_NOERROR | LIBXML_NONET | LIBXML_COMPACT);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $xp = new DOMXPath($dom);
        $page->hasHtml = $xp->query('//body')->length > 0 || $xp->query('//head')->length > 0;

        $root = $xp->query('/html')->item(0);
        $page->lang = $root instanceof DOMElement ? trim($root->getAttribute('lang')) : '';
        $page->title = Text::squash(html_entity_decode((string) ($xp->query('//head/title')->item(0)->textContent ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        foreach ($xp->query('//head/meta | //head/link | //body/meta | //body/link') as $node) {
            /** @var DOMElement $node */
            $name = strtolower($node->getAttribute('name'));
            $property = strtolower($node->getAttribute('property'));
            $content = Text::squash($node->getAttribute('content'));
            if ('description' === $name) {
                $page->description = $page->description ?: $content;
            } elseif ('viewport' === $name) {
                $page->viewport = $content;
            } elseif ('robots' === $name || 'googlebot' === $name) {
                $page->robots = trim($page->robots . ',' . strtolower($content), ',');
            } elseif (0 === strncmp($property, 'og:', 3)) {
                $page->og[substr($property, 3)] ??= $content;
            }
            if ('link' === strtolower($node->nodeName)) {
                $rel = strtolower($node->getAttribute('rel'));
                if ('canonical' === $rel) {
                    $page->canonical = trim($node->getAttribute('href'));
                } elseif ('alternate' === $rel && '' !== $node->getAttribute('hreflang')) {
                    $page->hreflang[] = ['lang' => strtolower($node->getAttribute('hreflang')), 'url' => trim($node->getAttribute('href'))];
                }
            }
        }

        foreach ($xp->query('//script[@type="application/ld+json"]') as $node) {
            json_decode($node->textContent);
            JSON_ERROR_NONE === json_last_error() ? ++$page->jsonLd : ++$page->jsonLdInvalid;
        }

        // content area: drop everything that is not visible text of the page
        $body = $xp->query('//body')->item(0);
        if (!$body instanceof DOMElement) {
            return $page;
        }
        $drop = ['script', 'style', 'noscript', 'template', 'svg', 'iframe'];
        $dropHeader && $drop[] = 'header';
        $dropFooter && $drop[] = 'footer';
        $dropNav && $drop[] = 'nav';
        foreach ($drop as $tag) {
            $nodes = [];
            foreach ($xp->query('//body//' . $tag) as $node) {
                $nodes[] = $node;
            }
            foreach ($nodes as $node) {
                if ($node->parentNode) {
                    $node->parentNode->removeChild($node);
                }
            }
        }

        foreach ($xp->query('//body//h1 | //body//h2 | //body//h3 | //body//h4 | //body//h5 | //body//h6') as $node) {
            $page->headings[] = ['level' => (int) substr($node->nodeName, 1), 'text' => Text::squash($node->textContent)];
        }
        foreach ($xp->query('//body//img') as $node) {
            /** @var DOMElement $node */
            $page->images[] = [
                'src' => trim($node->getAttribute('src') ?: $node->getAttribute('data-src')),
                'alt' => $node->hasAttribute('alt') ? Text::squash($node->getAttribute('alt')) : null,
                'title' => Text::squash($node->getAttribute('title')),
                'width' => '' !== $node->getAttribute('width'),
                'height' => '' !== $node->getAttribute('height'),
                'lazy' => 'lazy' === strtolower($node->getAttribute('loading')),
            ];
        }
        foreach ($xp->query('//body//a[@href]') as $node) {
            /** @var DOMElement $node */
            $text = Text::squash($node->textContent);
            if ('' === $text) {
                $img = $node->getElementsByTagName('img')->item(0);
                $text = $img instanceof DOMElement ? Text::squash($img->getAttribute('alt')) : '';
            }
            $page->links[] = ['href' => trim($node->getAttribute('href')), 'text' => $text, 'rel' => strtolower($node->getAttribute('rel'))];
        }
        foreach ($xp->query('//body//b | //body//strong') as $node) {
            $page->bolds[] = Text::squash($node->textContent);
        }

        $page->text = self::visibleText($body);
        foreach ($xp->query('//body//h1') as $node) {
            if ($node->parentNode) {
                $node->parentNode->removeChild($node);
            }
        }
        $page->textWithoutH1 = self::visibleText($body);

        return $page;
    }

    private static function visibleText(DOMElement $node): string
    {
        // block borders become spaces so that words of neighbouring elements do not stick together
        $text = '';
        foreach ($node->childNodes as $child) {
            if ($child instanceof DOMElement) {
                $text .= ' ' . self::visibleText($child) . ' ';
            } else {
                $text .= $child->textContent;
            }
        }

        return Text::squash($text);
    }
}
