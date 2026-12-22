<?php

namespace IcemanFx\Seocheckup;

use Redaxo\Core\ApiFunction\ApiFunction;
use Redaxo\Core\ApiFunction\AsApiFunction;
use Redaxo\Core\ApiFunction\Result;
use Redaxo\Core\Core;
use Redaxo\Core\Http\Request;
use Redaxo\Core\Http\Response;

/**
 * Schnittstelle des SEO-CheckUp (nur im Backend, nicht für das Frontend veröffentlicht).
 *
 *   mode=get    gespeichertes Ergebnis, kein Abruf (Artikel öffnen, Übersicht)
 *   mode=check  Live-Prüfung mit allen Schutzmaßnahmen; force=1 überspringt die kurze Pause zwischen zwei Prüfungen
 *   mode=list   Zeilen der Übersicht (search, order, sort, page_nr, list_clang); mode=ids dasselbe für alle Treffer
 *   mode=dups   Gruppen gleicher Titel, Beschreibungen und H1 (aus gespeicherten Ergebnissen)
 *   mode=auto   speichert den Schalter "Automatisch prüfen" des aktuellen Benutzers
 */
#[AsApiFunction('seocheckup')]
final class CheckApi extends ApiFunction
{
    public function execute(): Result
    {
        $user = Core::getUser();
        if (null === $user || !SeocheckupAddon::maySidebar()) {
            self::send(['ok' => false, 'message' => 'Keine Berechtigung'], '403 Forbidden');
        }

        $addon = SeocheckupAddon::instance();
        $mode = Request::request('mode', 'string', 'get');
        if ('auto' === $mode) {
            $users = $addon->getConfig('auto_users');
            $users = is_array($users) ? $users : [];
            $users[$user->id] = Request::request('value', 'int') ? 1 : 0;
            $addon->setConfig('auto_users', $users);
            self::send(['ok' => true]);
        }

        // Übersicht, Dubletten und Massenprüfung gehören zum Recht "seocheckup", nicht zu "sidebar_only"
        if (in_array($mode, ['list', 'ids', 'dups'], true) && !$user->hasPerm(SeocheckupAddon::PERM)) {
            self::send(['ok' => false, 'message' => 'Keine Berechtigung'], '403 Forbidden');
        }

        if ('list' === $mode || 'ids' === $mode) {
            $only = Request::request('only', 'string');
            self::send(['ok' => true] + ListQuery::fetch([
                'search' => Request::request('search', 'string'), 'order' => Request::request('order', 'string'), 'sort' => Request::request('sort', 'string'),
                'page' => Request::request('page_nr', 'int'), 'clang' => Request::request('list_clang', 'int'), 'ids' => 'ids' === $mode,
                'only' => '' !== $only ? explode(',', $only) : null,
            ]));
        }
        if ('dups' === $mode) {
            self::send(['ok' => true, 'groups' => ListQuery::duplicates()]);
        }

        $id = Request::request('id', 'int');
        $clang = Request::request('clang', 'int');
        if (!SeocheckupAddon::mayAccess($id, $clang)) {
            self::send(['ok' => false, 'message' => 'Keine Berechtigung für diesen Artikel'], '403 Forbidden');
        }
        $keyword = Request::request('keyword', 'string', null);
        $answer = Service::check($id, $clang, $keyword, (bool) Request::request('force', 'int'), 'check' === $mode);
        if (!empty($answer['report']) && empty($answer['report']['state'])) {
            // andere Artikel mit demselben Titel, derselben Beschreibung oder H1 (aus den gespeicherten Ergebnissen, ohne Abruf)
            $answer['dups'] = ListQuery::duplicates(['id' => $id, 'clang' => $clang]);
        }
        $users = $addon->getConfig('auto_users');
        $answer['auto'] = (bool) (is_array($users) ? $users[$user->id] ?? 1 : 1);
        self::send($answer);
    }

    /** @param array<string, mixed> $data */
    private static function send(array $data, string $status = '200 OK'): never
    {
        Response::cleanOutputBuffers();
        Response::setStatus($status);
        header('X-Content-Type-Options: nosniff');
        Response::sendContent((string) json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_PARTIAL_OUTPUT_ON_ERROR), 'application/json');
        exit;
    }
}
