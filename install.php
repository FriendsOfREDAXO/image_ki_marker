<?php

use FriendsOfRedaxo\ImageKiMarker\Marker;

// Beim Update aus Version 1.2.0–1.2.3 läuft diese Datei im Ordner „.new.image_ki_marker“, dessen Klassen noch nicht
// automatisch geladen werden (und die alte Version kennt den Namespace erst ab 1.2.4). Die Klasse daher bei Bedarf direkt laden.
if (!class_exists(Marker::class, false)) {
    require_once __DIR__ . '/lib/Marker.php';
}

/**
 * Legt das Medienpool-Feld „KI-Kennzeichnung“ (med_ki_status) an, falls es noch fehlt.
 * Das Feld bleibt bei der Deinstallation erhalten (die Angaben an den Bildern gehen nicht verloren).
 */
$addon = rex_addon::get('image_ki_marker');

if (!rex_addon::get('metainfo')->isAvailable()) {
    throw new rex_functional_exception(rex_i18n::msg('image_ki_marker_err_metainfo'));
}

require_once rex_path::addon('metainfo', 'functions/function_metainfo.php');

$options = [];
foreach (Marker::OPTIONS as $key => $label) {
    $options[] = $key . ':' . $label;
}
$params = implode('|', $options);

$exists = (bool) rex_sql::factory()->getArray('SELECT id FROM ' . rex::getTable('metainfo_field') . ' WHERE name = ?', [Marker::FIELD]);
if ($exists) {
    // bei erneuter Installation (Update) die Optionen auffrischen
    $u = rex_sql::factory();
    $u->setTable(rex::getTable('metainfo_field'));
    $u->setWhere(['name' => Marker::FIELD]);
    $u->setValue('params', $params);
    $u->setValue('title', 'translate:image_ki_marker_field_title');
    $u->update();
} else {
    // Typ 3 = select
    $result = rex_metainfo_add_field('translate:image_ki_marker_field_title', Marker::FIELD, 10, '', 3, 'none', $params);
    if (true !== $result) {
        throw new rex_functional_exception(rex_i18n::msg('image_ki_marker_err_field', (string) $result));
    }
}

// Alte Einstellungen aus Version 1.2.0-Entwurf (getrennte Farben) entfernen; seit 1.2.0 gibt es nur noch „scheme“.
foreach (['background', 'text'] as $old) {
    $addon->removeConfig($old);
}

// Beim Installieren/Aktualisieren: Buster der bereits gekennzeichneten Bilder erneuern, damit Browser die neuen Bilder (mit aktuellem Label) laden.
// Spaltenliste nach dem Anlegen des Feldes neu lesen (beim Update kann noch die alte Klasse ohne diese Methode geladen sein)
if (method_exists(Marker::class, 'resetColumns')) {
    Marker::resetColumns();
}
Marker::renewBusters();
