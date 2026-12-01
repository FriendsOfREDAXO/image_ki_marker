<?php

/**
 * Wartung: Buster der gekennzeichneten Bilder erneuern.
 */

use ImageKiMarker\Marker;

$csrf = rex_csrf_token::factory('image_ki_marker');
$message = '';

if (rex_post('renew', 'bool')) {
    if (!$csrf->isValid()) {
        $message = rex_view::error(rex_i18n::msg('csrf_token_invalid'));
    } else {
        $n = Marker::renewBusters();
        $message = rex_view::success($n . ' gekennzeichnete(s) Bild(er) erneuert. Besucher laden diese Bilder jetzt neu; der Media-Manager-Cache wurde geleert.');
    }
}

echo $message;

$count = Marker::countMarked();
$content = '<p>Der Media Manager liefert Bilder ein Jahr lang als „unveränderlich“ aus dem Browser-Cache aus. Die Adresse eines Bildes ändert sich nur über den Zusatz <code>?buster=…</code>, der aus dem Änderungsdatum der Datei im Medienpool entsteht.</p>'
    . '<p>Beim Speichern der Einstellungen, beim Installieren/Aktualisieren des AddOns und beim Ändern der Kennzeichnung im Medienpool passiert das automatisch. Dieser Knopf ist für alle anderen Fälle (z. B. nach einer Änderung am Code des Effekts): er setzt das Änderungsdatum aller gekennzeichneten Bilder auf jetzt und leert den Media-Manager-Cache.</p>'
    . '<p><strong>Gekennzeichnete Bilder:</strong> ' . $count . '</p>'
    . '<form action="' . rex_url::currentBackendPage() . '" method="post">'
    . $csrf->getHiddenField()
    . '<button class="btn btn-primary" type="submit" name="renew" value="1"' . (0 === $count ? ' disabled' : '') . '>Bild-URLs erneuern (Buster)</button>'
    . '</form>';

$fragment = new rex_fragment();
$fragment->setVar('title', 'Buster erneuern', false);
$fragment->setVar('body', $content, false);
echo $fragment->parse('core/page/section.php');
