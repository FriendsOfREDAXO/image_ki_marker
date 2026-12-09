<?php

/**
 * image_ki_marker – KI-Kennzeichnung für Bilder im Medienpool.
 *  1. Medienpool-Feld „KI-Kennzeichnung“ (install.php).
 *  2. Ist ein Bild gekennzeichnet, baut der Media Manager das Label in jede ausgelieferte Bildgröße ein (Effekt ki_marker).
 *  3. Beim Speichern im Medienpool wird der Alt-Text (Feld laut Einstellung, sonst med_alt oder med_description) um den Label-Text ergänzt.
 */

use FriendsOfRedaxo\ImageKiMarker\Marker;

rex_media_manager::addEffect('rex_effect_ki_marker');

if (rex::isBackend() && null === rex::getUser()) {
    return;
}

// Datei des aktuellen Media-Manager-Aufrufs merken (der Filterset-Punkt kennt nur den Typ)
$currentFile = '';
rex_extension::register('MEDIA_MANAGER_INIT', static function (rex_extension_point $ep) use (&$currentFile) {
    $currentFile = (string) $ep->getParam('file');
});

// Label an jeden Medientyp anhängen, wenn das Bild gekennzeichnet ist.
// Der Handler läuft mit LATE nach allen anderen Filterset-Handlern und hängt den Effekt ans Ende der Kette: das Label wird also
// NACH allen Effekten des Medientyps gezeichnet (Zuschnitt, Skalierung, Formatwechsel …) und greift bei jedem Medientyp.
// (Die Registrierung muss hier direkt erfolgen: der Media Manager liefert Bilder schon bei PACKAGES_INCLUDED aus.)
rex_extension::register('MEDIA_MANAGER_FILTERSET', static function (rex_extension_point $ep) use (&$currentFile) {
    $set = $ep->getSubject();
    if ('' === $currentFile || !is_array($set) || !Marker::canMark($currentFile)) {
        return $set;
    }
    $label = Marker::label(Marker::statusOf($currentFile));
    if ('' === $label) {
        return $set;
    }
    // Auch Medientypen ohne eigene Effekte bekommen das Label (sonst würde das Original ohne Label ausgeliefert).
    // Einen schon vorhandenen ki_marker-Effekt entfernen und am Ende neu anhängen.
    $set = array_values(array_filter($set, static fn ($e) => 'ki_marker' !== ($e['effect'] ?? '')));
    $set[] = ['effect' => 'ki_marker', 'params' => ['label' => $label, 'position' => Marker::position(), 'alpha' => Marker::alpha(), 'scale' => Marker::sizeFactor(), 'bg' => Marker::background(), 'fg' => Marker::textColor()]];
    return $set;
}, rex_extension::LATE);

// Beim Speichern: Alt-Text anpassen und zwischengespeicherte Bilder verwerfen.
// Alt-Text-Feld laut Einstellung (Marker::altField()); fehlt es, wird nur der Cache geleert. Dekorative Bilder behalten einen leeren Alt-Text.
$sync = static function (rex_extension_point $ep) {
    $filename = (string) $ep->getParam('filename');
    if ('' === $filename) {
        return;
    }
    $alt = Marker::altField();
    if (null !== $alt && Marker::hasColumn(Marker::FIELD)) {
        $decorative = Marker::hasColumn(Marker::DECORATIVE_FIELD) ? ', `' . Marker::DECORATIVE_FIELD . '`' : '';
        $rows = rex_sql::factory()->getArray('SELECT id, `' . $alt . '` AS alt, `' . Marker::FIELD . '` AS s' . $decorative . ' FROM ' . rex::getTable('media') . ' WHERE filename = ? LIMIT 1', [$filename]);
        if ($rows) {
            $status = isset(Marker::LABELS[(string) $rows[0]['s']]) && !Marker::isDecorative($rows[0]) ? (string) $rows[0]['s'] : 'none';
            $old = (string) $rows[0]['alt'];
            $new = Marker::altWith($old, $status);
            if ($new !== $old) {
                $u = rex_sql::factory();
                $u->setTable(rex::getTable('media'));
                $u->setWhere(['id' => (int) $rows[0]['id']]);
                $u->setValue($alt, $new);
                $u->update();
            }
        }
    }
    rex_media_manager::deleteCache($filename);
};
rex_extension::register('MEDIA_ADDED', $sync, rex_extension::LATE);
rex_extension::register('MEDIA_UPDATED', $sync, rex_extension::LATE);
