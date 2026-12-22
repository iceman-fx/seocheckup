<?php

namespace IcemanFx\Seocheckup;

use IcemanFx\Seocheckup\Core\Analyzer;
use IcemanFx\Seocheckup\Core\Context;
use IcemanFx\Seocheckup\Core\Page;
use IcemanFx\Seocheckup\Core\Report;
use IcemanFx\Seocheckup\Core\Settings;
use IcemanFx\Seocheckup\Core\Text;
use Redaxo\Core\Core;
use Redaxo\Core\Filesystem\Url;
use Redaxo\Core\Language\Language;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Throwable;

/**
 * Eine Prüfung eines Artikels: erst die Schutzmaßnahmen, dann Abruf, Auswertung und Speicherung.
 *
 * Die Schutzmaßnahmen halten den Server am Leben: nur ein Abruf gleichzeitig, eine Pause je Artikel, ein Zeitlimit
 * und eine Pause nach Fehlern. Eine Anfrage aus dem Browser nennt nie die Adresse, die abgerufen wird.
 */
final class Service
{
    private const int FETCH_TIMEOUT = 8;
    private const int MAX_BODY = 2000000;

    /** @var resource|null */
    private static $lock;

    /** @return array<string, mixed> */
    public static function config(): array
    {
        $config = SeocheckupAddon::instance()->getConfig('config');

        return is_array($config) ? $config : [];
    }

    /**
     * @return array<string, mixed> Antwort als JSON: ok, report|null, cached, stale, state, message
     */
    public static function check(int $id, int $clang, ?string $keyword, bool $force, bool $live): array
    {
        if (null !== $keyword) {
            // Länge und Leerraum wie beim Speichern, damit die Analyse nie mit einem übergroßen Wert arbeitet
            $keyword = mb_substr(trim((string) preg_replace('/\s+/u', ' ', $keyword)), 0, 255);
        }
        $row = Store::find($id, $clang);
        if (null === $row) {
            return ['ok' => false, 'message' => 'Eintrag nicht gefunden'];
        }
        $keywordChanged = null !== $keyword && trim($keyword) !== trim($row['keyword']);
        if ($keywordChanged) {
            Store::saveKeyword($id, $clang, $keyword);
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

        $addon = SeocheckupAddon::instance();
        $runtime = $addon->getConfig('runtime');
        $runtime = is_array($runtime) ? $runtime : [];
        $until = (int) ($runtime['fail_until'] ?? 0);
        if ($until > time()) {
            return ['ok' => true, 'report' => $stored, 'stale' => $stale, 'cached' => true, 'state' => 'backoff', 'minutes' => (int) ceil(($until - time()) / 60), 'keyword' => $row['keyword']];
        }
        if (!self::lock()) {
            return ['ok' => true, 'report' => $stored, 'stale' => $stale, 'cached' => true, 'state' => 'busy', 'keyword' => $row['keyword']];
        }

        try {
            $report = self::run($row, $config);
        } catch (Throwable) {
            // ein unerwarteter Fehler (z.B. eine Seite, die sich nicht auswerten lässt) hinterlässt kein halbes Ergebnis: er zählt wie ein fehlgeschlagener Abruf
            $report = new Report();
            $report->state['error'] = 'Auswertung fehlgeschlagen';
            $report->time = time();
        }
        $failed = isset($report->state['error']);
        // nach wiederholten Fehlern bleibt der Server eine Weile in Ruhe: 2, 5, dann 10 Minuten
        $count = $failed ? (int) ($runtime['fail_count'] ?? 0) + 1 : 0;
        $wait = [1 => 120, 2 => 300];
        if ($failed || !empty($runtime['fail_count'])) {
            $addon->setConfig('runtime', ['fail_count' => $count, 'fail_until' => $failed ? time() + ($wait[$count] ?? 600) : 0]);
        }
        if (!$failed) {
            $report->prev = null !== $stored ? (int) $stored['score'] : null;
            Store::saveReport($row, $report);
        }

        return ['ok' => true, 'report' => $report->toArray(), 'stale' => false, 'cached' => false, 'keyword' => $row['keyword']];
    }

    /** @param array<string, mixed> $row @param array<string, mixed> $config */
    private static function run(array $row, array $config): Report
    {
        $start = microtime(true);
        $report = new Report();
        $settings = new Settings($config);
        [$url, $host] = self::address($row);
        $html = '';
        $xRobots = '';

        try {
            $client = Core::getHttpClient();
            $response = $client->request('GET', $url, ['timeout' => self::FETCH_TIMEOUT, 'max_duration' => self::FETCH_TIMEOUT * 2, 'max_redirects' => 0, 'headers' => ['User-Agent' => 'REDAXO SEO-CheckUp', 'Accept' => 'text/html']]);
            $code = $response->getStatusCode();
            $xRobots = implode(', ', $response->getHeaders(false)['x-robots-tag'] ?? []);
            if ($code >= 200 && $code < 300) {
                foreach ($client->stream($response) as $chunk) {
                    $html .= $chunk->getContent();
                    if (strlen($html) > self::MAX_BODY) {
                        $response->cancel();
                        break;
                    }
                }
            } elseif ($code >= 300 && $code < 400) {
                $report->state['redirect'] = $code;
            } elseif (404 === $code) {
                $report->state['notfound'] = true;
            } else {
                $report->state['error'] = 'HTTP ' . $code;
            }
        } catch (ExceptionInterface $e) {
            $report->state['error'] = $e->getMessage();
        }
        $report->meta['fetch'] = ['ms' => (int) round((microtime(true) - $start) * 1000), 'bytes' => strlen($html), 'url' => $url];
        if ($report->state) {
            $report->time = time();

            return $report;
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
        $context->keyword = Text::squash($row['keyword']);
        $context->keywords = Text::keywords($context->keyword);
        $context->langCode = Language::get($row['clang'])?->code ?? 'de';
        $context->fallbackTitle = '';
        $context->fallbackDescription = '';
        $context->keywordUsedElsewhere = $context->keywords ? Store::keywordUsedElsewhere($row) : null;

        $report = Analyzer::run($context, Store::stopwords($config), $xRobots);
        $report->meta['fetch'] = ['ms' => (int) round((microtime(true) - $start) * 1000), 'bytes' => strlen($html), 'url' => $url];
        if (1 !== $row['status']) {
            $report->state['offline'] = true;
        }

        return $report;
    }

    /**
     * Die Adresse der Seite. Der Host kommt aus der Einstellung (Basis-Adresse) von REDAXO, nie aus der Anfrage des Browsers.
     *
     * @param array<string, mixed> $row @return array{0: string, 1: string}
     */
    public static function address(array $row): array
    {
        $base = Url::absoluteBase();
        $url = Url::article($row['id'], $row['clang']);
        if (!preg_match('~^https?://~i', $url)) {
            if (str_starts_with($url, '/')) {
                $parts = parse_url($base);
                $url = ($parts['scheme'] ?? 'https') . '://' . ($parts['host'] ?? '') . (isset($parts['port']) ? ':' . $parts['port'] : '') . $url;
            } else {
                $url = $base . ltrim((string) preg_replace('~^(\.\./|\./)+~', '', $url), '/');
            }
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        // Schutz: Adressen des Link-Local-Bereichs (u.a. Cloud-Metadaten) werden nie abgerufen
        if ('' === $host || str_starts_with($host, '169.254.') || str_starts_with($host, '[fe80') || str_ends_with($host, '.internal')) {
            throw new \RuntimeException('Adresse nicht zulässig');
        }

        return [$url, $host];
    }

    /** Ein Abruf gleichzeitig für den ganzen Server; die Sperre endet mit der Anfrage. */
    private static function lock(): bool
    {
        $file = SeocheckupAddon::instance()->getCachePath('run.lock');
        if (!is_dir(dirname($file))) {
            @mkdir(dirname($file), 0775, true);
        }
        $handle = @fopen($file, 'c');
        if (false === $handle || !flock($handle, LOCK_EX | LOCK_NB)) {
            return false;
        }
        self::$lock = $handle;

        return true;
    }
}
