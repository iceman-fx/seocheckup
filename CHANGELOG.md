SEO-CheckUp
===========

Changelog
---------
<b>Version 1.8.1</b>
- Neues Recht `seocheckup[sidebar_only]`: nur das Panel in der Sidebar des Artikels, ohne Menüseite, Übersicht, Dubletten und "Alle prüfen". Das Recht `seocheckup[]` schließt die Sidebar weiter ein.

<b>Version 1.8.0</b>
- Neuer Aufbau mit Klassen (lib/): Abruf, Auswertung, einzelne Prüfgruppen und Speicherung getrennt; das Ergebnis liegt als JSON in der Datenbank (kein `serialize` mehr). Gespeicherte Ergebnisse von 1.7 werden beim nächsten Prüfen ersetzt.
- Sidebar: zeigt zuerst das gespeicherte Ergebnis, prüft live nur bei Änderung des Artikels, veraltetem Stand oder per Klick (nicht mehr bei jedem Öffnen und jedem Neuladen). Schalter "Automatisch prüfen" je Benutzer. Anzeige "besser/schlechter" gegenüber der letzten Prüfung.
- Schutz des Servers: nur ein Abruf gleichzeitig, Pause je Artikel, Zeitlimit, Pause nach Fehlern; die abgerufene Adresse kommt nie aus der Anfrage.
- Detailansicht mit Reitern; SERP-Vorschau mit echter Pixelbreite (Desktop/Mobil); WDF-Liste mit Graph ohne Chart.js.
- Übersicht: Liste wird per API geladen, "Alle prüfen" arbeitet als Warteschlange (einzeln, mit Pause, Stopp und Fortschritt, hält bei Serverproblemen an), Auswertung doppelter Titel/Beschreibungen/H1.
- Neue Prüfungen: noindex/robots (Meta und Header), Canonical, Sprache (lang/hreflang), Viewport, OpenGraph-Bild, strukturierte Daten (JSON-LD), Bildmaße, Linktexte; Abrufdauer und Größe als Information.
- Länge von Titel und Beschreibung wird in Pixeln gemessen (Zeichenwerte nur noch als Mindestlänge); Mehrfach-H1, Keyword-Dichte (nur Warnung bei zu hoch) und URL-Länge/-Tiefe sind nur Hinweise.
- Sicherheit: Einstellungen mit CSRF-Schutz und Werteprüfung; die abgerufene Adresse nutzt den in REDAXO hinterlegten Server (nicht den Host-Header der Anfrage); Ausgaben im Backend durchgehend maskiert; sehr große Ergebnisse werden verkleinert gespeichert; unerwartete Fehler bei der Auswertung werden abgefangen.
- Voraussetzung: PHP 7.4 oder neuer.

<b>Version 1.7.0</b>
- Bugfixing (Scrolling des Modalfenster war nicht mehr möglich; fehlerhafte Übersetzung)

<b>Version 1.6.9</b>
- Ausgabe der Anzahl der gefundenen Bilder
- Bugfixing (Bold/Strong-Länge wurde falsch berechnet)

<b>Version 1.6.8</b>
- unnötige API-Requests vermeiden, wenn im Gridblock editiert wird
- Bugfixing (Fokus-Keyword mit dt. Umlauten wurde teilweise nicht korrekt geprüft)
- Bugfixing (Prüfung der Position des Fokus-Keyword von "exakt" auf "Teilstring" umgestellt)
- kleinere optische Anpassungen

<b>Version 1.6.7</b>
- Aktualisierung SERP-Snippet

<b>Version 1.6.6</b>
- PHP8.1 Anpassungen

<b>Version 1.6.5</b>
- Bugfixing (https wurde nicht korrekt bei URLs ausgelesen)

<b>Version 1.6.4</b>
- Bugfixing Rückgabe Analyse-Farbe

<b>Version 1.6.3</b>
- DarkMode für manuelle Theme-Auswahl hinzugefügt

<b>Version 1.6.2</b>
- Fix: Loadingspinnerproblem in Rex5.13

<b>Version 1.6.1</b>
- Korrektur DarkMode

<b>Version 1.6</b>
- Anpassung für DarkMode
- Designanpassungen
- Bugfixing Prüfung yRewrite-Daten
- Standard Title-Länge in den Einstellungen angepasst

<b>Version 1.5</b>
- neuer CheckUp für URLs des URL-Addons (v2)
- optionaler Korrekturabzug für Content-Wortzählung
- Abfrage auf 404-Statuscode
- Anpassung Design an Redaxo 5.12
- kleinere Bugfixes

<b>Version 1.4.7</b>
- Bugfixing Anzeige Flesch-Wert

<b>Version 1.4.6</b>
- Bugfixing index-Notice

<b>Version 1.4.5</b>
- mehrere Focus-Keywords prüfbar
- Bugfixing Javascript

<b>Version 1.4.1</b>
- Reihenfolge in Sidebar anpassbar

<b>Version 1.4</b>
- Neue Analysen (WDF-Kalkulator, Position des Fokus-Keywords, erweiterte H1-Prüfungen)
- Auswahl der gewünschten Prüfungen/Analysen
- Auswahl zusätzlicher Ausgaben im Artikel-CheckUp und in der Sidebar
- Unterstützung des Hyphenator-Addons
- Bugfixing Verlinkungen
- Designoptimierung/Codeoptimierung

Hinweis: Bitte die Konfiguration nach Update auf v1.4 prüfen und speichern.

<b>Version 1.3.5</b>
- Codeoptimierung/Bugfixing

<b>Version 1.3.4</b>
- Neue Analyse: bold/strong-Tags
- Anpassung der SERP-Snippet-Vorschau auf aktuelle Google-Ausgabe
- FAQs in der Hilfe hinzugefügt
- Bugfixing Darstellungsfehler

<b>Version 1.3.3</b>
- Bugfixing Zeichenlängenberechnung

<b>Version 1.3.2</b>
- Bugfixing Darstellungsfehler Meldungen & SERP-Snippet

<b>Version 1.3.1</b>
- Bugfixing On/Offline-Artikel

<b>Version 1.3</b>
- UI-Optimierung
- Offlineartikel werden nicht per Standard in Artikel-CheckUp-Liste aufgeführt

<b>Version 1.2.1</b>
- Codeoptimierung/Bugfixing

<b>Version 1.2</b>
- Integration weiterer Analysen (Überschriftenstruktur, Verlinkungen, URL-Länge/-Tiefe)
- Codeoptimierung/Bugfixing

<b>Version 1.1.3</b>
- Designoptimierung Sidebar-Ansicht

<b>Version 1.1.2</b>
- Umstellung auf rex_socket zum Auslesen der Seite

<b>Version 1.1.1</b>
- Codeoptimierung/Bugfixing

<b>Version 1.1</b>
- Designoptimierung
- Performanceoptimierung
- Artikelübersicht mit CheckUp-Funktion und Mehrsprachigkeit
- Integration weiterer Analysen (Flesch, Bilder, H1/Titel im Content, Wortanzahl im Titel/Beschreibung)
- Einstellung für Sidebar-Anzeigemodus

<b>Version 1.0</b>
- Erste Version mit SEO-CheckUp direkt in der Sidebar
- Grundlegende Prüfungen (Seitentitel, Seitenbeschreibung, OpenGraph, H1, Contentlänge, Fokus-Keyword)
- SERP-Snippet
- Konfiguration der Analysen