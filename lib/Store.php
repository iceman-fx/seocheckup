<?php

namespace IcemanFx\Seocheckup\Rex5;

use rex;
use rex_file;
use rex_sql;

/**
 * Reads and writes keyword and result of an article (table article) or URL (table url_generator_url of the URL addon).
 * Results are stored as JSON, never as serialized PHP: old data of version 1.x is ignored and replaced by the next check.
 */
final class Store
{
    /** @return array{type: string, id: int, clang: int, keyword: string, data: string, ts: int, url: string, updated: string}|null */
    public static function find(string $type, int $id, int $clang): ?array
    {
        $sql = rex_sql::factory();
        if ('url' === $type) {
            $sql->setQuery('SELECT id, url, seocu_keyword, seocu_data, seocu_updatedate FROM ' . rex::getTable('url_generator_url') . ' WHERE id = :id', ['id' => $id]);
            if ($sql->getRows() < 1) {
                return null;
            }

            return ['type' => 'url', 'id' => $id, 'clang' => 0, 'keyword' => (string) $sql->getValue('seocu_keyword'), 'data' => (string) $sql->getValue('seocu_data'), 'ts' => (int) $sql->getValue('seocu_updatedate'), 'url' => (string) $sql->getValue('url'), 'updated' => ''];
        }
        $sql->setQuery('SELECT id, seocu_keyword, seocu_data, seocu_updatedate, updatedate FROM ' . rex::getTable('article') . ' WHERE id = :id AND clang_id = :clang', ['id' => $id, 'clang' => $clang]);
        if ($sql->getRows() < 1) {
            return null;
        }

        return ['type' => 'article', 'id' => $id, 'clang' => $clang, 'keyword' => (string) $sql->getValue('seocu_keyword'), 'data' => (string) $sql->getValue('seocu_data'), 'ts' => (int) $sql->getValue('seocu_updatedate'), 'url' => '', 'updated' => (string) $sql->getValue('updatedate')];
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

    /** @param array<string, mixed> $row @param array<string, mixed> $report */
    public static function isStale(array $row, array $report): bool
    {
        if ('article' !== $row['type'] || '' === $row['updated']) {
            return false;
        }
        $changed = strtotime($row['updated']);

        return false !== $changed && $changed > (int) $report['ts'];
    }

    public static function saveKeyword(string $type, int $id, int $clang, string $keyword): void
    {
        $keyword = mb_substr(trim((string) preg_replace('/\s+/u', ' ', $keyword)), 0, 255);
        $sql = rex_sql::factory();
        if ('url' === $type) {
            $sql->setQuery('UPDATE ' . rex::getTable('url_generator_url') . ' SET seocu_keyword = :k WHERE id = :id', ['k' => $keyword, 'id' => $id]);

            return;
        }
        $sql->setQuery('UPDATE ' . rex::getTable('article') . ' SET seocu_keyword = :k WHERE id = :id AND clang_id = :clang', ['k' => $keyword, 'id' => $id, 'clang' => $clang]);
    }

    /** @param array<string, mixed> $row */
    public static function saveReport(array $row, \IcemanFx\Seocheckup\Core\Report $report): void
    {
        $sql = rex_sql::factory();
        $params = ['r' => (string) $report->score(), 'd' => self::fit($report), 't' => (string) time(), 'id' => $row['id']];
        if ('url' === $row['type']) {
            $sql->setQuery('UPDATE ' . rex::getTable('url_generator_url') . ' SET seocu_result = :r, seocu_data = :d, seocu_updatedate = :t WHERE id = :id', $params);

            return;
        }
        $params['clang'] = $row['clang'];
        $sql->setQuery('UPDATE ' . rex::getTable('article') . ' SET seocu_result = :r, seocu_data = :d, seocu_updatedate = :t WHERE id = :id AND clang_id = :clang', $params);
    }

    /**
     * The column seocu_data is TEXT (64 KB): a cut-off JSON would be unreadable, so very large results are slimmed down first.
     */
    private static function fit(\IcemanFx\Seocheckup\Core\Report $report): string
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

        // still too large: keep only score and state, the next check fills it again
        return strlen($json) <= $limit ? $json : (string) json_encode(['v' => 2, 'ts' => time(), 'score' => $report->score(), 'prev' => $report->prev, 'counts' => $report->counts(), 'state' => $report->state, 'meta' => ['fetch' => $report->meta['fetch'] ?? []], 'wdf' => [], 'findings' => []]);
    }

    /** Number of other articles that use one of the words of the keyword phrase as the very same phrase. */
    public static function keywordUsedElsewhere(array $row): int
    {
        $keyword = trim((string) $row['keyword']);
        if ('' === $keyword) {
            return 0;
        }
        $sql = rex_sql::factory();
        if ('url' === $row['type']) {
            $sql->setQuery('SELECT COUNT(*) AS n FROM ' . rex::getTable('url_generator_url') . ' WHERE seocu_keyword = :k AND id != :id', ['k' => $keyword, 'id' => $row['id']]);
        } else {
            $sql->setQuery('SELECT COUNT(*) AS n FROM ' . rex::getTable('article') . ' WHERE seocu_keyword = :k AND status = 1 AND NOT (id = :id AND clang_id = :clang)', ['k' => $keyword, 'id' => $row['id'], 'clang' => $row['clang']]);
        }

        return (int) $sql->getValue('n');
    }

    public static function isOnline(int $id, int $clang): bool
    {
        $sql = rex_sql::factory();
        $sql->setQuery('SELECT status FROM ' . rex::getTable('article') . ' WHERE id = :id AND clang_id = :clang', ['id' => $id, 'clang' => $clang]);

        return 1 === (int) $sql->getValue('status');
    }

    /** @param array<string, mixed> $config @return list<string> */
    public static function stopwords(array $config): array
    {
        $words = $config['be_seo_wdf_stopwords'] ?? null;
        if (!is_string($words)) {
            $words = (string) rex_file::get(Service::addon()->getPath('data/stopwords.txt'));
        }

        return array_values(array_filter(array_map('trim', explode("\n", str_replace("\r\n", "\n", $words))), 'strlen'));
    }
}
