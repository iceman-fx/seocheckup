<?php

namespace IcemanFx\Seocheckup\Backend;

use Redaxo\Core\View\Component\Section;
use Redaxo\Core\View\Html;

/** Hilfeseite: zwei Spalten mit Erklärungen. */
final class HelpPage
{
    public function render(): string
    {
        $columns = [
            [
            ['Was macht das Addon?', <<<'BODY'
<p>SEO-CheckUp prüft Artikel direkt im Backend auf wichtige SEO-Punkte und zeigt als Ergebnis eine Wertung von 0 bis 100 mit konkreten Hinweisen.</p>
<p>Geprüft wird die <strong>fertige Seite</strong>, so wie sie ein Besucher oder eine Suchmaschine abruft (inklusive Header, Footer und Quelltext). Deshalb gilt immer die <strong>Liveversion</strong> eines Artikels: Änderungen werden erst nach dem Freigeben der Liveversion sichtbar.</p>
<p>Optional kann ein <strong>Fokus-Keyword</strong> (der Suchbegriff, auf den der Artikel optimiert wird) hinterlegt werden. Dann prüft das Addon zusätzlich, wo dieser Begriff vorkommt. Mehrere Begriffe werden mit Leerzeichen getrennt und einzeln bewertet.</p>
BODY],
            ['Sidebar im Artikel', <<<'BODY'
<p>Beim Bearbeiten eines Artikels zeigt die Sidebar die Wertung, die wichtigsten Hinweise und die Veränderung gegenüber der letzten Prüfung (besser oder schlechter).</p>
<dl class="sc-defs">
<dt>Beim Öffnen</dt>
<dd>Zuerst erscheint das gespeicherte Ergebnis. Nur wenn der Artikel danach geändert wurde oder das Ergebnis veraltet ist, wird live neu geprüft.</dd>
<dt>Nach einer Änderung</dt>
<dd>Nach dem Speichern eines Blocks prüft das Addon genau einmal (leicht verzögert) und zeigt sofort, ob die Änderung die Wertung verbessert hat.</dd>
<dt>Schalter "Automatisch prüfen"</dt>
<dd>Pro Benutzer gespeichert. Ist er aus, wird nur per Klick auf den Aktualisieren-Knopf geprüft. Standard ist automatisch.</dd>
<dt>Details …</dt>
<dd>Öffnet die ausführliche Ansicht (siehe unten).</dd>
</dl>
BODY],
            ['Detailansicht', <<<'BODY'
<dl class="sc-defs">
<dt>Übersicht</dt><dd>Alle Befunde, geordnet nach Dringlichkeit, mit Erklärung und Verbesserungsvorschlag.</dd>
<dt>Inhalt</dt><dd>Überschriften, Wortanzahl, Lesbarkeit (Flesch) und die häufigsten Wörter (WDF). Über "WDF-Liste mit Graph" sehen Sie die Verteilung als Diagramm.</dd>
<dt>Technik</dt><dd>Robots/noindex, Canonical, Sprache, Viewport, OpenGraph, strukturierte Daten, Abrufdauer und Größe der Seite.</dd>
<dt>Keyword</dt><dd>Wo kommt das Fokus-Keyword vor (Titel, Beschreibung, H1, URL, Text, Bilder)? Nur sichtbar, wenn ein Keyword hinterlegt ist.</dd>
<dt>SERP-Vorschau</dt><dd>So erscheint die Seite voraussichtlich bei Google, für Desktop und Mobil. Die Breite von Titel und Beschreibung wird in Pixeln gemessen, weil Google danach kürzt (nicht nach Zeichen). Das Keyword wird fett dargestellt.</dd>
</dl>
BODY],
            ],
            [
            ['Übersicht der Artikel', <<<'BODY'
<p>Unter "Artikel-CheckUp" sehen Sie alle Artikel mit Wertung, Titel, H1, Wortanzahl und Keyword. Die Liste lässt sich durchsuchen und nach Name oder Wertung sortieren.</p>
<dl class="sc-defs">
<dt>Einzelprüfung</dt>
<dd>Der Aktualisieren-Knopf hinter dem Keyword prüft den einen Artikel.</dd>
<dt>Alle prüfen</dt>
<dd>Prüft die Artikel nacheinander, immer nur einen gleichzeitig, mit einstellbarer Pause dazwischen. Fortschritt und Restzeit werden angezeigt, "Stopp" bricht ab, bei wiederholten Serverfehlern hält die Prüfung selbst an. Mit "nur ungeprüfte und veraltete" werden aktuelle Ergebnisse übersprungen.</dd>
<dt>Doppelte Inhalte</dt>
<dd>Zeigt Artikel mit identischem Seitentitel, identischer Beschreibung oder identischer H1. Das geschieht aus den gespeicherten Ergebnissen, ohne neue Abrufe. Offline-Artikel und fehlerhafte Ergebnisse zählen nicht mit.</dd>
</dl>
BODY],
            ['Bewertung', <<<'BODY'
<p>Jeder Befund hat einen Status:</p>
<p>
<span class="sc-pill ok">bestanden</span>
<span class="sc-pill warn">Hinweis</span>
<span class="sc-pill error">Fehler</span>
<span class="sc-pill info">Info</span>
</p>
<p>Bestandene Prüfungen zählen voll, Hinweise halb, Fehler nicht. Reine Informationen (zum Beispiel Abrufdauer oder mehrere H1) fließen nicht in die Wertung ein. Gewertet werden nur die Prüfgruppen, die in den Einstellungen aktiv sind.</p>
<p>Geprüft werden unter anderem: Seitentitel und -beschreibung, OpenGraph, URL, Überschriften, Inhalt und Lesbarkeit, Bilder (Alt-Text, Maße, Lazy-Loading), Links (leere oder nichtssagende Linktexte), Keyword-Verteilung und -Dichte, WDF sowie technische Punkte wie noindex, Canonical, Sprache und strukturierte Daten.</p>
BODY],
            ['Schutz des Servers', <<<'BODY'
<p>Jede Prüfung ruft die Seite einmal ab. Damit der Server nicht belastet wird, gelten feste Regeln:</p>
<ul>
<li>Es läuft immer nur ein Abruf gleichzeitig.</li>
<li>Derselbe Artikel wird frühestens nach der eingestellten Pause erneut abgerufen.</li>
<li>Ein Abruf bricht nach wenigen Sekunden ab. Nach Serverfehlern pausiert die Prüfung automatisch 2, 5 und 10 Minuten.</li>
<li>Die abgerufene Adresse kommt immer aus Redaxo, nie aus der Anfrage.</li>
</ul>
BODY],
            ['Häufige Fragen', <<<'BODY'
<details>
<summary>Das Ergebnis passt nicht zu meiner Änderung.</summary>
<p>Geprüft wird die Liveversion. Bei einem Artikel mit Arbeitsversion muss diese zuerst als Liveversion freigegeben werden.</p>
</details>
<details>
<summary>Der Artikel wird als "offline" gemeldet.</summary>
<p>Offline-Artikel sind für Besucher nicht abrufbar und werden deshalb nicht live geprüft.</p>
</details>
<details>
<summary>"Der Server hat zuletzt nicht geantwortet."</summary>
<p>Das Addon hat nach einem Fehler eine Schutzpause eingelegt. Nach der angezeigten Zeit können Sie erneut prüfen. Zeigt sich der Fehler dauerhaft, prüfen Sie, ob die Seite von außen erreichbar ist (Passwortschutz, Wartungsmodus, Firewall).</p>
</details>
<details>
<summary>Wo stelle ich Grenzwerte ein?</summary>
<p>Unter "Einstellungen" im Bereich "Grenzwerte": Längen von Titel und Beschreibung, Mindestwortzahl, Anzahl Links, URL-Länge und mehr. Die Pixelgrenzen für die Google-Darstellung stehen ebenfalls dort.</p>
</details>
<details>
					<summary>Gibt es den URL-Addon-Modus?</summary>
					<p>In der Version für REDAXO 6 werden Artikel geprüft. Seiten des URL-Addons sind (noch) nicht enthalten.</p>
				</details>
BODY],
            ],
        ];
        $html = '<div class="sc-help sc-cols">';
        foreach ($columns as $column) {
            $html .= '<div class="sc-col">';
            foreach ($column as [$title, $body]) {
                $html .= new Section($title, body: Html::raw($body), attributes: new \Redaxo\Core\View\HtmlAttributes(['class' => 'sc-help-panel']))->render();
            }
            $html .= '</div>';
        }

        return $html . '</div>';
    }
}
