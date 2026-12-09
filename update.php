<?php

/**
 * Update: Feld-Optionen auffrischen und Bild-Adressen der gekennzeichneten Bilder erneuern.
 * Die install.php übernimmt beides und ist wiederholbar.
 */
$addon = rex_addon::get('image_ki_marker');
$addon->includeFile(__DIR__ . '/install.php');
