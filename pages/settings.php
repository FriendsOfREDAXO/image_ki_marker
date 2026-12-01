<?php

/**
 * Einstellungen: Position und Deckkraft des Hinweises im Bild.
 * Nach dem Speichern werden die Bild-Adressen (Buster) der gekennzeichneten Bilder erneuert, damit die Änderung sofort überall sichtbar ist.
 */

use ImageKiMarker\Marker;

$addon = rex_addon::get('image_ki_marker');
$csrf = rex_csrf_token::factory('image_ki_marker_settings');
$message = '';

if (rex_post('save', 'bool')) {
    if (!$csrf->isValid()) {
        $message = rex_view::error(rex_i18n::msg('csrf_token_invalid'));
    } else {
        $pos = rex_post('position', 'string', 'bottom-right');
        $scheme = rex_post('scheme', 'string', 'light');
        $size = rex_post('size', 'string', 'small');
        $addon->setConfig('size', isset(Marker::SIZES[$size]) ? $size : 'small');
        $addon->setConfig('position', isset(Marker::POSITIONS[$pos]) ? $pos : 'bottom-right');
        $addon->setConfig('opacity', max(30, min(100, rex_post('opacity', 'int', 80))));
        $addon->setConfig('scheme', isset(Marker::SCHEMES[$scheme]) ? $scheme : 'light');
        $n = Marker::renewBusters();
        $message = rex_view::success('Gespeichert. ' . $n . ' gekennzeichnete(s) Bild(er) werden mit den neuen Einstellungen ausgeliefert (Bild-Adressen erneuert, Cache geleert).');
    }
}
echo $message;

$options = '';
foreach (Marker::POSITIONS as $key => $label) {
    $options .= '<option value="' . $key . '"' . ($key === Marker::position() ? ' selected' : '') . '>' . rex_escape($label) . '</option>';
}

$colorOptions = static function (array $colors, string $current): string {
    $o = '';
    foreach ($colors as $key => $label) {
        $o .= '<option value="' . $key . '"' . ($key === $current ? ' selected' : '') . '>' . rex_escape($label) . '</option>';
    }
    return $o;
};

$content = '<form action="' . rex_url::currentBackendPage() . '" method="post" class="form-horizontal">'
    . $csrf->getHiddenField()
    . '<div class="form-group"><label class="col-sm-2 control-label" for="ki-position">Position</label><div class="col-sm-5"><select class="form-control" id="ki-position" name="position">' . $options . '</select>'
    . '<p class="help-block">Ecke des Bildes, in der der Hinweis eingebaut wird. Das ©-Badge der Website steht meist unten links; „Unten rechts“ vermeidet Überschneidungen.</p></div></div>'
    . '<div class="form-group"><label class="col-sm-2 control-label" for="ki-scheme">Farben</label><div class="col-sm-5"><select class="form-control" id="ki-scheme" name="scheme">' . $colorOptions(Marker::SCHEMES, Marker::scheme()) . '</select>'
    . '<p class="help-block">Fläche und Schrift in einer Auswahl. Weiß mit schwarzer Schrift entspricht dem ©-Badge der Website.</p></div></div>'
    . '<div class="form-group"><label class="col-sm-2 control-label" for="ki-size">Größe</label><div class="col-sm-5"><select class="form-control" id="ki-size" name="size">' . $colorOptions(Marker::SIZES, Marker::size()) . '</select>'
    . '<p class="help-block">Schriftgröße des Hinweises. Sie richtet sich nach der Bildbreite und ist so gewählt, dass der Hinweis auf dem Bildschirm überall etwa gleich groß wirkt;</p></div></div>'
    . '<div class="form-group"><label class="col-sm-2 control-label" for="ki-opacity">Deckkraft der Fläche (%)</label><div class="col-sm-5"><input class="form-control" type="number" min="30" max="100" step="5" id="ki-opacity" name="opacity" value="' . Marker::opacity() . '">'
    . '<p class="help-block">30–100 %. Bei weniger Deckkraft scheint das Bild durch die helle Fläche, der Hinweis fällt weniger auf. Unter 60 % kann die Lesbarkeit je nach Bild leiden.</p></div></div>'
    . '<div class="form-group"><div class="col-sm-offset-2 col-sm-5"><button class="btn btn-save" type="submit" name="save" value="1">Speichern</button></div></div>'
    . '</form>';

$fragment = new rex_fragment();
$fragment->setVar('title', 'Darstellung des Hinweises', false);
$fragment->setVar('body', $content, false);
echo $fragment->parse('core/page/section.php');

$info = '<p>Die Texte der drei Hinweise sind fest („Hintergrund KI-generiert“, „Mit KI verändert“, „KI-generiert“). Sie stehen auch im Alt-Text der Bilder und werden dort beim Speichern automatisch gesetzt und ersetzt; frei änderbare Texte würden alte Alt-Texte verwaisen lassen.</p>';
$fragment = new rex_fragment();
$fragment->setVar('title', 'Texte', false);
$fragment->setVar('body', $info, false);
echo $fragment->parse('core/page/section.php');
