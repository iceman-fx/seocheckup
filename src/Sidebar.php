<?php

namespace IcemanFx\Seocheckup;

use Redaxo\Core\Content\ExtensionPoint\ContentPageSidebar;
use Redaxo\Core\Core;
use Redaxo\Core\Filesystem\Url;
use Redaxo\Core\View\Component\Section;
use Redaxo\Core\View\Html;

use function Redaxo\Core\View\escape;

/** Das Panel in der Sidebar des Artikel-Editors. Den Inhalt baut seocheckup.js aus dem gespeicherten Ergebnis. */
final class Sidebar
{
    public static function render(ContentPageSidebar $ep): string
    {
        $subject = (string) $ep->subject;
        $user = Core::getUser();
        if (null === $user || !$user->hasPerm(SeocheckupAddon::PERM)) {
            return $subject;
        }

        $id = $ep->article->id;
        $clang = $ep->article->languageId;
        $config = Service::config();
        $users = SeocheckupAddon::instance()->getConfig('auto_users');
        $auto = (bool) (is_array($users) ? $users[$user->id] ?? 1 : 1);
        $api = Url::currentBackendPage(CheckApi::getUrlParams());

        $panel = '<div class="sc-panel seocheckup" data-api="' . escape($api) . '" data-type="article" data-id="' . $id . '" data-clang="' . $clang . '" data-auto="' . ($auto ? 1 : 0) . '" data-name="' . escape($ep->article->name) . '">'
            . '<div class="sc-kw-row"><input class="rex-input sc-kw" type="text" maxlength="255" placeholder="Fokus-Keyword(s)"><button type="button" class="rex-button sc-go" title="aktualisieren"><i class="rex-icon fa-refresh"></i></button></div>'
            . '<label class="sc-switch"><input type="checkbox" class="sc-auto"> Automatisch prüfen</label>'
            . '<div class="sc-state"></div><div class="sc-body"></div>'
            . '<button type="button" class="rex-button sc-details sc-h" data-variant="primary">Details &amp; SERP-Vorschau …</button>'
            . '<div class="sc-foot"></div></div>'
            . self::dialog() . self::data($config);

        return $subject . new Section(
            title: Html::raw('<i class="rex-icon fa-stethoscope"></i> SEO-CheckUp der Liveversion'),
            body: Html::raw($panel),
            collapsible: true,
            collapsed: 'checked' !== ($config['be_seo_opened'] ?? ''),
        )->render();
    }

    /** Das Fenster der Detailansicht (ein natives dialog-Element), auch auf der Übersichtsseite. */
    public static function dialog(): string
    {
        return '<dialog class="seocu-modal" id="seocu-modal"><div class="modal-header"><div class="modal-title"></div><button type="button" class="seocu-x" aria-label="Schließen">&times;</button></div>'
            . '<div class="modal-body seocheckup"></div><div class="modal-footer"><button type="button" class="rex-button seocu-close">Schließen</button></div></dialog>';
    }

    /** Meldungstexte und Grenzwerte als JSON-Block (kein Skript, daher unabhängig von der Content-Security-Policy). @param array<string, mixed> $config */
    public static function data(array $config): string
    {
        $data = ['messages' => Messages::all(), 'config' => ['titlePx' => (int) ($config['be_seo_title_maxpx'] ?? 600), 'descPx' => (int) ($config['be_seo_desc_maxpx'] ?? 600), 'descLines' => (int) ($config['be_seo_desc_lines'] ?? 2)]];

        return '<script type="application/json" id="seocu-data">' . json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . '</script>';
    }
}
