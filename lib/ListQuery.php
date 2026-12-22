<?php

namespace IcemanFx\Seocheckup\Rex5;

use rex;
use rex_path;
use rex_sql;
use rex_sql_table;

/** Rows of the overview lists (articles or URLs of the URL addon) with the summary of their stored result. */
final class ListQuery
{
    /**
     * @param array<string, mixed> $q search, order (asc|desc), sort (name|score), page, clang, profile, ids (only ids of all hits)
     *
     * @return array{rows: list<array<string, mixed>>, total: int, limit: int}
     */
    public static function fetch(string $type, array $q): array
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
        if ('url' === $type) {
            $table = rex::getTable('url_generator_url');
            $cols = 'id, profile_id, url, seocu_keyword, seocu_data, seocu_updatedate';
            $nameCol = 'url';
            if ((int) ($q['profile'] ?? 0) > 0) {
                $where[] = 'profile_id = :profile';
                $params['profile'] = (int) $q['profile'];
            }
            if ('' !== $search) {
                $where[] = '(url LIKE :s OR id = :sid)';
                $params['s'] = '%' . self::like($search) . '%';
                $params['sid'] = (int) $search;
            }
        } else {
            $table = rex::getTable('article');
            $cols = 'id, clang_id, name, status, seocu_keyword, seocu_data, seocu_updatedate, updatedate';
            $nameCol = 'name';
            if ('checked' !== ($config['be_seo_offlinearts'] ?? '')) {
                $where[] = 'status = 1';
            }
            if ((int) ($q['clang'] ?? 0) > 0) {
                $where[] = 'clang_id = :clang';
                $params['clang'] = (int) $q['clang'];
            }
            if ('' !== $search) {
                $like = '(name LIKE :s OR id = :sid';
                if (rex_sql_table::get($table)->hasColumn('yrewrite_title')) {
                    $like .= ' OR yrewrite_title LIKE :s2';
                    $params['s2'] = '%' . self::like($search) . '%';
                }
                $where[] = $like . ')';
                $params['s'] = '%' . self::like($search) . '%';
                $params['sid'] = (int) $search;
            }
        }
        // only these ids (e.g. the entries with duplicate content); an empty list shows nothing
        if (isset($q['only']) && is_array($q['only'])) {
            $only = array_values(array_filter(array_map('intval', $q['only'])));
            $where[] = $only ? 'id IN (' . implode(',', $only) . ')' : '0';
        }
        $whereSql = ' WHERE ' . implode(' AND ', $where);
        $orderSql = 'score' === $sort ? ' ORDER BY CAST(seocu_result AS UNSIGNED) ' . $order . ', ' . $nameCol . ' ASC' : ' ORDER BY ' . $nameCol . ' ' . $order . ', id ASC';

        $sql = rex_sql::factory();
        $sql->setQuery('SELECT COUNT(*) AS n FROM ' . $table . $whereSql, $params);
        $total = (int) $sql->getValue('n');

        if ($idsOnly) {
            $sql->setQuery('SELECT id' . ('url' === $type ? '' : ', clang_id') . ', seocu_data, seocu_updatedate' . ('url' === $type ? '' : ', updatedate') . ' FROM ' . $table . $whereSql . $orderSql . ' LIMIT 5000', $params);
        } else {
            $sql->setQuery('SELECT ' . $cols . ' FROM ' . $table . $whereSql . $orderSql . ' LIMIT ' . ($page * $limit) . ',' . $limit, $params);
        }

        $rows = [];
        foreach ($sql as $r) {
            $row = [
                'type' => $type,
                'id' => (int) $sql->getValue('id'),
                'clang' => 'url' === $type ? 0 : (int) $sql->getValue('clang_id'),
                'keyword' => (string) $sql->getValue('seocu_keyword'),
                'data' => (string) $sql->getValue('seocu_data'),
                'ts' => (int) $sql->getValue('seocu_updatedate'),
                'url' => 'url' === $type ? (string) $sql->getValue('url') : '',
                'updated' => 'url' === $type ? '' : (string) $sql->getValue('updatedate'),
            ];
            $report = Store::report($row);
            if ($idsOnly) {
                $rows[] = ['id' => $row['id'], 'clang' => $row['clang'], 'checked' => $report ? (int) $report['ts'] : 0, 'stale' => $report ? Store::isStale($row, $report) : false];
                continue;
            }
            $rows[] = self::summary($row, $report, 'url' === $type ? '' : (string) $sql->getValue('name'), 'url' === $type ? true : 1 === (int) $sql->getValue('status'));
        }

        return ['rows' => $rows, 'total' => $total, 'limit' => $limit];
    }

    /** @param array<string, mixed> $row @param array<string, mixed>|null $report @return array<string, mixed> */
    private static function summary(array $row, ?array $report, string $name, bool $online): array
    {
        $out = ['id' => $row['id'], 'clang' => $row['clang'], 'type' => $row['type'], 'name' => '' !== $name ? $name : $row['url'], 'online' => $online, 'keyword' => $row['keyword'], 'url' => Service::address($row)[0], 'checked' => false];
        if (null === $report) {
            return $out;
        }
        $meta = $report['meta'] ?? [];
        $out = array_merge($out, [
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

        return $out;
    }

    /**
     * Groups of articles or URLs with the very same title, description or first H1 (from stored results, no fetch).
     *
     * @return list<array{field: string, text: string, items: list<array{id: int, clang: int, name: string}>}>
     */
    public static function duplicates(string $type, ?array $self = null): array
    {
        $seen = self::scan($type);

        $groups = [];
        foreach ($seen as $field => $list) {
            foreach ($list as $entry) {
                if ($self) {
                    // only the groups this entry belongs to, shown without the entry itself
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
     * Collects title, description and first H1 of all stored results and keeps only the values that occur more than once.
     * The scan reads every stored result, so it is cached until a result changes (signature = number and sum of the check dates):
     * the sidebar asks for it on every opening of an article.
     *
     * @return array<string, array<string, array{text: string, items: list<array{id: int, clang: int, name: string}>}>>
     */
    private static function scan(string $type): array
    {
        $table = 'url' === $type ? rex::getTable('url_generator_url') : rex::getTable('article');
        $nameCol = 'url' === $type ? 'url' : 'name';
        $clangCol = 'url' === $type ? '0' : 'clang_id';

        $sql = rex_sql::factory();
        $sql->setQuery('SELECT COUNT(*) AS n, COALESCE(SUM(CAST(seocu_updatedate AS UNSIGNED)), 0) AS s FROM ' . $table . " WHERE seocu_data LIKE '{%'");
        $signature = $sql->getValue('n') . '-' . $sql->getValue('s');
        $file = rex_path::addonCache(Service::ADDON, 'dups-' . $type . '.json');
        if (is_file($file)) {
            $cached = json_decode((string) @file_get_contents($file), true);
            if (is_array($cached) && ($cached['sig'] ?? '') === $signature && is_array($cached['seen'] ?? null)) {
                return $cached['seen'];
            }
        }

        $seen = ['title' => [], 'desc' => [], 'h1' => []];
        $offset = 0;
        do {
            $sql->setQuery('SELECT id, ' . $clangCol . ' AS cl, ' . $nameCol . ' AS nm, seocu_data FROM ' . $table . " WHERE seocu_data LIKE '{%' ORDER BY id, cl LIMIT " . $offset . ',300');
            $count = $sql->getRows();
            foreach ($sql as $r) {
                $data = json_decode((string) $sql->getValue('seocu_data'), true);
                if (!is_array($data) || !empty($data['state'])) {
                    continue;
                }
                $item = ['id' => (int) $sql->getValue('id'), 'clang' => (int) $sql->getValue('cl'), 'name' => (string) $sql->getValue('nm')];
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
        } while ($count >= 300 && $offset < 20000);

        foreach ($seen as $field => $list) {
            $seen[$field] = array_values(array_filter($list, static fn (array $e): bool => count($e['items']) > 1));
        }
        $dir = dirname($file);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents($file, (string) json_encode(['sig' => $signature, 'seen' => $seen], JSON_UNESCAPED_UNICODE), LOCK_EX);

        return $seen;
    }

    private static function like(string $s): string
    {
        return addcslashes($s, '%_\\');
    }
}
