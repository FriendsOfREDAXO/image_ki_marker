<?php

namespace ImageKiMarker;

use rex;
use rex_addon;
use rex_media_cache;
use rex_media_manager;
use rex_sql;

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

    public static function label(string $status): string
    {
        return self::LABELS[$status] ?? '';
    }

    /** Status einer Datei direkt aus der Datenbank (ohne Cache), „none“ wenn nichts gesetzt ist. */
    public static function statusOf(string $filename): string
    {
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

    public const POSITIONS = [
        'bottom-right' => 'Unten rechts',
        'bottom-left' => 'Unten links',
        'top-right' => 'Oben rechts',
        'top-left' => 'Oben links',
    ];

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

    /** Farbschemata: Fläche und Schrift gehören zusammen (immer gut lesbar). */
    public const SCHEMES = [
        'light' => 'Weiße Fläche, schwarze Schrift',
        'dark' => 'Schwarze Fläche, weiße Schrift',
    ];

    /** Farbschema (Einstellung). */
    public static function scheme(): string
    {
        $c = (string) rex_addon::get('image_ki_marker')->getConfig('scheme', 'light');
        return isset(self::SCHEMES[$c]) ? $c : 'light';
    }

    /** Hintergrund des Hinweises: white | black (aus dem Farbschema). */
    public static function background(): string
    {
        return 'dark' === self::scheme() ? 'black' : 'white';
    }

    /** Textfarbe des Hinweises: black | white (aus dem Farbschema). */
    public static function textColor(): string
    {
        return 'dark' === self::scheme() ? 'white' : 'black';
    }

    /** Schriftgröße relativ zur Grundgröße (Einstellung). */
    public const SIZES = [
        'small' => 'Klein',
        'normal' => 'Normal',
        'large' => 'Groß',
    ];
    private const SIZE_FACTORS = ['small' => 0.8, 'normal' => 1.0, 'large' => 1.25];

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
     * Zahlen für die Übersicht.
     * @return array{images:int,none:int,background:int,partial:int,full:int,marked:int,marked_without_alt:int}
     */
    public static function stats(): array
    {
        $table = rex::getTable('media');
        $sql = rex_sql::factory();
        $images = (int) ($sql->getArray('SELECT COUNT(*) AS c FROM ' . $table . ' WHERE filetype LIKE \'image/%\'')[0]['c'] ?? 0);
        $by = ['none' => 0, 'background' => 0, 'partial' => 0, 'full' => 0];
        foreach ($sql->getArray('SELECT `' . self::FIELD . '` AS s, COUNT(*) AS c FROM ' . $table . ' WHERE filetype LIKE \'image/%\' GROUP BY `' . self::FIELD . '`') as $r) {
            $key = isset($by[(string) $r['s']]) ? (string) $r['s'] : 'none';
            $by[$key] += (int) $r['c'];
        }
        $marked = $by['background'] + $by['partial'] + $by['full'];
        $noAlt = (int) ($sql->getArray('SELECT COUNT(*) AS c FROM ' . $table . ' WHERE `' . self::FIELD . '` IN (\'background\', \'partial\', \'full\') AND (med_description IS NULL OR med_description = \'\')')[0]['c'] ?? 0);
        return ['images' => $images] + $by + ['marked' => $marked, 'marked_without_alt' => $noAlt];
    }
}
