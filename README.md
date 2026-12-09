# Bilder: KI-Kennzeichnung

Bilder im Medienpool, die mit KI erstellt oder verändert wurden, bekommen einen deutschen Hinweis **direkt im Bild**. Der Alt-Text wird automatisch passend ergänzt.

> **Wichtig: Der Hinweis funktioniert nur bei Bildern, die über den Media Manager (Medientypen/Effekte) ausgeliefert werden**, also unter `/media/<Typ>/<Datei>`. Bilder, die direkt aus `/media/<Datei>` kommen, bleiben ohne Hinweis. In Templates und Modulen müssen Bilder deshalb mit einem Medientyp eingebunden werden.

## So funktioniert es

1. Im **Medienpool** beim Bild das Feld **KI-Kennzeichnung** wählen und speichern.
2. Fertig. Jede Größe, in der die Website das Bild ausliefert, trägt jetzt den Hinweis, und der Alt-Text enthält ihn ebenfalls.

| Auswahl im Medienpool | Hinweis im Bild |
|---|---|
| **Nicht notwendig** (Standard) | kein Hinweis |
| **Hintergrund KI-generiert** | „Hintergrund KI-generiert“ |
| **Teilweise mit KI verändert** | „Mit KI verändert“ |
| **Vollständig KI-generiert** | „KI-generiert“ |

*Nicht notwendig* gilt für rein technische Optimierung wie Licht, Schärfe, Farbe, Zuschnitt oder Freistellen, egal mit welchem Programm.

Der Hinweis ist Teil des Bildes. Banner oder Cookie-Hinweise können ihn nicht verdecken, und er bleibt erhalten, wenn jemand das ausgelieferte Bild herunterlädt.

## Das Backend

Der Menüpunkt **Bilder: KI-Kennzeichnung** ist für Admins und für Benutzer mit dem Recht `image_ki_marker[]` sichtbar. Die Oberfläche gibt es auf Deutsch und Englisch.

### Übersicht
- Statusleiste: wie viele Bilder gekennzeichnet sind. Sie wird orange, wenn bei gekennzeichneten Bildern die Beschreibung (Alt-Text) fehlt.
- Vier Kacheln: Zahl und Anteil je Kennzeichnung. Über „Anzeigen“ wird die Liste gefiltert.
- Liste der gekennzeichneten Bilder mit Vorschau, Link in den Medienpool, Kennzeichnung, Alt-Text und Änderungsdatum.

### Ausgabebeispiel
Ohne Auswahl zeigt die Seite ein mitgeliefertes Beispielbild (eine gezeichnete Landschaft, `assets/example.jpg`), das nicht im Medienpool liegt. Bild über den Medienpool-Picker wählen, den Hinweis (Hintergrund, teilweise, vollständig) und einen Medientyp einstellen. Die Seite zeigt, wie das Bild mit dem Hinweis aus diesem Medientyp herauskommt, mit Größe und Dateigewicht. Das ist praktisch, um nach einer Änderung an Medientypen oder Einstellungen die Ausgaben zu prüfen. Es wird nichts gespeichert: Das Bild im Medienpool bleibt unverändert, gerendert wird in einem eigenen Temp-Cache.

### Einstellungen
Die Vorschau oben zeigt jede Änderung sofort.

- **Position:** eine der vier Ecken. Das ©-Badge der Website steht meist unten links, „Unten rechts“ vermeidet Überschneidungen.
- **Farben:** Weiße Fläche mit schwarzer Schrift, schwarze Fläche mit weißer Schrift oder **Eigene Farben**.
- **Größe:** Klein, Normal oder Groß.
- **Deckkraft der Fläche:** 30 bis 100 %. Unter 60 % kann die Lesbarkeit je nach Bild leiden.
- **Alt-Text-Feld:** Medienpool-Feld, in das der Hinweis als Text übernommen wird. „Automatisch“ nimmt `med_alt`, falls vorhanden (z. B. von MediaPlace), sonst `med_description`. Zur Auswahl stehen alle Text- und Textarea-Felder der Metainfo für Medien. Gibt es kein passendes Feld, wird der Hinweis nur ins Bild eingezeichnet; die Übersicht weist darauf hin. Bilder, die als dekorativ gekennzeichnet sind (`med_alt_decorative`), bekommen keinen Hinweis im Alt-Text.

Beim Speichern werden die Bild-Adressen der gekennzeichneten Bilder erneuert, damit die Änderung sofort überall sichtbar ist.

#### Eigene Farben und Barrierefreiheit
Bei „Eigene Farben“ gibst du Farbwerte für Fläche und Schrift ein (`#1d3557`, `#fff` oder ohne `#`) oder wählst sie im Farbfeld. Der Kontrast nach WCAG wird sofort geprüft:

- **Ab 4,5 : 1** (AA) ist die Kombination in Ordnung, ab 7 : 1 (AAA) sehr gut.
- **Darunter** wird die Kombination nicht gespeichert. Das prüft auch der Server, nicht nur die Seite im Browser.
- Bei einer Deckkraft unter 90 % erscheint ein Warnhinweis. Dann scheint das Bild durch die Fläche, und der echte Kontrast kann je nach Bild niedriger sein als der angezeigte. Geprüft wird immer gegen die reine Flächenfarbe.

### Hilfe
Die Hilfe hat drei Seiten: **Anleitung** (diese Seite), **Changelog** und **Lizenz**.

### Wartung
Der Knopf **Bild-URLs erneuern (Buster)** setzt das Änderungsdatum aller gekennzeichneten Bilder auf jetzt und leert den Media-Manager-Cache. Das ist nur nötig, wenn sich etwas ändert, das das AddOn nicht selbst bemerkt, zum Beispiel nach einer Änderung am Code des Effekts.

## Installation

1. Ordner `image_ki_marker` nach `redaxo/src/addons/` kopieren.
2. Im Backend unter *AddOns* installieren und aktivieren (oder `php redaxo/bin/console package:install image_ki_marker` und danach `package:activate`).
3. Die Installation legt das Medienpool-Feld `med_ki_status` an, falls es fehlt.

**Voraussetzungen:** REDAXO ab 5.15, PHP ab 8.1 mit GD und FreeType, die AddOns `mediapool`, `metainfo` und `media_manager`. Andere AddOns (auch `focuspoint`) werden nicht benötigt.

## Gut zu wissen

- **Browser-Cache:** Der Media Manager liefert Bilder ein Jahr lang als „unveränderlich“ aus. Die Adresse ändert sich nur über `?buster=…`, das aus dem Änderungsdatum der Datei entsteht. Beim Ändern der Kennzeichnung, beim Speichern der Einstellungen und beim Installieren oder Aktualisieren wird das automatisch erneuert.
- **Nur Media-Manager-Bilder:** Der Hinweis erscheint nur bei Bildern unter `/media/<Typ>/<Datei>`. Die Originaldatei unter `/media/<Datei>` bleibt ohne Hinweis. Der Effekt `ki_marker` hängt sich automatisch an jeden Medientyp, ein eigener Eintrag im Medientyp ist nicht nötig.
- **Feste Texte:** Die drei Hinweistexte lassen sich nicht ändern, weil sie auch im Alt-Text stehen und dort wiedererkannt werden müssen.
- **Formate:** Der Hinweis wird in JPEG, PNG, GIF, WebP, AVIF und BMP eingezeichnet. SVG und andere Formate werden unverändert ausgeliefert, der Hinweis steht dann nur im Alt-Text; die Übersicht zeigt solche Dateien mit „nur im Alt-Text“ an. Animierte GIFs werden beim Einzeichnen zu einem Standbild (erstes Bild), wie bei jedem GD-Effekt des Media Managers.
- **Kleine Bilder:** Es gibt keine Ausnahmen. Auch kleine Bilder und Backend-Vorschauen bekommen den Hinweis, bei sehr kleinen wird die Schrift verkleinert, damit er in die Bildbreite passt.
- **Schrift:** Das AddOn nutzt eine auf dem Server vorhandene serifenlose Fettschrift (Liberation Sans, Nimbus Sans, DejaVu Sans oder Arial). Gibt es keine, kommt die mitgelieferte DejaVu Sans Bold zum Einsatz (`assets/fonts/LICENSE-DejaVu.txt`).
- **Deinstallation:** Das Feld `med_ki_status` bleibt erhalten, die Angaben gehen nicht verloren.

## Für Entwickler

- Effekt `rex_effect_ki_marker`, angehängt über den Extension Point `MEDIA_MANAGER_FILTERSET` (LATE) ans Ende der Effektkette jedes Medientyps. Er greift also nach Zuschnitt, Skalierung und Formatwechsel und kennt die Größe des fertigen Bildes.
- Alt-Text und Cache: Extension Points `MEDIA_ADDED` und `MEDIA_UPDATED`. Feld über `Marker::altField()` (Einstellung, sonst `med_alt`, sonst `med_description`, sonst `null`). Alle Zugriffe auf Spalten der Medientabelle prüfen vorher `Marker::hasColumn()`.
- Hilfsklasse `FriendsOfRedaxo\ImageKiMarker\Marker`: Status, Texte, Alt-Text, Statistik, Farben und Kontrast (`contrast()`, `normalizeHex()`), `renewBusters()`.
- Der Ordner lässt sich unverändert in ein anderes AddOn übernehmen (Namespace `FriendsOfRedaxo\ImageKiMarker`).

## Lizenz

MIT, siehe `LICENSE.md`.

## Autor

[FriendsOfREDAXO](https://github.com/FriendsOfREDAXO)

## Projekt-Lead

* [Oliver Kreischer](https://github.com/olien)

## Credits

Entstanden bei [getaweb](https://getaweb.de). Die Schrift DejaVu Sans Bold liegt unter ihrer eigenen Lizenz bei (`assets/fonts/LICENSE-DejaVu.txt`).
