<?php

namespace IcemanFx\Seocheckup\Rex5;

use IcemanFx\Seocheckup\Core\Analyzer;
use IcemanFx\Seocheckup\Core\Context;
use IcemanFx\Seocheckup\Core\Page;
use IcemanFx\Seocheckup\Core\Report;
use IcemanFx\Seocheckup\Core\Settings;
use IcemanFx\Seocheckup\Core\Text;
use rex;
use rex_addon;
use rex_clang;
use rex_config;
use rex_path;
use rex_socket;
use rex_socket_exception;
use rex_sql;
use rex_yrewrite;

/**
 * One check of one article (or URL of the URL addon): protections first, then fetch, analysis and storage.
 *
 * The protections keep the server alive: only one fetch at a time, a pause per article, a time limit,
 * and a break after failures. A request from the browser never names the address that is fetched.
 */
final class Service
{
    public const ADDON = 'seocheckup';
    private const FETCH_TIMEOUT = 8;
    private const MAX_BODY = 2000000;

    /** @var resource|null */
    private static $lock;

    public static function addon(): rex_addon
    {
        return rex_addon::get(self::ADDON);
    }

    /** @return array<string, mixed> */
    public static function config(): array
    {
        $config = self::addon()->getConfig('config');

        return is_array($config) ? $config : [];
    }

    /**
     * @return array<string, mixed> JSON-able answer: ok, report|null, cached, stale, busy, message
     */
    public static function check(string $type, int $id, int $clang, ?string $keyword, bool $force, bool $live): array
    {
        $row = Store::find($type, $id, $clang);
        if (null === $row) {
            return ['ok' => false, 'message' => 'Eintrag nicht gefunden'];
        }
        $keywordChanged = null !== $keyword && trim($keyword) !== trim((string) $row['keyword']);
        if ($keywordChanged) {
            Store::saveKeyword($type, $id, $clang, $keyword);
            $row['keyword'] = $keyword;
        }
        $stored = Store::report($row);
        $stale = null !== $stored && Store::isStale($row, $stored);
        $answer = ['ok' => true, 'report' => $stored, 'stale' => $stale, 'cached' => true, 'keyword' => $row['keyword']];

        if (!$live) {
            return $answer;
        }

        $config = self::config();
        $pause = max(3, (int) ($config['be_seo_min_pause'] ?? 20));
        if (null !== $stored && time() - (int) $stored['ts'] < ($force ? 3 : $pause) && !$stale && !$keywordChanged) {
            return $answer;
        }

        $runtime = rex_config::get(self::ADDON, 'runtime', []);
        $until = (int) ($runtime['fail_until'] ?? 0);
        if ($until > time()) {
            return ['ok' => true, 'report' => $stored, 'stale' => $stale, 'cached' => true, 'state' => 'backoff', 'minutes' => (int) ceil(($until - time()) / 60), 'keyword' => $row['keyword']];
        }
        if (!self::lock()) {
            return ['ok' => true, 'report' => $stored, 'stale' => $stale, 'cached' => true, 'state' => 'busy', 'keyword' => $row['keyword']];
        }

        try {
            $report = self::run($row, $config, $stored);
        } catch (\Throwable $e) {
            // an unexpected error (e.g. a page that cannot be parsed) must not leave a half result: handled like a failed fetch
            $report = new Report();
            $report->state['error'] = 'Auswertung fehlgeschlagen';
            $report->time = time();
        }
        $failed = isset($report->state['error']);
        // after repeated failures the server is left alone for a while: 2, 5, then 10 minutes
        $count = $failed ? (int) ($runtime['fail_count'] ?? 0) + 1 : 0;
        $wait = [1 => 120, 2 => 300];
        if ($failed || !empty($runtime['fail_count'])) {
            rex_config::set(self::ADDON, 'runtime', ['fail_count' => $count, 'fail_until' => $failed ? time() + ($wait[$count] ?? 600) : 0]);
        }
        if (!$failed) {
            $report->prev = null !== $stored ? (int) $stored['score'] : null;
            Store::saveReport($row, $report);
        }

        return ['ok' => true, 'report' => $report->toArray(), 'stale' => false, 'cached' => false, 'keyword' => $row['keyword']];
    }

    /** @param array<string, mixed> $row @param array<string, mixed>|null $stored */
    private static function run(array $row, array $config, ?array $stored): Report
    {
        $start = microtime(true);
        $report = new Report();
        $settings = new Settings($config);
        [$url, $host, $fallback] = self::address($row);
        $html = '';
        $xRobots = '';

        try {
            $socket = rex_socket::factoryUrl($url);
            $socket->setTimeout(self::FETCH_TIMEOUT);
            $socket->followRedirects(0);
            $response = $socket->doGet();
            $code = (int) $response->getStatusCode();
            $xRobots = (string) $response->getHeader('X-Robots-Tag');
            if ($response->isOk()) {
                $html = (string) $response->getBody(self::MAX_BODY);
            } elseif ($code >= 300 && $code < 400) {
                $report->state['redirect'] = $code;
            } elseif (404 === $code) {
                $report->state['notfound'] = true;
            } else {
                $report->state['error'] = 'HTTP ' . $code;
            }
        } catch (rex_socket_exception $e) {
            $report->state['error'] = $e->getMessage();
        }
        $report->meta['fetch'] = ['ms' => (int) round((microtime(true) - $start) * 1000), 'bytes' => strlen($html), 'url' => $url];
        if ($report->state) {
            $report->time = time();

            return $report;
        }

        if (rex_addon::get('hyphenator')->isAvailable() && 'checked' === ($config['be_seo_hyphenator'] ?? '')) {
            $hyphen = rex_addon::get('hyphenator')->getConfig('hyphen') ?: '&shy;';
            $html = str_replace([$hyphen, "\xc2\xad"], '', $html);
        }

        $page = Page::fromHtml($html, 'checked' === ($config['be_seo_removeblock_header'] ?? ''), 'checked' === ($config['be_seo_removeblock_footer'] ?? ''), 'checked' === ($config['be_seo_removeblock_nav'] ?? ''));
        if (!$page->hasHtml) {
            $report->state['empty'] = true;
            $report->time = time();

            return $report;
        }
        $context = new Context($page, $settings);
        $context->url = $url;
        $context->host = $host;
        $context->keyword = Text::squash((string) $row['keyword']);
        $context->keywords = Text::keywords($context->keyword);
        $context->langCode = 'article' === $row['type'] && rex_clang::exists($row['clang']) ? (string) rex_clang::get($row['clang'])->getCode() : 'de';
        $context->fallbackTitle = $fallback['title'];
        $context->fallbackDescription = $fallback['desc'];
        $context->keywordUsedElsewhere = $context->keywords ? Store::keywordUsedElsewhere($row) : null;

        $report = Analyzer::run($context, Store::stopwords($config), $xRobots);
        $report->meta['fetch'] = ['ms' => (int) round((microtime(true) - $start) * 1000), 'bytes' => strlen($html), 'url' => $url];
        if ('article' === $row['type'] && !Store::isOnline($row['id'], $row['clang'])) {
            $report->state['offline'] = true;
        }

        return $report;
    }

    /** @param array<string, mixed> $row @return array{0: string, 1: string, 2: array{title: string, desc: string}} */
    public static function address(array $row): array
    {
        // the host comes from the system setting of REDAXO, never from the request (Host header): only pages of this website are fetched
        $server = parse_url((string) rex::getServer());
        $scheme = isset($server['scheme']) ? strtolower((string) $server['scheme']) : '';
        if (in_array($scheme, ['http', 'https'], true) && !empty($server['host'])) {
            $prot = $scheme . '://';
            $hostName = $server['host'] . (isset($server['port']) ? ':' . $server['port'] : '');
        } else {
            $https = (!empty($_SERVER['HTTPS']) && 'off' !== $_SERVER['HTTPS']) || 443 === (int) ($_SERVER['SERVER_PORT'] ?? 0);
            $prot = $https ? 'https://' : 'http://';
            $hostName = (string) ($_SERVER['SERVER_NAME'] ?? '');
        }
        $fallback = ['title' => '', 'desc' => ''];

        if ('url' === $row['type']) {
            $prot = rex_addon::get('yrewrite')->isAvailable() && rex_yrewrite::isHttps() ? 'https://' : $prot;
            $path = (string) $row['url'];
            $url = $prot . $hostName . '/' . preg_replace('~^/+~', '', $path);
        } else {
            $url = $prot . $hostName . '/' . ltrim((string) preg_replace('~^\.\./~', '/', rex_getUrl($row['id'], $row['clang'])), '/');
            if (rex_addon::get('yrewrite')->isAvailable()) {
                $seo = new \rex_yrewrite_seo($row['id'], $row['clang']);
                $fallback = ['title' => (string) $seo->getTitle(), 'desc' => (string) $seo->getDescription()];
                $url = rex_yrewrite::getFullUrlByArticleId($row['id'], $row['clang']);
            }
        }
        // a domain without a host name (yRewrite "default") delivers a path only: complete it with the host of this website
        if (!preg_match('~^https?://~i', $url)) {
            $url = $prot . $hostName . '/' . ltrim($url, '/');
        }
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        return [$url, $host, $fallback];
    }

    /** One fetch at a time for the whole server; the lock is released at the end of the request. */
    private static function lock(): bool
    {
        $dir = rex_path::addonCache(self::ADDON);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $handle = @fopen($dir . 'run.lock', 'c');
        if (false === $handle || !flock($handle, LOCK_EX | LOCK_NB)) {
            return false;
        }
        self::$lock = $handle;

        return true;
    }
}
