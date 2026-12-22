<?php

namespace IcemanFx\Seocheckup\Backend;

use IcemanFx\Seocheckup\SeocheckupAddon;
use IcemanFx\Seocheckup\Service;
use Redaxo\Core\Filesystem\File;
use Redaxo\Core\Filesystem\Url;
use Redaxo\Core\Http\Request;
use Redaxo\Core\View\Component\SectionVariant;
use Redaxo\Core\View\Message;

use function Redaxo\Core\View\escape;

/** Einstellungen: Sidebar, Abrufintervalle, Übersicht, Prüfungen, WDF und Grenzwerte. */
final class ConfigPage
{
    /** Zahlenfelder mit ihrem erlaubten Bereich */
    private const array LIMITS = [
        'be_seo_culist_count' => [10, 50], 'be_seo_title_min' => [0, 300], 'be_seo_title_max' => [0, 500], 'be_seo_title_words' => [0, 50], 'be_seo_desc_min' => [0, 500], 'be_seo_desc_max' => [0, 1000],
        'be_seo_desc_words' => [0, 99], 'be_seo_content_words' => [0, 5000], 'be_seo_content_words_dec' => [0, 9999], 'be_seo_density_min' => [0, 50], 'be_seo_density_max' => [0, 50], 'be_seo_url_max' => [0, 500],
        'be_seo_url_depths' => [0, 20], 'be_seo_links' => [0, 99], 'be_seo_title_maxpx' => [200, 1200], 'be_seo_desc_maxpx' => [200, 1200], 'be_seo_desc_lines' => [1, 5], 'be_seo_min_pause' => [3, 3600],
        'be_seo_queue_delay' => [1, 600], 'be_seo_wdf_countwords' => [10, 30],
    ];

    public function render(): string
    {
        $message = '';
        if (Request::post('save', 'bool')) {
            if (!Ui::csrf()->isValid()) {
                return Ui::invalidToken() . $this->form();
            }
            $this->save();
            $message = Message::success('Die Einstellungen wurden gespeichert!');
        }

        return $message . $this->form();
    }

    private function save(): void
    {
        $addon = SeocheckupAddon::instance();
        $config = Service::config();
        foreach (array_keys(SeocheckupAddon::DEFAULTS) as $key) {
            if ('be_seo_checks_selection' === $key) {
                $config[$key] = 'checked' === Request::post($key, 'string') ? 'checked' : 'none';
            } elseif (isset(self::LIMITS[$key])) {
                [$min, $max] = self::LIMITS[$key];
                $config[$key] = (string) max($min, min($max, Request::post($key, 'int')));
            } else {
                // Schalter werden nur als "checked" oder leer abgelegt
                $config[$key] = 'checked' === Request::post($key, 'string') ? 'checked' : '';
            }
        }
        $config['be_seo_wdf_stopwords'] = mb_substr(str_replace("\r\n", "\n", Request::post('be_seo_wdf_stopwords', 'string')), 0, 20000);
        $addon->setConfig('config', $config);
    }

    private function form(): string
    {
        $c = Service::config();
        $save = Ui::saveButton();
        $t = static fn (string $name, string $label, string $hint = '', bool $default = false): string => Ui::toggle($c, $name, $label, $hint, $default);
        $n = static fn (string $name, string $label, string $unit, int $default, string $hint = '', int $max = 4): string => Ui::number($c, $name, $label, $unit, $default, $hint, $max);

        $sidebar = Ui::panel('Sidebar im Artikel',
            $t('be_seo', 'SEO-CheckUp in der Sidebar des Artikels anzeigen', '', true) . $t('be_seo_opened', 'SEO-CheckUp immer geöffnet anzeigen') . $t('be_seo_sidebar_priority', 'SEO-CheckUp eher weiter unten in der Sidebar anzeigen'), $save);
        $intervals = Ui::panel('Abrufintervalle',
            $n('be_seo_min_pause', 'Pause zwischen zwei Prüfungen', 'Sek.', 20, 'Mindestabstand, bevor derselbe Artikel erneut live abgerufen wird. Nach Serverfehlern pausiert die Prüfung automatisch 2, 5 und 10 Minuten.')
            . $n('be_seo_queue_delay', 'Pause bei "Alle prüfen"', 'Sek.', 2, 'Die Übersicht prüft nur einen Eintrag nach dem anderen. Auf schwachen Servern die Pause erhöhen.', 3), $save);

        $counts = [];
        for ($i = 10; $i <= 50; $i += 5) {
            $counts[$i] = (string) $i;
        }
        $overview = Ui::panel('Übersicht',
            Ui::row('Einträge je Seite', Ui::select('be_seo_culist_count', $counts, (string) ((int) ($c['be_seo_culist_count'] ?? 0) ?: 25)), '', 'be_seo_culist_count')
            . $t('be_seo_offlinearts', 'auch alle Offline-Artikel in der Liste aufführen')
            . $t('be_seo_offlinekeywords', 'die Verwendung des Fokus-Keywords auch in Offline-Artikeln prüfen')
            . '<h4 class="sc-subhead">Angezeigte Spalten</h4>'
            . $t('be_seo_culist_title', 'Seitentitel anzeigen') . $t('be_seo_culist_desc', 'Seitenbeschreibung anzeigen') . $t('be_seo_culist_h1', 'H1-Tags anzeigen') . $t('be_seo_culist_h2', 'H2-Tags anzeigen')
            . $t('be_seo_culist_links', 'Anzahl Verlinkungen anzeigen (Prüfung muss aktiv sein)') . $t('be_seo_culist_words', 'Anzahl Wörter anzeigen') . $t('be_seo_culist_wdf', 'WDF-Top5 anzeigen (Prüfung muss aktiv sein)'));

        $individual = 'checked' === ($c['be_seo_checks_selection'] ?? '');
        $checks = Ui::panel('Prüfungen',
            Ui::row('Prüfungen &amp; Analysen',
                '<label class="sc-radio"><input type="radio" name="be_seo_checks_selection" value="none" id="seochecks1"' . ($individual ? '' : ' checked') . '> <span>alle Prüfungen durchführen</span></label> '
                . '<label class="sc-radio"><input type="radio" name="be_seo_checks_selection" value="checked" id="seochecks2"' . ($individual ? ' checked' : '') . '> <span>nur ausgewählte Prüfungen durchführen</span></label>')
            . '<div class="sc-checks" id="checks_selection"' . ($individual ? '' : ' hidden') . '>'
            . $t('be_seo_checks_titledesc', 'Seitentitel &amp; -beschreibung') . $t('be_seo_checks_opengraph', 'OpenGraph-Tags') . $t('be_seo_checks_url', 'URL') . $t('be_seo_checks_header', 'Überschriften')
            . $t('be_seo_checks_content', 'Content') . $t('be_seo_checks_links', 'Verlinkungen') . $t('be_seo_checks_images', 'Bilder') . $t('be_seo_checks_density', 'Keyword-Dichte') . $t('be_seo_checks_wdf', 'WDF-Kalkulator')
            . $t('be_seo_checks_technical', 'Technik (noindex, Canonical, Sprache, Viewport, strukturierte Daten)', '', true) . $t('be_seo_checks_bolds', 'Hervorhebungen (bold/strong)', '', true) . $t('be_seo_checks_flesch', 'Flesch-Reading-Wert')
            . '</div>'
            . '<h4 class="sc-subhead">Seite beim Prüfen bereinigen</h4>'
            . $t('be_seo_removeblock_header', '&lt;header&gt;-Blöcke entfernen') . $t('be_seo_removeblock_footer', '&lt;footer&gt;-Blöcke entfernen') . $t('be_seo_removeblock_nav', '&lt;nav&gt;-Blöcke entfernen'));

        $words = [];
        foreach ([10, 20, 30] as $i) {
            $words[$i] = (string) $i;
        }
        $stopwords = array_key_exists('be_seo_wdf_stopwords', $c) ? (string) $c['be_seo_wdf_stopwords'] : trim((string) File::get(SeocheckupAddon::instance()->getPath('data/stopwords.txt')));
        $wdf = Ui::panel('WDF (Wortverteilung)',
            Ui::row('Stopwörter', '<textarea class="rex-input" name="be_seo_wdf_stopwords" id="be_seo_wdf_stopwords" rows="8">' . escape($stopwords) . '</textarea>', 'Hinterlegen Sie Ihre Stopwörter zeilenweise getrennt (je Zeile ein Stopwort).', 'be_seo_wdf_stopwords')
            . Ui::row('Anz. Wörter in WDF-Übersicht', Ui::select('be_seo_wdf_countwords', $words, (string) ((int) ($c['be_seo_wdf_countwords'] ?? 0) ?: 20)), '', 'be_seo_wdf_countwords')
            . $t('be_seo_wdf_skipshortwords', 'Wörter mit weniger als 4 Zeichen auslassen'));
        $limits = Ui::panel('Grenzwerte',
            $n('be_seo_title_maxpx', 'Seitentitel: Breite in der Suche', 'px max.', 600, 'Google kürzt nach Breite in Pixeln, nicht nach Zeichen.')
            . $n('be_seo_desc_maxpx', 'Beschreibung: Breite je Zeile', 'px', 600) . $n('be_seo_desc_lines', 'Beschreibung: Zeilen', 'Zeilen', 2, '', 1)
            . $n('be_seo_title_min', 'Seitentitel: Mindestlänge', 'Zeichen', 50, '', 3) . $n('be_seo_desc_min', 'Beschreibung: Mindestlänge', 'Zeichen', 130, '', 3)
            . $n('be_seo_title_words', 'Anz. Wörter Seitentitel', 'Wörter', 0, '', 2) . $n('be_seo_desc_words', 'Anz. Wörter Seitenbeschreibung', 'Wörter', 0, '', 2)
            . $n('be_seo_content_words', 'Anz. Wörter Content', 'Wörter', 300) . $n('be_seo_links', 'Anz. interne Verlinkungen', 'Links', 3, '', 2)
            . $n('be_seo_url_max', 'Länge der URL', 'Zeichen', 55, '', 3) . $n('be_seo_url_depths', 'URL-Verzeichnistiefe', 'Ebenen', 3, '', 2)
            . $n('be_seo_density_max', 'Keyword-Dichte: Warnung ab', '%', 4, 'Nur eine Warnung bei zu hoher Dichte.', 2));

        $footer = '<div class="sc-foot-save">' . $save . '</div>';
        $body = '<div class="sc-cols">' . '<div class="sc-col">' . $sidebar . '</div><div class="sc-col">' . $intervals . '</div></div>'
            . Ui::panel('Übersicht und Prüfungen', '<div class="sc-cols"><div class="sc-col">' . $overview . '</div><div class="sc-col">' . $checks . '</div></div>', $footer, SectionVariant::Success)
            . Ui::panel('Vorgaben WDF &amp; Grenzwerte', '<div class="sc-cols"><div class="sc-col">' . $wdf . '</div><div class="sc-col">' . $limits . '</div></div>', $footer, SectionVariant::Success);

        return '<form method="post" action="' . escape(Url::currentBackendPage()) . '" class="sc-config">' . Ui::csrf()->getHiddenField() . $body . '</form>';
    }
}
