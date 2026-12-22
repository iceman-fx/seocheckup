SEO-CheckUp für REDAXO 6
========================

Analyse wichtiger SEO-Kriterien der Livedaten eines Artikels, mit Anzeige in der Sidebar des Artikels und in einer Übersicht aller Artikel.

Features
--------
- Schnelltest in der Sidebar: zeigt zuerst das gespeicherte Ergebnis und prüft live nur bei Änderungen (Schalter "Automatisch prüfen" je Benutzer, Anzeige besser/schlechter)
- Detailansicht mit Reitern (Übersicht, Inhalt, Technik, Keyword) und SERP-Vorschau mit echter Pixelbreite (Desktop/Mobil), WDF-Liste mit Graph
- Test auf Fokus-Keyword(s)
- Übersicht aller Artikel mit Suche und Sortierung; "Alle prüfen" als Warteschlange (einzeln, mit Pause, Stopp und Fortschritt)
- Auswertung doppelter Titel, Beschreibungen und H1
- Schutz des Servers: nur ein Abruf gleichzeitig, Pause je Artikel, Zeitlimit, Schutzpause nach Serverfehlern

Installation
------------
Über den Installer von REDAXO 6 (Paket `icemanfx/seocheckup`) oder per Composer.
Der Abruf der Seiten nutzt die Basis-Adresse der Website (`REX_BASE_URL`), sonst den Host der Anfrage. Für Produktivseiten sollte die Basis-Adresse gesetzt sein; Adressen im Link-Local-Bereich (z.B. 169.254.x.x) werden nie abgerufen.

Hinweise
--------
- Geprüft wird die Liveversion eines Artikels.
- Rechte: `seocheckup[]` (Übersicht und Sidebar), `seocheckup[sidebar_only]` (nur die Sidebar im Artikel) und `seocheckup[config]` (Einstellungen).
- Der URL-Addon-Modus der Version für REDAXO 5 ist nicht enthalten.
- Ergebnisse liegen in der Tabelle `rex_seocheckup`. Änderungen am Artikel (Inhalt, Status, Daten) werden dort vermerkt, damit ein Ergebnis als veraltet erkannt wird.
- Artikel und Ergebnisse sind je nach Sprach- und Strukturrechten des Benutzers sichtbar.

Lizenz: MIT
