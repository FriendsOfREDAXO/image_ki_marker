<?php

/**
 * Legt das Medienpool-Feld „KI-Kennzeichnung“ (med_ki_status) an, falls es noch fehlt.
 * Das Feld bleibt bei der Deinstallation erhalten (die Angaben an den Bildern gehen nicht verloren).
 */
$addon = rex_addon::get('image_ki_marker');

if (!rex_addon::get('metainfo')->isAvailable()) {
    throw new rex_functional_exception('Das AddOn „metainfo“ muss aktiv sein.');
}

require_once rex_path::addon('metainfo', 'functions/function_metainfo.php');

$options = [];
foreach (\ImageKiMarker\Marker::OPTIONS as $key => $label) {
    $options[] = $key . ':' . $label;
}
$params = implode('|', $options);

$exists = (bool) rex_sql::factory()->getArray('SELECT id FROM ' . rex::getTable('metainfo_field') . ' WHERE name = ?', [\ImageKiMarker\Marker::FIELD]);
if ($exists) {
    // bei erneuter Installation (Update) die Optionen auffrischen
    $u = rex_sql::factory();
    $u->setTable(rex::getTable('metainfo_field'));
    $u->setWhere(['name' => \ImageKiMarker\Marker::FIELD]);
    $u->setValue('params', $params);
    $u->update();
} else {
    // Typ 3 = select
    $result = rex_metainfo_add_field('KI-Kennzeichnung', \ImageKiMarker\Marker::FIELD, 10, '', 3, 'none', $params);
    if (true !== $result) {
        throw new rex_functional_exception('Feld konnte nicht angelegt werden: ' . $result);
    }
}

// Alte Einstellungen aus Version 1.2.0-Entwurf (getrennte Farben) entfernen; seit 1.2.0 gibt es nur noch „scheme“.
foreach (['background', 'text'] as $old) {
    $addon->removeConfig($old);
}

// Beim Installieren/Aktualisieren: Buster der bereits gekennzeichneten Bilder erneuern, damit Browser die neuen Bilder (mit aktuellem Label) laden.
\ImageKiMarker\Marker::renewBusters();
