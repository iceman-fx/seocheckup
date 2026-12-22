<?php

namespace IcemanFx\Seocheckup;

use Redaxo\Core\Database\Sql;
use Redaxo\Core\Filesystem\File;

/** Zeilen der Übersicht (Artikel) mit der Zusammenfassung ihres gespeicherten Ergebnisses. */
final class ListQuery
{
    private const string FROM = ' FROM rex_article_translation t INNER JOIN rex_article a ON a.id = t.article_id LEFT JOIN ' . SeocheckupAddon::TABLE . ' s ON s.article_id = t.article_id AND s.language_id = t.language_id';
    private const string COLS = 't.article_id, t.language_id, t.name, t.status, a.updatedate, s.keyword, s.data, s.checked_at, s.changed_at';

    /**
     * @param array<string, mixed> $q search, order (asc|desc), sort (name|score), page, clang, ids (nur Ids aller Treffer), only (Liste von Artikel-Ids)
     *
     * @return array{rows: list<array<string, mixed>>, total: int, limit: int}
     */
    public static function fetch(array $q): array
    {
        $config = Service::config();
        $limit = max(5, min(100, (int) ($config['be_seo_culist_count'] ?? 20)));
        $page = max(0, (int) ($q['page'] ?? 0));
        $order = 'desc' === strtolower((string) ($q['order'] ?? '')) ? 'DESC' : 'ASC';
        $sort = 'score' === ($q['sort'] ?? '') ? 'score' : 'name';
        $search = trim((string) ($q['search'] ?? ''));
        $idsOnly = !empty($q['ids']);

        $params = [];
        $where = ['1'];
        if ('checked' !== ($config['be_seo_offlinearts'] ?? '')) {
            $where[] = 't.status = 1';
        }
        if ((int) ($q['clang'] ?? 0) > 0) {
            $where[] = 't.language_id = :clang';
            $params['clang'] = (int) $q['clang'];
        }
        if ('' !== $search) {
            $where[] = '(t.name LIKE :s OR t.article_id = :sid)';
            $params['s'] = '%' . addcslashes($search, '%_\\') . '%';
            $params['sid'] = (int) $search;
        }
        // nur diese Artikel (z.B. mit doppeltem Inhalt); eine leere Liste zeigt nichts
        if (isset($q['only']) && is_array($q['only'])) {
            $only = array_values(array_filter(array_map('intval', $q['only'])));
            $where[] = $only ? 't.article_id IN (' . implode(',', $only) . ')' : '0';
        }
        $whereSql = ' WHERE ' . implode(' AND ', $where);
        $orderSql = 'score' === $sort ? ' ORDER BY COALESCE(s.result, 0) ' . $order . ', t.name ASC' : ' ORDER BY t.name ' . $order . ', t.article_id ASC, t.language_id ASC';

        $total = (int) Sql::factory()->getArray('SELECT COUNT(*) AS n' . self::FROM . $whereSql, $params)[0]['n'];
        $limitSql = $idsOnly ? ' LIMIT 5000' : ' LIMIT ' . ($page * $limit) . ',' . $limit;
        $found = Sql::factory()->getArray('SELECT ' . self::COLS . self::FROM . $whereSql . $orderSql . $limitSql, $params);

        $rows = [];
        foreach ($found as $r) {
            $row = Store::row($r);
            if (!SeocheckupAddon::mayAccess($row['id'], $row['clang'])) {
                continue;
            }
            $report = Store::report($row);
            if ($idsOnly) {
                $rows[] = ['id' => $row['id'], 'clang' => $row['clang'], 'checked' => $report ? (int) $report['ts'] : 0, 'stale' => $report ? Store::isStale($row, $report) : false];
                continue;
            }
            $rows[] = self::summary($row, $report);
        }

        return ['rows' => $rows, 'total' => $total, 'limit' => $limit];
    }

    /** @param array<string, mixed> $row */
    private static function url(array $row): string
    {
        try {
            return Service::address($row)[0];
        } catch (\Throwable) {
            return '';
        }
    }

    /** @param array<string, mixed> $row @param array<string, mixed>|null $report @return array<string, mixed> */
    private static function summary(array $row, ?array $report): array
    {
        $out = ['id' => $row['id'], 'clang' => $row['clang'], 'type' => 'article', 'name' => $row['name'], 'online' => 1 === $row['status'], 'keyword' => $row['keyword'], 'url' => self::url($row), 'checked' => false];
        if (null === $report) {
            return $out;
        }
        $meta = $report['meta'] ?? [];

        return array_merge($out, [
            'checked' => true,
            'ts' => (int) $report['ts'],
            'score' => (int) $report['score'],
            'counts' => $report['counts'] ?? [],
            'stale' => Store::isStale($row, $report),
            'state' => $report['state'] ?? [],
            'title' => $meta['title']['text'] ?? '',
            'desc' => $meta['desc']['text'] ?? '',
            'h1' => $meta['headings']['h1'] ?? [],
            'h2' => $meta['headings']['h2'] ?? [],
            'links' => $meta['links'] ?? null,
            'words' => $meta['words'] ?? null,
            'flesch' => $meta['flesch']['score'] ?? null,
            'wdf' => array_slice($report['wdf'] ?? [], 0, 5),
        ]);
    }

    /**
     * Gruppen von Artikeln mit demselben Titel, derselben Beschreibung oder ersten H1 (aus gespeicherten Ergebnissen, ohne Abruf).
     *
     * @param array{id: int, clang: int}|null $self nur die Gruppen dieses Artikels, ohne ihn selbst
     *
     * @return list<array{field: string, text: string, items: list<array{id: int, clang: int, name: string}>}>
     */
    public static function duplicates(?array $self = null): array
    {
        $groups = [];
        foreach (self::scan() as $field => $list) {
            foreach ($list as $entry) {
                // nur Artikel, die der Benutzer sehen darf
                $entry['items'] = array_values(array_filter($entry['items'], static fn (array $i): bool => SeocheckupAddon::mayAccess($i['id'], $i['clang'])));
                if (count($entry['items']) < 2) {
                    continue;
                }
                if ($self) {
                    $others = array_values(array_filter($entry['items'], static fn (array $i): bool => !($i['id'] === $self['id'] && $i['clang'] === $self['clang'])));
                    if ([] !== $others && count($others) < count($entry['items'])) {
                        $groups[] = ['field' => $field, 'text' => $entry['text'], 'items' => array_slice($others, 0, 12)];
                    }
                    continue;
                }
                $groups[] = ['field' => $field, 'text' => $entry['text'], 'items' => array_slice($entry['items'], 0, 12)];
            }
        }
        usort($groups, static fn (array $a, array $b): int => count($b['items']) <=> count($a['items']));

        return array_slice($groups, 0, 60);
    }

    /**
     * Sammelt Titel, Beschreibung und erste H1 aller gespeicherten Ergebnisse und behält nur Werte, die mehrfach vorkommen.
     * Der Durchlauf liest jedes Ergebnis und wird zwischengespeichert, bis sich eines ändert (Signatur = Anzahl und Summe der Prüfzeiten).
     *
     * @return array<string, list<array{text: string, items: list<array{id: int, clang: int, name: string}>}>>
     */
    private static function scan(): array
    {
        $from = ' FROM ' . SeocheckupAddon::TABLE . ' s INNER JOIN rex_article_translation t ON t.article_id = s.article_id AND t.language_id = s.language_id';
        $sum = Sql::factory()->getArray('SELECT COUNT(*) AS n, COALESCE(SUM(s.checked_at), 0) AS x' . $from . " WHERE s.data LIKE '{%'")[0];
        $signature = $sum['n'] . '-' . $sum['x'];
        $file = SeocheckupAddon::instance()->getCachePath('dups.json');
        if (is_file($file)) {
            $cached = json_decode((string) File::get($file), true);
            if (is_array($cached) && ($cached['sig'] ?? '') === $signature && is_array($cached['seen'] ?? null)) {
                return $cached['seen'];
            }
        }

        $seen = ['title' => [], 'desc' => [], 'h1' => []];
        $offset = 0;
        do {
            $batch = Sql::factory()->getArray('SELECT s.article_id, s.language_id, t.name, s.data' . $from . " WHERE s.data LIKE '{%' ORDER BY s.article_id, s.language_id LIMIT " . $offset . ',300');
            foreach ($batch as $r) {
                $data = json_decode((string) $r['data'], true);
                if (!is_array($data) || !empty($data['state'])) {
                    continue;
                }
                $item = ['id' => (int) $r['article_id'], 'clang' => (int) $r['language_id'], 'name' => (string) $r['name']];
                $values = ['title' => $data['meta']['title']['text'] ?? '', 'desc' => $data['meta']['desc']['text'] ?? '', 'h1' => $data['meta']['headings']['h1'][0] ?? ''];
                foreach ($values as $field => $text) {
                    $key = mb_strtolower(trim((string) $text));
                    if ('' !== $key && count($seen[$field][$key]['items'] ?? []) < 50) {
                        $seen[$field][$key]['text'] = (string) $text;
                        $seen[$field][$key]['items'][] = $item;
                    }
                }
            }
            $offset += 300;
        } while (count($batch) >= 300 && $offset < 20000);

        foreach ($seen as $field => $list) {
            $seen[$field] = array_values(array_filter($list, static fn (array $e): bool => count($e['items']) > 1));
        }
        File::put($file, (string) json_encode(['sig' => $signature, 'seen' => $seen], JSON_UNESCAPED_UNICODE));

        return $seen;
    }
}
