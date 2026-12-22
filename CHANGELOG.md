SEO-CheckUp (REDAXO 6)
======================

Changelog
---------
<b>Version 2.0.0-beta.2</b>
- Neues Recht `seocheckup[sidebar_only]`: nur das Panel in der Sidebar des Artikels, ohne Menüseite, Übersicht, Dubletten und "Alle prüfen" (das Recht `seocheckup[]` schließt die Sidebar weiter ein)
- Änderungen am Artikel werden vermerkt, damit veraltete Ergebnisse erkannt werden (REDAXO 6 setzt das Änderungsdatum nicht bei Inhaltsänderungen)
- Schnittstelle, Liste und Dubletten beachten Sprach- und Strukturrechte; Link-Local-Adressen werden nie abgerufen
- Artikel-Links in Liste und Dubletten öffnen die richtige Sprache

<b>Version 2.0.0-beta.1</b>
- Erste Fassung für REDAXO 6 auf Basis von SEO-CheckUp 1.8.0 (gleiche Prüflogik und Oberfläche)
- Neue Tabelle `rex_seocheckup` für Keyword und Ergebnis je Artikel und Sprache
- Detailansicht als natives Dialogfenster, Texte und Grenzwerte als JSON-Block (keine Inline-Skripte)
- Abruf der Seite über den HTTP-Client von REDAXO; die Adresse kommt aus den Einstellungen, nie aus der Anfrage
- Nicht enthalten: URL-Addon-Modus
