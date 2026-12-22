<?php

namespace IcemanFx\Seocheckup\Backend;

use IcemanFx\Seocheckup\CheckApi;
use IcemanFx\Seocheckup\Service;
use IcemanFx\Seocheckup\Sidebar;
use Redaxo\Core\Filesystem\Url;
use Redaxo\Core\Http\Request;
use Redaxo\Core\View\Component\Section;
use Redaxo\Core\View\Html;
use Redaxo\Core\View\HtmlAttributes;

use function Redaxo\Core\View\escape;

/** Übersicht aller Artikel mit Wertung; die Zeilen lädt seocheckup-list.js über die Schnittstelle. */
final class ListPage
{
    public function render(): string
    {
        $config = Service::config();
        $on = static fn (string $key): bool => 'checked' === ($config['be_seo_culist_' . $key] ?? '');
        $selection = 'checked' === ($config['be_seo_checks_selection'] ?? '');

        $columns = [];
        foreach (['title', 'desc', 'h1', 'h2', 'links', 'words', 'wdf'] as $c) {
            if (!$on($c)) {
                continue;
            }
            // Links und WDF nur, wenn die Prüfung aktiv ist
            if (('links' === $c || 'wdf' === $c) && $selection && 'checked' !== ($config['be_seo_checks_' . $c] ?? '')) {
                continue;
            }
            $columns[] = $c;
        }
        $labels = [
            'name' => 'Artikel', 'title' => 'Seitentitel', 'desc' => 'Seitenbeschreibung', 'h1' => 'H1-Tags', 'h2' => 'H2-Tags', 'links' => 'Links (int./ext.)', 'words' => 'Anzahl Wörter',
            'wdf' => 'WDF Top5', 'result' => 'Analyse', 'keyword' => 'Fokus-Keyword(s)', 'refresh' => 'aktualisieren', 'notfound' => 'Es wurden keine Einträge gefunden.',
        ];

        // Sprache aus dem Reiter (page=seocheckup/default/clang-2)
        $parts = explode('/', Request::request('page', 'string'));
        $clang = isset($parts[2]) && str_starts_with($parts[2], 'clang-') ? (int) substr($parts[2], 6) : 0;

        $js = [
            'api' => Url::currentBackendPage(CheckApi::getUrlParams()), 'type' => 'article', 'clang' => $clang, 'profile' => 0, 'columns' => $columns, 'labels' => $labels,
            'flesch' => !$selection || 'checked' === ($config['be_seo_checks_flesch'] ?? ''), 'delay' => max(1, (int) ($config['be_seo_queue_delay'] ?? 2)) * 1000,
        ];

        $head = '';
        foreach ($columns as $c) {
            $head .= '<th>' . escape($labels[$c]) . '</th>';
        }
        $toolbar = '<div class="sc-toolbar"><div class="sc-tool-left">'
            . '<button type="button" class="rex-button sc-all" data-variant="primary"><i class="rex-icon fa-stethoscope"></i> Alle prüfen</button>'
            . '<label class="sc-switch"><input type="checkbox" class="sc-onlyopen" checked> nur ungeprüfte und veraltete</label>'
            . '<button type="button" class="rex-button sc-dups" title="Doppelte Titel, Beschreibungen und H1 (aus den gespeicherten Ergebnissen)">Doppelte Inhalte</button>'
            . '<label class="sc-switch sc-onlydups-wrap sc-h"><input type="checkbox" class="sc-onlydups"> nur doppelte zeigen</label></div>'
            . '<div class="sc-tool-right"><span class="sc-info sc-small"></span><div class="sc-searchbox"><input class="rex-input sc-search" type="text" maxlength="50" placeholder="Suchbegriff" value="">'
            . '<button type="button" class="rex-button sc-reset" title="Suche zurücksetzen ..."><i class="rex-icon fa-times"></i></button></div></div></div>'
            . '<div class="sc-queue sc-h"><div class="sc-qbar"><i class="sc-qprog"></i></div><div class="sc-qline"><span class="sc-qtext"></span> <button type="button" class="rex-button sc-stop sc-h" data-size="xs">Stopp</button></div>'
            . '<p class="sc-small">Es wird immer nur ein Eintrag nach dem anderen geprüft, mit Pause dazwischen. Bei Serverproblemen hält die Prüfung selbst an.</p></div>'
            . '<div class="sc-dupbox sc-h"></div>';
        $table = '<table class="rex-table rex-table-hover sc-table"><thead><tr><th class="sc-c-id">ID</th>'
            . '<th class="sc-nowrap"><a href="#" class="sc-sort" data-sort="name">' . escape($labels['name']) . ' <i class="rex-icon fa-sort"></i></a></th>' . $head
            . '<th class="sc-nowrap"><a href="#" class="sc-sort" data-sort="score">' . escape($labels['result']) . ' <i class="rex-icon fa-sort"></i></a></th><th>' . escape($labels['keyword']) . '</th></tr></thead>'
            . '<tbody class="sc-rows"></tbody><tfoot><tr><td colspan="20" class="sc-center"><span class="sc-loading sc-h">Wird geladen ...</span><div class="sc-pages"></div></td></tr></tfoot></table>';

        $section = new Section('Übersicht: Artikel-CheckUp', content: Html::raw($toolbar . $table), attributes: new HtmlAttributes(['id' => 'sc-list', 'data-config' => json_encode($js, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_QUOT)]))->render();

        return $section . Sidebar::dialog() . Sidebar::data($config);
    }
}
