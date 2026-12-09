<?php

/**
 * Update: Feld-Optionen auffrischen und Bild-Adressen der gekennzeichneten Bilder erneuern.
 * Die install.php übernimmt beides und ist wiederholbar.
 */
$addon = rex_addon::get('image_ki_marker');
// Bis 1.2.4 wurde der Alt-Text immer in med_description geschrieben. Bestehende Installationen behalten das,
// statt automatisch auf med_alt zu wechseln (sonst stünde der Hinweis plötzlich in einem anderen Feld).
// (Ohne Marker-Klasse: beim Update kann noch die alte Version geladen sein.)
$hasDescription = in_array('med_description', array_column(rex_sql::showColumns(rex::getTable('media')), 'name'), true);
if (!$addon->hasConfig('alt_field') && $hasDescription) {
    $addon->setConfig('alt_field', 'med_description');
}
$addon->includeFile(__DIR__ . '/install.php');
