# Changelog

## [1.2.3] - 2026-12-09

### Geändert
- Backend im Stil des upkeep-Dashboards neu gestaltet: Übersicht mit Statusleiste und Kacheln, Einstellungen mit Segment-Auswahl, Schieberegler und Live-Vorschau, Wartung mit Aktionszeile.

## [1.2.2] - 2026-12-09

### Geändert
- Menü- und Seitentitel heißen jetzt „Bilder: KI-Kennzeichnung“, damit klar ist, dass es um Bilder geht.

## [1.2.1] - 2026-12-02

### Geändert
- Keine Ausnahmen mehr: Auch Bilder unter 320 × 160 px und alle Medientypen (auch Backend-Vorschauen wie rex_*, focuspoint_media_detail, mediaplace_thumb, consent_manager_thumbnail) bekommen den Hinweis.
- Sehr kleine Bilder: Schrift wird verkleinert, damit der Hinweis in die Bildbreite passt.

## [1.2.0] - 2026-12-01

### Neu
- Schriftgröße ab 1000 px Bildbreite konstant (Referenz base_1000); zwischen 400 und 1000 px wird übergeblendet.
- Einstellung „Größe“ (Klein 80 %, Normal 100 %, Groß 125 %; Standard Normal).
- Einstellungen: Farben des Hinweises als eine Auswahl (weiße Fläche mit schwarzer Schrift oder schwarze Fläche mit weißer Schrift).

## [1.1.0] - 2026-12-01

### Neu
- Backend-Bereich „KI-Kennzeichnung“ mit Unterseiten Übersicht, Einstellungen, Wartung und Hilfe.
- Übersicht: Zahl der Bilder im Medienpool, Zahl und Anteil je Kennzeichnung, gekennzeichnete Bilder ohne Beschreibung; Liste der gekennzeichneten Bilder (Vorschau, Datei mit Link in den Medienpool, Kennzeichnung, Alt-Text, Änderungsdatum) mit Filter je Kennzeichnung.
- Einstellungen: Position (4 Ecken) und Deckkraft des Hinweises. Beim Speichern werden die Bild-Adressen der gekennzeichneten Bilder automatisch erneuert.
- LICENSE (MIT), README und Hilfe-Seite im Backend.

### Geändert
- Hinweis standardmäßig mit 80 % Deckkraft (leicht durchscheinend).

## [1.0.0] - 2026-12-01

### Neu
- Medienpool-Feld „KI-Kennzeichnung“ (`med_ki_status`) mit den Werten „Nicht notwendig“, „Hintergrund KI-generiert“, „Teilweise mit KI verändert“, „Vollständig KI-generiert“.
- Media-Manager-Effekt `ki_marker`: baut den deutschen Hinweis als Text in eine Bildecke ein. Er wird automatisch ans Ende der Effektkette jedes Medientyps gehängt (auch bei Typen ohne eigene Effekte) und bleibt so beim Herunterladen des ausgelieferten Bildes erhalten. Gestaltung wie das ©-Badge: bündig in der Ecke, helle Fläche, dunkle Schrift; Schriftgröße richtet sich nach der Breite des fertigen Bildes.
- Alt-Text (`med_description`) wird beim Speichern im Medienpool automatisch um den Hinweis ergänzt, ersetzt oder entfernt.
- Media-Manager-Cache der Datei wird beim Speichern geleert; Buster der gekennzeichneten Bilder werden bei Installation/Update erneuert.
- Wartungsseite mit Knopf „Bild-URLs erneuern (Buster)“.
- Schrift: auf dem Server vorhandene serifenlose Fettschrift, sonst mitgelieferte DejaVu Sans Bold.
