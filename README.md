# image_ki_marker – KI-Kennzeichnung für Bilder

Kennzeichnet Bilder im Medienpool, die mit KI erstellt oder verändert wurden – mit einem deutschen Hinweis **direkt im Bild** und einer automatischen Ergänzung des Alt-Textes.

## Funktionen

- **Medienpool-Feld „KI-Kennzeichnung“** (`med_ki_status`) mit vier Auswahlmöglichkeiten:

  | Auswahl | Hinweis im Bild |
  |---|---|
  | Nicht notwendig (Standard) | kein Hinweis (rein technische Optimierung wie Licht, Schärfe, Farbe, Zuschnitt, Freistellen – egal mit welchem Programm) |
  | Hintergrund KI-generiert | „Hintergrund KI-generiert“ |
  | Teilweise mit KI verändert | „Mit KI verändert“ |
  | Vollständig KI-generiert | „KI-generiert“ |

- **Hinweis im Bild:** Der Media Manager baut den Text in jede ausgelieferte Bildgröße ein (Effekt `ki_marker`). Er ist Teil des Bildes, kann also nicht von Bannern oder Cookie-Hinweisen verdeckt werden und bleibt beim Herunterladen des ausgelieferten Bildes erhalten.
- **Immer zuletzt:** Der Effekt wird ans Ende der Effektkette **jedes** Medientyps gehängt, auch bei Typen ohne eigene Effekte. Er greift also nach Zuschnitt (z. B. Fokuspunkt), Skalierung und Formatwechsel und kennt die Größe des fertigen Bildes.
- **Größe:** richtet sich nach der Breite des fertigen Bildes und ist so gewählt, dass der Hinweis auf dem Bildschirm überall etwa gleich groß ist (wie das ©-Badge). Es gibt keine Ausnahmen: Jedes gekennzeichnete Bild, das durch einen Medientyp läuft (auch kleine Bilder und Backend-Vorschauen), bekommt den Hinweis; bei sehr kleinen Bildern wird die Schrift verkleinert, damit der Hinweis in die Bildbreite passt.
- **Alt-Text:** Beim Speichern im Medienpool wird die Beschreibung (`med_description`) um „ – <Hinweis>“ ergänzt, bei geänderter Auswahl ersetzt und bei „Nicht notwendig“ wieder bereinigt.
- **Cache:** Beim Speichern wird der Media-Manager-Cache der Datei geleert.

## Backend

Menüpunkt **KI-Kennzeichnung** (nur Admins):

- **Übersicht** – Zahl der Bilder im Medienpool, Zahl und Anteil je Kennzeichnung, gekennzeichnete Bilder ohne Alt-Text, Liste der gekennzeichneten Bilder mit Vorschau, Link in den Medienpool und Filter je Kennzeichnung.
- **Einstellungen** – Position (vier Ecken), Größe (Klein/Normal/Groß), Farben (weiße Fläche mit schwarzer Schrift oder schwarze Fläche mit weißer Schrift) und Deckkraft der Fläche. Beim Speichern werden die Bild-Adressen der gekennzeichneten Bilder automatisch erneuert.
- **Wartung** – Knopf „Bild-URLs erneuern (Buster)“.
- **Hilfe** – diese Anleitung.

## Installation

1. Ordner `image_ki_marker` nach `redaxo/src/addons/` kopieren.
2. Im Backend unter *AddOns* installieren und aktivieren (oder `php redaxo/bin/console package:install image_ki_marker` und `package:activate`).
3. Die Installation legt das Feld `med_ki_status` an, falls es fehlt.

Voraussetzungen: REDAXO ≥ 5.15, PHP ≥ 8.1 mit GD und FreeType, AddOns `mediapool`, `metainfo`, `media_manager`. Das Base-AddOn wird nicht benötigt; der Ordner lässt sich später unverändert in ein anderes AddOn übernehmen (Namespace `ImageKiMarker`).

## Browser-Cache und „Buster“

Der Media Manager liefert Bilder ein Jahr lang als `immutable` aus. Die Adresse eines Bildes ändert sich nur über `?buster=…` (= Änderungsdatum der Datei im Medienpool). Beim Ändern der Kennzeichnung im Medienpool, beim Speichern der Einstellungen und beim Installieren/Aktualisieren des AddOns werden die Buster der gekennzeichneten Bilder automatisch erneuert. In allen anderen Fällen (z. B. Änderungen am Code) hilft der Knopf auf der Seite *Wartung*.

## Grenzen

- Wirkt nur auf Bilder, die über den Media Manager ausgeliefert werden (`/media/<Typ>/<Datei>`). Die Originaldatei unter `/media/<Datei>` bleibt ohne Hinweis.
- Die Texte der Hinweise sind fest, weil sie auch im Alt-Text stehen und dort wiedererkannt werden müssen.
- Schrift: eine auf dem Server vorhandene serifenlose Fettschrift (Liberation Sans, Nimbus Sans, DejaVu Sans, Arial); gibt es keine, wird die mitgelieferte DejaVu Sans Bold verwendet (`assets/fonts/LICENSE-DejaVu.txt`).
- Deinstallation behält das Feld `med_ki_status` (die Angaben gehen nicht verloren).

## Technik

- Effekt: `rex_effect_ki_marker` (Media Manager), angehängt über den Extension Point `MEDIA_MANAGER_FILTERSET` (LATE).
- Alt-Text und Cache: Extension Points `MEDIA_ADDED` und `MEDIA_UPDATED`.
- Hilfsklasse: `ImageKiMarker\Marker` (Status, Texte, Alt-Text, Statistik, `renewBusters()`).

## Lizenz

MIT, siehe `LICENSE.md`.
