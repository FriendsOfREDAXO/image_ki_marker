# Changelog

Alle wichtigen Änderungen am AddOn. Neueste Version zuerst.

## [1.2.6] - 2026-12-10

### Behoben
- **Update aus Version 1.2.0 bis 1.2.3 brach ab** mit „Class `FriendsOfRedaxo\ImageKiMarker\Marker` not found“ (`install.php`). Die Klasse hat seit 1.2.4 einen neuen Namespace, und beim Update läuft die neue `install.php` im Ordner `.new.image_ki_marker`, dessen Klassen noch nicht automatisch geladen werden. Die `install.php` lädt die Klasse jetzt bei Bedarf selbst. Updates ab 1.2.4 waren nicht betroffen.

## [1.2.5] - 2026-12-09

### Neu
- **Alt-Text-Feld wählbar** (Einstellungen): Der Hinweis wird in das gewählte Medienpool-Textfeld übernommen. Ohne Auswahl wird `med_alt` genommen, falls vorhanden, sonst `med_description`. Bestehende Installationen behalten beim Update `med_description`.
- **Dekorative Bilder** (`med_alt_decorative`, z. B. von MediaPlace): Der Hinweis kommt nicht in den Alt-Text, eine dekorative Kennzeichnung bleibt respektiert. In der Übersicht steht „dekorativ“ statt „fehlt“.

### Behoben
- **Fehlende Felder führten zu SQL-Fehlern:** `med_description` ist kein festes Feld des Medienpools, sondern ein Standardfeld der Metainfo und fehlt auf manchen Installationen. Dann scheiterte jedes Hochladen und Speichern im Medienpool, und die Übersicht brach ab. Alle Zugriffe prüfen jetzt, ob die Spalten vorhanden sind. Fehlt das Alt-Text-Feld, wird der Hinweis nur ins Bild eingezeichnet, und die Übersicht weist darauf hin. Fehlt `med_ki_status`, werden Bilder unverändert ausgeliefert, und die Übersicht bittet um Neuinstallation.
- **SVG-Bilder wurden nicht mehr ausgeliefert**, sobald sie gekennzeichnet waren: Der Media Manager antwortete mit 404, auch in Medientypen, die SVGs sonst unverändert durchreichen. Der Hinweis wird jetzt nur in Rasterformate eingezeichnet, die GD verarbeiten kann (JPEG, PNG, GIF, WebP, AVIF, BMP). Andere Formate werden unverändert ausgeliefert; der Alt-Text bekommt den Hinweis weiterhin.
- Übersicht: Ein einzelnes gekennzeichnetes Bild unter Tausenden erschien als „0 % der Bilder“. Jetzt steht dort „< 1 %“.
- Einstellungen: Fehlte die Größe im Formular, wurde „Klein“ statt des Standards „Normal“ gespeichert.

### Geändert
- Übersicht: Die Zahlen kommen aus einer einzigen Abfrage statt aus drei Abfragen und einer Schleife. „Ohne Alt-Text“ zählt jetzt wie die übrigen Zahlen nur Bilder und nutzt das gewählte Alt-Text-Feld. Die Spalte nennt das Feld.
- Übersicht: Gekennzeichnete Dateien, in die kein Hinweis eingezeichnet werden kann (z. B. SVG), sind in der Liste markiert („nur im Alt-Text“).

## [1.2.4] - 2026-12-09

### Neu
- **Eigene Farben** für Fläche und Schrift (Farbfeld oder Hex-Wert wie `#1d3557`, `#fff`). Der Kontrast nach WCAG wird beim Eingeben sofort angezeigt; Kombinationen unter 4,5 : 1 (AA) lassen sich nicht speichern, auch serverseitig nicht. Bei einer Deckkraft unter 90 % gibt es einen Warnhinweis.
- Neue Seite **Ausgabebeispiel**: Bild über den Medienpool-Picker und einen Medientyp wählen und sehen, wie es mit dem Hinweis herauskommt. Es wird nichts gespeichert; gerendert wird in einem eigenen Temp-Cache.
- Anleitung (Hilfe-Seite) und Changelog neu geschrieben.
- Entwicklung: `composer.json` und `.php-cs-fixer.dist.php` (REDAXO-Code-Stil, `composer cs-dry` / `composer cs-fix`), GitHub-Workflow zum Veröffentlichen im REDAXO-Installer bei jedem Release.

### Geändert
- **Umstellung auf die FriendsOfREDAXO-Konventionen:**
  - Namespace `FriendsOfRedaxo\ImageKiMarker`, Lizenz und Autor „Friends Of REDAXO“, `supportpage` auf das FOR-Repository.
  - Eigenes Recht `image_ki_marker[]` statt „nur Admin“ (Admins haben es automatisch).
  - Alle Backend-Texte in Sprachdateien: `de_de` und `en_gb`. Die Hinweistexte im Bild bleiben bewusst deutsch.
  - Neue `update.php` und `installer_ignore` in der `package.yml`; README mit Autor, Projekt-Lead und Credits.
- Ausgabebeispiel: ohne Bildauswahl wird ein mitgeliefertes Beispielbild gezeigt (nicht im Medienpool) statt eines zufälligen Bildes der Website.
- Hilfe: eigene Unterseiten **Anleitung**, **Changelog** und **Lizenz**.
- Ausgabebeispiel: Bilder in Originalgröße; sind sie größer als der Anzeigebereich, öffnet ein Klick das Bild in Originalgröße in einem Fenster (Lightbox). Hinweis als Segment-Auswahl, Medientyp als durchsuchbare Auswahl mit „Bitte wählen“ (kein „Alle Medientypen“ mehr), Anzeige beim Ändern.
- Einstellungen: Position, Farben und Größe als Segment-Auswahl, Deckkraft als Schieberegler, Speichern-Button rechts.
- Übersicht: die vier Kacheln sind gleich breit (je ein Viertel; auf Tablets zwei, auf Smartphones eine pro Zeile).
- Wartung: die Erklärung steht immer sichtbar und größer unter der Aktion.
- Die Prozentangabe neben dem Deckkraft-Regler ist auf dunklem Backend lesbar.

## [1.2.3] - 2026-12-09

### Geändert
- Backend im Stil des upkeep-Dashboards neu gestaltet: Übersicht mit Statusleiste und Kacheln, Einstellungen mit Live-Vorschau, Wartung mit Aktionszeile.

## [1.2.2] - 2026-12-09

### Geändert
- Menü- und Seitentitel heißen jetzt „Bilder: KI-Kennzeichnung“, damit klar ist, dass es um Bilder geht.

## [1.2.1] - 2026-12-02

### Geändert
- Keine Ausnahmen mehr: Auch Bilder unter 320 × 160 px und alle Medientypen (auch Backend-Vorschauen wie rex_*, focuspoint_media_detail, mediaplace_thumb, consent_manager_thumbnail) bekommen den Hinweis.
- Sehr kleine Bilder: Die Schrift wird verkleinert, damit der Hinweis in die Bildbreite passt.

## [1.2.0] - 2026-12-01

### Neu
- Einstellung „Größe“ (Klein 80 %, Normal 100 %, Groß 125 %; Standard Normal).
- Farben des Hinweises als eine Auswahl: weiße Fläche mit schwarzer Schrift oder schwarze Fläche mit weißer Schrift.

### Geändert
- Schriftgröße ab 1000 px Bildbreite konstant; zwischen 400 und 1000 px wird übergeblendet.

## [1.1.0] - 2026-12-01

### Neu
- Backend-Bereich mit den Seiten Übersicht, Einstellungen, Wartung und Hilfe.
- Übersicht: Zahl der Bilder, Zahl und Anteil je Kennzeichnung, gekennzeichnete Bilder ohne Alt-Text, Liste der gekennzeichneten Bilder (Vorschau, Link in den Medienpool, Filter je Kennzeichnung).
- Einstellungen: Position (vier Ecken) und Deckkraft. Beim Speichern werden die Bild-Adressen der gekennzeichneten Bilder automatisch erneuert.
- LICENSE (MIT), README und Hilfe-Seite im Backend.

### Geändert
- Der Hinweis hat standardmäßig 80 % Deckkraft (leicht durchscheinend).

## [1.0.0] - 2026-12-01

### Neu
- Medienpool-Feld „KI-Kennzeichnung“ (`med_ki_status`) mit „Nicht notwendig“, „Hintergrund KI-generiert“, „Teilweise mit KI verändert“ und „Vollständig KI-generiert“.
- Media-Manager-Effekt `ki_marker`: baut den deutschen Hinweis als Text in eine Bildecke ein. Er hängt automatisch am Ende der Effektkette jedes Medientyps, auch bei Typen ohne eigene Effekte, und bleibt beim Herunterladen des ausgelieferten Bildes erhalten. Gestaltung wie das ©-Badge; die Schriftgröße richtet sich nach der Breite des fertigen Bildes.
- Der Alt-Text (`med_description`) wird beim Speichern im Medienpool automatisch um den Hinweis ergänzt, ersetzt oder entfernt.
- Der Media-Manager-Cache der Datei wird beim Speichern geleert; die Buster der gekennzeichneten Bilder werden bei Installation und Update erneuert.
- Wartungsseite mit dem Knopf „Bild-URLs erneuern (Buster)“.
- Schrift: eine auf dem Server vorhandene serifenlose Fettschrift, sonst die mitgelieferte DejaVu Sans Bold.
