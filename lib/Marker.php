<?php

namespace FriendsOfRedaxo\ImageKiMarker;

use rex;
use rex_addon;
use rex_i18n;
use rex_media_cache;
use rex_media_manager;
use rex_sql;

use function count;

use const PATHINFO_EXTENSION;

/**
 * Hilfsfunktionen: Status eines Bildes, Label-Texte, Alt-Text.
 */
final class Marker
{
    public const FIELD = 'med_ki_status';

    /** Auswahl im Medienpool (Schlüssel => Beschriftung im Formular). */
    public const OPTIONS = [
        'none' => 'Nicht notwendig',
        'background' => 'Hintergrund KI-generiert',
        'partial' => 'Teilweise mit KI verändert',
        'full' => 'Vollständig KI-generiert',
    ];

    /** Sichtbarer Text im Bild und im Alt-Text; „none“ hat kein Label. */
    public const LABELS = [
        'background' => 'Hintergrund KI-generiert',
        'partial' => 'Mit KI verändert',
        'full' => 'KI-generiert',
    ];

    public const POSITIONS = [
        'bottom-right' => 'Unten rechts',
        'bottom-left' => 'Unten links',
        'top-right' => 'Oben rechts',
        'top-left' => 'Oben links',
    ];

    /** Farbschemata: Fläche und Schrift gehören zusammen (immer gut lesbar). */
    public const SCHEMES = [
        'light' => 'Weiße Fläche, schwarze Schrift',
        'dark' => 'Schwarze Fläche, weiße Schrift',
        'custom' => 'Eigene Farben',
    ];

    /** Mindestkontrast (WCAG 2.2, AA für normalen Text). */
    public const MIN_CONTRAST = 4.5;

    /** Schriftgröße relativ zur Grundgröße (Einstellung). */
    public const SIZES = [
        'small' => 'Klein',
        'normal' => 'Normal',
        'large' => 'Groß',
    ];
    private const SIZE_FACTORS = ['small' => 0.8, 'normal' => 1.0, 'large' => 1.25];

    /** Nur für die Seite „Ausgabebeispiel“: erzwingt einen Status, ohne die Datenbank zu ändern. */
    public static ?string $previewStatus = null;

    public static function label(string $status): string
    {
        return self::LABELS[$status] ?? '';
    }

    /** Übersetzter Text des Backends (Schlüssel ohne Präfix). */
    public static function msg(string $key, string ...$params): string
    {
        return rex_i18n::msg('image_ki_marker_' . $key, ...$params);
    }

    /** Übersetzte Bezeichnung einer Kennzeichnung (none|background|partial|full) für das Backend. */
    public static function optionLabel(string $status): string
    {
        return self::msg('option_' . $status);
    }

    /** @param array<string, string> $items @return array<string, string> Schlüssel => übersetzte Bezeichnung (Gruppe: pos, scheme, size) */
    public static function translated(string $group, array $items): array
    {
        $out = [];
        foreach ($items as $key => $unused) {
            $out[$key] = self::msg($group . '_' . $key);
        }
        return $out;
    }

    /** Status einer Datei direkt aus der Datenbank (ohne Cache), „none“ wenn nichts gesetzt ist. */
    public static function statusOf(string $filename): string
    {
        if (null !== self::$previewStatus) {
            return self::$previewStatus;
        }
        $rows = rex_sql::factory()->getArray('SELECT `' . self::FIELD . '` AS s FROM ' . rex::getTable('media') . ' WHERE filename = ? LIMIT 1', [$filename]);
        $s = (string) ($rows[0]['s'] ?? 'none');
        return isset(self::LABELS[$s]) ? $s : 'none';
    }

    /** Alt-Text ohne ein früher angehängtes Label. */
    public static function stripLabel(string $text): string
    {
        $labels = array_map('preg_quote', array_values(self::LABELS), array_fill(0, count(self::LABELS), '~'));
        return trim((string) preg_replace('~(?:\s+[–-]\s+|^)(?:' . implode('|', $labels) . ')$~u', '', trim($text)));
    }

    /** Alt-Text, ergänzt um das Label (oder bereinigt, wenn es keins mehr gibt). */
    public static function altWith(string $text, string $status): string
    {
        $base = self::stripLabel($text);
        $label = self::label($status);
        if ('' === $label) {
            return $base;
        }
        return '' === $base ? $label : $base . ' – ' . $label;
    }

    /** Anzahl der gekennzeichneten Bilder (Status ungleich „Nicht notwendig“). */
    public static function countMarked(): int
    {
        $rows = rex_sql::factory()->getArray('SELECT COUNT(*) AS c FROM ' . rex::getTable('media') . ' WHERE `' . self::FIELD . '` IN (\'background\', \'partial\', \'full\')');
        return (int) ($rows[0]['c'] ?? 0);
    }

    /**
     * Erneuert die Buster der gekennzeichneten Bilder: Änderungsdatum auf jetzt setzen (daraus bildet sich ?buster=… in den Bild-URLs)
     * und den Media-Manager-Cache leeren. So laden Browser, die ein Bild ein Jahr lang als „immutable“ gespeichert haben, die neue Version.
     * @return int Anzahl der erneuerten Bilder
     */
    public static function renewBusters(): int
    {
        $files = array_column(rex_sql::factory()->getArray('SELECT filename FROM ' . rex::getTable('media') . ' WHERE `' . self::FIELD . '` IN (\'background\', \'partial\', \'full\')'), 'filename');
        if ($files) {
            $u = rex_sql::factory();
            $u->setQuery('UPDATE ' . rex::getTable('media') . ' SET updatedate = ? WHERE `' . self::FIELD . '` IN (\'background\', \'partial\', \'full\')', [date('Y-m-d H:i:s')]);
        }
        rex_media_manager::deleteCache();
        foreach ($files as $file) {
            rex_media_cache::delete((string) $file);
        }
        return count($files);
    }

    /** Position des Hinweises (Einstellung). */
    public static function position(): string
    {
        $pos = (string) rex_addon::get('image_ki_marker')->getConfig('position', 'bottom-right');
        return isset(self::POSITIONS[$pos]) ? $pos : 'bottom-right';
    }

    /** Deckkraft der Fläche in Prozent (Einstellung, 30–100). */
    public static function opacity(): int
    {
        return max(30, min(100, (int) rex_addon::get('image_ki_marker')->getConfig('opacity', 80)));
    }

    /** Farbwert als #rrggbb (klein geschrieben) oder null, wenn ungültig. Erlaubt auch #rgb und Eingabe ohne #. */
    public static function normalizeHex(string $value): ?string
    {
        $v = ltrim(trim($value), '#');
        if (preg_match('/^[0-9a-fA-F]{3}$/', $v)) {
            $v = $v[0] . $v[0] . $v[1] . $v[1] . $v[2] . $v[2];
        }
        return preg_match('/^[0-9a-fA-F]{6}$/', $v) ? '#' . strtolower($v) : null;
    }

    /** Kontrastverhältnis zweier #rrggbb-Farben nach WCAG (1:1 bis 21:1). */
    public static function contrast(string $a, string $b): float
    {
        $lum = static function (string $hex): float {
            $l = 0.0;
            foreach ([[0.2126, 1], [0.7152, 3], [0.0722, 5]] as [$weight, $pos]) {
                $c = hexdec(substr($hex, $pos, 2)) / 255;
                $l += $weight * ($c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4);
            }
            return $l;
        };
        $la = $lum($a);
        $lb = $lum($b);
        return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
    }

    /** Eigene Flächenfarbe (Einstellung), Standard Weiß. */
    public static function customBackground(): string
    {
        return self::normalizeHex((string) rex_addon::get('image_ki_marker')->getConfig('custom_bg', '#ffffff')) ?? '#ffffff';
    }

    /** Eigene Schriftfarbe (Einstellung), Standard Schwarz. */
    public static function customText(): string
    {
        return self::normalizeHex((string) rex_addon::get('image_ki_marker')->getConfig('custom_fg', '#000000')) ?? '#000000';
    }

    /** Farbschema (Einstellung). */
    public static function scheme(): string
    {
        $c = (string) rex_addon::get('image_ki_marker')->getConfig('scheme', 'light');
        return isset(self::SCHEMES[$c]) ? $c : 'light';
    }

    /** Hintergrund des Hinweises: white | black | #rrggbb (aus dem Farbschema). */
    public static function background(): string
    {
        if ('custom' === self::scheme()) {
            return self::customBackground();
        }
        return 'dark' === self::scheme() ? 'black' : 'white';
    }

    /** Textfarbe des Hinweises: black | white | #rrggbb (aus dem Farbschema). */
    public static function textColor(): string
    {
        if ('custom' === self::scheme()) {
            return self::customText();
        }
        return 'dark' === self::scheme() ? 'white' : 'black';
    }

    public static function size(): string
    {
        $c = (string) rex_addon::get('image_ki_marker')->getConfig('size', 'normal');
        return isset(self::SIZES[$c]) ? $c : 'normal';
    }

    public static function sizeFactor(): float
    {
        return self::SIZE_FACTORS[self::size()];
    }

    /** GD-Alphawert (0 = deckend, 127 = durchsichtig) passend zur Deckkraft. */
    public static function alpha(): int
    {
        return (int) round(127 * (1 - self::opacity() / 100));
    }

    /**
     * Zahlen für die Übersicht, in einer einzigen Abfrage über alle Bilder des Medienpools.
     * Alles, was keine gültige Kennzeichnung hat (leer, NULL, unbekannt), zählt als „Nicht notwendig“.
     * @return array{images:int,none:int,background:int,partial:int,full:int,marked:int,marked_without_alt:int}
     */
    public static function stats(): array
    {
        $f = '`' . self::FIELD . '`';
        $row = rex_sql::factory()->getArray(
            'SELECT COUNT(*) AS images,'
            . ' SUM(' . $f . ' = \'background\') AS background,'
            . ' SUM(' . $f . ' = \'partial\') AS partial,'
            . ' SUM(' . $f . ' = \'full\') AS full,'
            . ' SUM(' . $f . ' IN (\'background\', \'partial\', \'full\') AND COALESCE(med_description, \'\') = \'\') AS marked_without_alt'
            . ' FROM ' . rex::getTable('media') . ' WHERE filetype LIKE \'image/%\'',
        )[0] ?? [];
        $n = static fn (string $key): int => (int) ($row[$key] ?? 0);
        $marked = $n('background') + $n('partial') + $n('full');

        return [
            'images' => $n('images'),
            'none' => $n('images') - $marked,
            'background' => $n('background'),
            'partial' => $n('partial'),
            'full' => $n('full'),
            'marked' => $marked,
            'marked_without_alt' => $n('marked_without_alt'),
        ];
    }

    /**
     * Kann der Hinweis in diese Datei eingezeichnet werden? Nur Rasterformate, die GD lesen kann.
     * SVG und andere Formate werden unverändert ausgeliefert (sonst liefert der Media Manager gar kein Bild mehr);
     * der Alt-Text bekommt den Hinweis trotzdem.
     */
    public static function canMark(string $filename): bool
    {
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $types = imagetypes();

        return match ($ext) {
            'jpg', 'jpeg', 'jpe', 'pjpeg' => (bool) ($types & IMG_JPG),
            'png' => (bool) ($types & IMG_PNG),
            'gif' => (bool) ($types & IMG_GIF),
            'webp' => (bool) ($types & IMG_WEBP),
            'avif' => (bool) ($types & IMG_AVIF),
            'bmp' => (bool) ($types & IMG_BMP),
            default => false,
        };
    }
}
