<?php

namespace IcemanFx\Seocheckup;

use IcemanFx\Seocheckup\Core\Report;
use Redaxo\Core\Database\Sql;
use Redaxo\Core\Filesystem\File;

/**
 * Liest und schreibt Keyword und Ergebnis eines Artikels (Tabelle rex_seocheckup, je Artikel und Sprache eine Zeile).
 * Ergebnisse liegen als JSON in der Tabelle, nie als serialisiertes PHP.
 */
final class Store
{
    /** @return array{type: string, id: int, clang: int, name: string, status: int, keyword: string, data: string, ts: int, url: string, updated: string}|null */
    public static function find(int $id, int $clang): ?array
    {
        $rows = Sql::factory()->getArray(
            'SELECT t.article_id, t.language_id, t.name, t.status, a.updatedate, s.keyword, s.data, s.checked_at, s.changed_at FROM rex_article_translation t'
            . ' INNER JOIN rex_article a ON a.id = t.article_id'
            . ' LEFT JOIN ' . SeocheckupAddon::TABLE . ' s ON s.article_id = t.article_id AND s.language_id = t.language_id'
            . ' WHERE t.article_id = :id AND t.language_id = :clang',
            ['id' => $id, 'clang' => $clang],
        );
        if ([] === $rows) {
            return null;
        }

        return self::row($rows[0]);
    }

    /** @param array<string, mixed> $r @return array{type: string, id: int, clang: int, name: string, status: int, keyword: string, data: string, ts: int, url: string, updated: string} */
    public static function row(array $r): array
    {
        return [
            'type' => 'article', 'id' => (int) $r['article_id'], 'clang' => (int) $r['language_id'], 'name' => (string) $r['name'], 'status' => (int) $r['status'],
            'keyword' => (string) ($r['keyword'] ?? ''), 'data' => (string) ($r['data'] ?? ''), 'ts' => (int) ($r['checked_at'] ?? 0), 'url' => '', 'updated' => self::updated((string) ($r['updatedate'] ?? ''), (int) ($r['changed_at'] ?? 0)),
        ];
    }

    /** Das jüngere von Änderungsdatum des Artikels und gemerkter Änderung. */
    private static function updated(string $date, int $changed): string
    {
        $time = '' === $date ? false : strtotime($date);

        return $changed > (int) $time ? date('Y-m-d H:i:s', $changed) : $date;
    }

    /** Merkt eine Änderung des Artikels (Inhalt, Status, Daten), damit das Ergebnis als veraltet gilt. */
    public static function touch(int $id, int $clang): void
    {
        try {
            Sql::factory()->setQuery(
            'INSERT INTO ' . SeocheckupAddon::TABLE . ' (article_id, language_id, changed_at) VALUES (:id, :clang, :t) ON DUPLICATE KEY UPDATE changed_at = VALUES(changed_at)',
            ['id' => $id, 'clang' => $clang, 't' => time()],
            );
        } catch (\Throwable) {
            // die Merkung darf das Speichern im Editor nie verhindern
        }
    }

    /** @param array<string, mixed> $row @return array<string, mixed>|null */
    public static function report(array $row): ?array
    {
        $data = $row['data'];
        if ('' === $data || '{' !== $data[0]) {
            return null;
        }
        $report = json_decode($data, true);

        return is_array($report) && ($report['v'] ?? 0) >= 2 ? $report : null;
    }

    /** Wurde der Artikel nach der letzten Prüfung geändert? @param array<string, mixed> $row @param array<string, mixed> $report */
    public static function isStale(array $row, array $report): bool
    {
        if ('' === $row['updated']) {
            return false;
        }
        $changed = strtotime($row['updated']);

        return false !== $changed && $changed > (int) $report['ts'];
    }

    public static function saveKeyword(int $id, int $clang, string $keyword): void
    {
        $keyword = mb_substr(trim((string) preg_replace('/\s+/u', ' ', $keyword)), 0, 255);
        Sql::factory()->setQuery(
            'INSERT INTO ' . SeocheckupAddon::TABLE . ' (article_id, language_id, keyword) VALUES (:id, :clang, :k) ON DUPLICATE KEY UPDATE keyword = :k2',
            ['id' => $id, 'clang' => $clang, 'k' => $keyword, 'k2' => $keyword],
        );
    }

    /** @param array<string, mixed> $row */
    public static function saveReport(array $row, Report $report): void
    {
        $params = ['id' => $row['id'], 'clang' => $row['clang'], 'r' => $report->score(), 'd' => self::fit($report), 't' => time()];
        Sql::factory()->setQuery(
            'INSERT INTO ' . SeocheckupAddon::TABLE . ' (article_id, language_id, result, data, checked_at) VALUES (:id, :clang, :r, :d, :t)'
            . ' ON DUPLICATE KEY UPDATE result = VALUES(result), data = VALUES(data), checked_at = VALUES(checked_at)',
            $params,
        );
    }

    /** Das Ergebnis wird für die Speicherung begrenzt: sehr große Ergebnisse werden zuerst verkleinert, statt abgeschnitten und unlesbar zu werden. */
    private static function fit(Report $report): string
    {
        $limit = 60000;
        $json = $report->toJson();
        if (strlen($json) <= $limit) {
            return $json;
        }
        $report->wdf = array_slice($report->wdf, 0, 10);
        foreach (['h2', 'h3'] as $level) {
            if (isset($report->meta['headings'][$level])) {
                $report->meta['headings'][$level] = array_slice($report->meta['headings'][$level], 0, 10);
            }
        }
        $json = $report->toJson();
        if (strlen($json) <= $limit) {
            return $json;
        }
        $report->findings = array_slice($report->findings, 0, 60);
        $json = $report->toJson();

        // immer noch zu groß: nur Wertung und Status behalten, die nächste Prüfung füllt den Rest wieder
        return strlen($json) <= $limit ? $json : (string) json_encode(['v' => 2, 'ts' => time(), 'score' => $report->score(), 'prev' => $report->prev, 'counts' => $report->counts(), 'state' => $report->state, 'meta' => ['fetch' => $report->meta['fetch'] ?? []], 'wdf' => [], 'findings' => []]);
    }

    /** Anzahl anderer Artikel, die dieselbe Keyword-Phrase verwenden. @param array<string, mixed> $row */
    public static function keywordUsedElsewhere(array $row): int
    {
        $keyword = trim((string) $row['keyword']);
        if ('' === $keyword) {
            return 0;
        }
        $rows = Sql::factory()->getArray(
            'SELECT COUNT(*) AS n FROM ' . SeocheckupAddon::TABLE . ' s INNER JOIN rex_article_translation t ON t.article_id = s.article_id AND t.language_id = s.language_id'
            . ' WHERE s.keyword = :k AND t.status = 1 AND NOT (s.article_id = :id AND s.language_id = :clang)',
            ['k' => $keyword, 'id' => $row['id'], 'clang' => $row['clang']],
        );

        return (int) $rows[0]['n'];
    }

    /** @param array<string, mixed> $config @return list<string> */
    public static function stopwords(array $config): array
    {
        $words = $config['be_seo_wdf_stopwords'] ?? null;
        if (!is_string($words)) {
            $words = (string) File::get(SeocheckupAddon::instance()->getPath('data/stopwords.txt'));
        }

        return array_values(array_filter(array_map('trim', explode("\n", str_replace("\r\n", "\n", $words))), 'strlen'));
    }
}
