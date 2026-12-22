<?php

use IcemanFx\Seocheckup\Rex5\ListQuery;
use IcemanFx\Seocheckup\Rex5\Service;

/**
 * Backend API of the SEO-CheckUp (not published for the frontend).
 *
 *   mode=get    stored result only, no fetch (opening an article, overview)
 *   mode=check  live check with all protections; force=1 skips the short pause between two checks
 *   mode=list   rows of the overview (search, order, sort, page, clang, profile); mode=ids the same for all hits
 *   mode=dups   groups of identical titles, descriptions and H1 (from stored results)
 *   mode=auto   saves the "check automatically" switch of the current user
 */
class rex_api_a1544_seocheckup extends rex_api_function
{
    protected $published = false;

    public function execute()
    {
        $user = rex::getUser();
        $token = rex_csrf_token::factory('a1544_seocheckup');
        if (!$user || !($user->hasPerm('seocheckup[]') || $user->hasPerm('seocheckup[sidebar_only]')) || !$token->isValid()) {
            self::send(['ok' => false, 'message' => 'Keine Berechtigung'], 403);
        }

        $mode = rex_request('mode', 'string', 'get');
        if ('auto' === $mode) {
            $users = rex_config::get(Service::ADDON, 'auto_users', []);
            $users[(int) $user->getId()] = rex_request('value', 'int') ? 1 : 0;
            rex_config::set(Service::ADDON, 'auto_users', $users);
            self::send(['ok' => true]);
        }

        $type = 'url' === rex_request('type', 'string') ? 'url' : 'article';
        // Übersicht, Dubletten und Massenprüfung gehören zum Recht "seocheckup[]", nicht zu "sidebar_only"
        if (in_array($mode, ['list', 'ids', 'dups'], true) && !$user->hasPerm('seocheckup[]')) {
            self::send(['ok' => false, 'message' => 'Keine Berechtigung'], 403);
        }
        if ('list' === $mode || 'ids' === $mode) {
            $result = ListQuery::fetch($type, [
                'search' => rex_request('search', 'string'), 'order' => rex_request('order', 'string'), 'sort' => rex_request('sort', 'string'),
                'page' => rex_request('page_nr', 'int'), 'clang' => rex_request('list_clang', 'int'), 'profile' => rex_request('profile', 'int'), 'ids' => 'ids' === $mode,
                'only' => '' !== rex_request('only', 'string') ? explode(',', rex_request('only', 'string')) : null,
            ]);
            self::send(['ok' => true] + $result);
        }
        if ('dups' === $mode) {
            self::send(['ok' => true, 'groups' => ListQuery::duplicates($type)]);
        }
        $keyword = array_key_exists('keyword', $_REQUEST) ? rex_request('keyword', 'string') : null;
        $answer = Service::check(
            $type,
            rex_request('id', 'int'),
            rex_request('clang', 'int'),
            $keyword,
            (bool) rex_request('force', 'int'),
            'check' === $mode
        );
        if (!empty($answer['report']) && empty($answer['report']['state'])) {
            // other entries with the same title, description or H1 (from the stored results, no fetch)
            $answer['dups'] = ListQuery::duplicates($type, ['id' => rex_request('id', 'int'), 'clang' => 'url' === $type ? 0 : rex_request('clang', 'int')]);
        }
        $users = rex_config::get(Service::ADDON, 'auto_users', []);
        $answer['auto'] = (bool) ($users[(int) $user->getId()] ?? 1);
        self::send($answer);
    }

    /** @param array<string, mixed> $data */
    private static function send(array $data, int $status = 200): void
    {
        rex_response::cleanOutputBuffers();
        rex_response::setStatus($status);
        header('X-Content-Type-Options: nosniff');
        rex_response::sendContent((string) json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_PARTIAL_OUTPUT_ON_ERROR), 'application/json');
        exit;
    }
}
