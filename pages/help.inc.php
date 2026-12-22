<?php
/*
	Redaxo-Addon SEO-CheckUp
	Verwaltung: Hilfe
	v1.8
	by Falko Müller @ 2019-2026
	package: redaxo5
*/

/** @var rex_addon $this */
?>

<style>
.sc-help h3 { margin-top: 0; }
.sc-help .panel-body > *:last-child { margin-bottom: 0; }
.sc-help dl.sc-defs { margin: 0; }
.sc-help dl.sc-defs dt { font-weight: 600; margin-top: 12px; }
.sc-help dl.sc-defs dt:first-child { margin-top: 0; }
.sc-help dl.sc-defs dd { margin: 2px 0 0; opacity: .85; }
.sc-help details { border-top: 1px solid rgba(128, 128, 128, .25); padding: 10px 0; }
.sc-help details:first-of-type { border-top: 0; padding-top: 0; }
.sc-help summary { cursor: pointer; font-weight: 600; }
.sc-help details p { margin: 8px 0 0; }
.sc-help .sc-pill { display: inline-block; padding: 0 8px; border-radius: 9px; font-size: 11px; font-weight: 600; color: #fff; }
.sc-help .sc-pill.ok { background: #3bb594; } .sc-help .sc-pill.warn { background: #e0a526; } .sc-help .sc-pill.error { background: #d9534f; } .sc-help .sc-pill.info { background: #5791ce; }
</style>

<section class="rex-page-section sc-help">
<div class="row">

	<div class="col-lg-6">

		<div class="panel panel-default">
			<header class="panel-heading"><div class="panel-title">Was macht das Addon?</div></header>
			<div class="panel-body">
				<p>SEO-CheckUp prüft Artikel direkt im Backend auf wichtige SEO-Punkte und zeigt als Ergebnis eine Wertung von 0 bis 100 mit konkreten Hinweisen.</p>
				<p>Geprüft wird die <strong>fertige Seite</strong>, so wie sie ein Besucher oder eine Suchmaschine abruft (inklusive Header, Footer und Quelltext). Deshalb gilt immer die <strong>Liveversion</strong> eines Artikels: Änderungen werden erst nach dem Freigeben der Liveversion sichtbar.</p>
				<p>Optional kann ein <strong>Fokus-Keyword</strong> (der Suchbegriff, auf den der Artikel optimiert wird) hinterlegt werden. Dann prüft das Addon zusätzlich, wo dieser Begriff vorkommt. Mehrere Begriffe werden mit Leerzeichen getrennt und einzeln bewertet.</p>
			</div>
		</div>

		<div class="panel panel-default">
			<header class="panel-heading"><div class="panel-title">Sidebar im Artikel</div></header>
			<div class="panel-body">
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
			</div>
		</div>

		<div class="panel panel-default">
			<header class="panel-heading"><div class="panel-title">Detailansicht</div></header>
			<div class="panel-body">
				<dl class="sc-defs">
					<dt>Übersicht</dt><dd>Alle Befunde, geordnet nach Dringlichkeit, mit Erklärung und Verbesserungsvorschlag.</dd>
					<dt>Inhalt</dt><dd>Überschriften, Wortanzahl, Lesbarkeit (Flesch) und die häufigsten Wörter (WDF). Über "WDF-Liste mit Graph" sehen Sie die Verteilung als Diagramm.</dd>
					<dt>Technik</dt><dd>Robots/noindex, Canonical, Sprache, Viewport, OpenGraph, strukturierte Daten, Abrufdauer und Größe der Seite.</dd>
					<dt>Keyword</dt><dd>Wo kommt das Fokus-Keyword vor (Titel, Beschreibung, H1, URL, Text, Bilder)? Nur sichtbar, wenn ein Keyword hinterlegt ist.</dd>
					<dt>SERP-Vorschau</dt><dd>So erscheint die Seite voraussichtlich bei Google, für Desktop und Mobil. Die Breite von Titel und Beschreibung wird in Pixeln gemessen, weil Google danach kürzt (nicht nach Zeichen). Das Keyword wird fett dargestellt.</dd>
				</dl>
			</div>
		</div>

	</div>

	<div class="col-lg-6">

		<div class="panel panel-default">
			<header class="panel-heading"><div class="panel-title">Übersicht der Artikel</div></header>
			<div class="panel-body">
				<p>Unter "Artikel-CheckUp" sehen Sie alle Artikel mit Wertung, Titel, H1, Wortanzahl und Keyword. Die Liste lässt sich durchsuchen und nach Name oder Wertung sortieren.</p>
				<dl class="sc-defs">
					<dt>Einzelprüfung</dt>
					<dd>Der Aktualisieren-Knopf hinter dem Keyword prüft den einen Artikel.</dd>
					<dt>Alle prüfen</dt>
					<dd>Prüft die Artikel nacheinander, immer nur einen gleichzeitig, mit einstellbarer Pause dazwischen. Fortschritt und Restzeit werden angezeigt, "Stopp" bricht ab, bei wiederholten Serverfehlern hält die Prüfung selbst an. Mit "nur ungeprüfte und veraltete" werden aktuelle Ergebnisse übersprungen.</dd>
					<dt>Doppelte Inhalte</dt>
					<dd>Zeigt Artikel mit identischem Seitentitel, identischer Beschreibung oder identischer H1. Das geschieht aus den gespeicherten Ergebnissen, ohne neue Abrufe. Offline-Artikel und fehlerhafte Ergebnisse zählen nicht mit.</dd>
				</dl>
			</div>
		</div>

		<div class="panel panel-default">
			<header class="panel-heading"><div class="panel-title">Bewertung</div></header>
			<div class="panel-body">
				<p>Jeder Befund hat einen Status:</p>
				<p>
					<span class="sc-pill ok">bestanden</span>
					<span class="sc-pill warn">Hinweis</span>
					<span class="sc-pill error">Fehler</span>
					<span class="sc-pill info">Info</span>
				</p>
				<p>Bestandene Prüfungen zählen voll, Hinweise halb, Fehler nicht. Reine Informationen (zum Beispiel Abrufdauer oder mehrere H1) fließen nicht in die Wertung ein. Gewertet werden nur die Prüfgruppen, die in den Einstellungen aktiv sind.</p>
				<p>Geprüft werden unter anderem: Seitentitel und -beschreibung, OpenGraph, URL, Überschriften, Inhalt und Lesbarkeit, Bilder (Alt-Text, Maße, Lazy-Loading), Links (leere oder nichtssagende Linktexte), Keyword-Verteilung und -Dichte, WDF sowie technische Punkte wie noindex, Canonical, Sprache und strukturierte Daten.</p>
			</div>
		</div>

		<div class="panel panel-default">
			<header class="panel-heading"><div class="panel-title">Schutz des Servers</div></header>
			<div class="panel-body">
				<p>Jede Prüfung ruft die Seite einmal ab. Damit der Server nicht belastet wird, gelten feste Regeln:</p>
				<ul>
					<li>Es läuft immer nur ein Abruf gleichzeitig.</li>
					<li>Derselbe Artikel wird frühestens nach der eingestellten Pause erneut abgerufen.</li>
					<li>Ein Abruf bricht nach wenigen Sekunden ab. Nach Serverfehlern pausiert die Prüfung automatisch 2, 5 und 10 Minuten.</li>
					<li>Die abgerufene Adresse kommt immer aus Redaxo, nie aus der Anfrage.</li>
				</ul>
			</div>
		</div>

		<div class="panel panel-default">
			<header class="panel-heading"><div class="panel-title">Häufige Fragen</div></header>
			<div class="panel-body">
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
					<summary>Was passiert mit Ergebnissen aus Version 1.7?</summary>
					<p>Sie werden nicht übernommen, die Artikel erscheinen als "Noch nicht geprüft". Über "Alle prüfen" lassen sie sich in einem Durchgang neu erfassen. Die Keywords bleiben erhalten.</p>
				</details>
			</div>
		</div>

	</div>

</div>
</section>
