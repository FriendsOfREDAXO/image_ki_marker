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

$row = static function (string $icon, string $color, string $title, string $text, string $control): string {
    return '<div class="ikm-row"><span class="ikm-icon ikm-' . $color . '"><i class="rex-icon ' . $icon . '"></i></span>'
        . '<div class="ikm-row-text"><strong>' . rex_escape($title) . '</strong><span>' . rex_escape($text) . '</span></div>'
        . '<div class="ikm-row-ctl">' . $control . '</div></div>';
};

$seg = static function (string $name, array $items, string $current, string $class = ''): string {
    $o = '<div class="ikm-seg ' . $class . '">';
    foreach ($items as $key => $label) {
        $o .= '<label><input type="radio" name="' . $name . '" value="' . $key . '"' . ($key === $current ? ' checked' : '') . '><span>' . $label . '</span></label>';
    }
    return $o . '</div>';
};
$esc = static fn (array $a): array => array_map('rex_escape', $a);
$schemeItems = [
    'light' => '<i class="ikm-sw" style="background:#fff;border-color:#999"></i>Weiß, schwarze Schrift',
    'dark' => '<i class="ikm-sw" style="background:#000"></i>Schwarz, weiße Schrift',
];

$rows = $row('fa-arrows', 'blue', 'Position', 'Ecke des Bildes, in der der Hinweis eingebaut wird. Das ©-Badge der Website steht meist unten links; „Unten rechts“ vermeidet Überschneidungen.',
        $seg('position', $esc(Marker::POSITIONS), Marker::position(), 'ikm-grid2'))
    . $row('fa-adjust', 'purple', 'Farben', 'Fläche und Schrift in einer Auswahl. Weiß mit schwarzer Schrift entspricht dem ©-Badge der Website.',
        $seg('scheme', $schemeItems, Marker::scheme(), 'ikm-stack'))
    . $row('fa-text-height', 'green', 'Größe', 'Schriftgröße des Hinweises. Sie richtet sich nach der Bildbreite und ist so gewählt, dass der Hinweis auf dem Bildschirm überall etwa gleich groß wirkt.',
        $seg('size', $esc(Marker::SIZES), Marker::size()))
    . $row('fa-tint', 'orange', 'Deckkraft der Fläche', '30–100 %. Bei weniger Deckkraft scheint das Bild durch die Fläche, der Hinweis fällt weniger auf. Unter 60 % kann die Lesbarkeit je nach Bild leiden.',
        '<div class="ikm-range"><input type="range" min="30" max="100" step="5" id="ki-opacity" name="opacity" value="' . Marker::opacity() . '"><output id="ki-opacity-out">' . Marker::opacity() . ' %</output></div>');

$content = '<style>
.ikm-intro{display:flex;align-items:center;gap:14px;margin-bottom:18px}.ikm-intro .ikm-icon{width:44px;height:44px;font-size:20px}
.ikm-intro strong{display:block;font-size:20px}.ikm-intro span.t{opacity:.75}
.ikm-label{font-size:12px;font-weight:600;margin:0 0 6px 2px;opacity:.8}
.ikm-list{border:1px solid rgba(128,128,128,.25);border-radius:6px;background:rgba(128,128,128,.08);margin-bottom:22px}
.ikm-row{display:flex;align-items:center;gap:16px;padding:14px 16px}.ikm-row+.ikm-row{border-top:1px solid rgba(128,128,128,.2)}
.ikm-row-text{flex:1;min-width:0}.ikm-row-text strong{display:block;font-size:15px}.ikm-row-text span{display:block;font-size:12px;opacity:.75;margin-top:2px}
.ikm-row-ctl{flex:none;width:300px}
.ikm-seg{display:flex;gap:6px}.ikm-seg label{flex:1;margin:0;font-weight:400;cursor:pointer}
.ikm-seg input{position:absolute;opacity:0;pointer-events:none}
.ikm-seg span{display:flex;align-items:center;justify-content:center;gap:8px;text-align:center;padding:8px 10px;border:1px solid rgba(128,128,128,.35);border-radius:6px;font-size:13px;white-space:nowrap}
.ikm-seg label:hover span{background:rgba(128,128,128,.15)}
.ikm-seg input:checked+span{background:#2f6fd0;border-color:#2f6fd0;color:#fff}
.ikm-seg input:focus-visible+span{outline:2px solid #6aa0f0;outline-offset:2px}
.ikm-grid2{display:grid;grid-template-columns:1fr 1fr}.ikm-stack{flex-direction:column}
.ikm-sw{width:14px;height:14px;border-radius:3px;border:1px solid transparent;display:inline-block}
.ikm-range{display:flex;align-items:center;gap:12px}.ikm-range input{flex:1;accent-color:#2f6fd0}.ikm-range output{width:44px;text-align:right;font-weight:600}
.ikm-icon{display:inline-flex;align-items:center;justify-content:center;width:34px;height:34px;border-radius:6px;color:#fff;flex:none}
.ikm-green{background:#3f8f4f}.ikm-blue{background:#2f6fd0}.ikm-orange{background:#c97a1c}.ikm-purple{background:#6a4fc4}.ikm-red{background:#c0443c}
.ikm-preview{position:relative;height:150px;border-radius:6px;overflow:hidden;margin-bottom:22px;background:linear-gradient(135deg,#46576b,#1f2a37 55%,#6b4f3a)}
.ikm-preview span{position:absolute;padding:5px 10px;font:600 13px/1.2 sans-serif;margin:0}
@media(max-width:800px){.ikm-row{flex-wrap:wrap}.ikm-row-ctl{width:100%}}
</style>'
    . '<form action="' . rex_url::currentBackendPage() . '" method="post">'
    . $csrf->getHiddenField()
    . '<div class="ikm-intro"><span class="ikm-icon ikm-blue"><i class="rex-icon fa-sliders"></i></span><div><strong>Darstellung des Hinweises</strong><span class="t">So sieht das KI-Label in den Bildern der Website aus.</span></div></div>'
    . '<div class="ikm-label">Vorschau</div><div class="ikm-preview"><span id="ikm-pv">KI-generiert</span></div>'
    . '<div class="ikm-label">Einstellungen</div><div class="ikm-list">' . $rows . '</div>'
    . '<button class="btn btn-save" type="submit" name="save" value="1">Speichern</button>'
    . '</form>'
    . '<script>(function(){var q=function(i){return document.getElementById(i)},pv=q("ikm-pv"),r=function(n){return document.querySelector("input[name="+n+"]:checked").value};
function up(){var dark=r("scheme")==="dark",op=parseInt(q("ki-opacity").value,10)||80,o=op/100,p=r("position"),z={small:.8,normal:1,large:1.25}[r("size")]||1;
q("ki-opacity-out").textContent=op+" %";
pv.style.background=dark?"rgba(0,0,0,"+o+")":"rgba(255,255,255,"+o+")";pv.style.color=dark?"#fff":"#000";pv.style.fontSize=(13*z)+"px";
pv.style.top=pv.style.bottom=pv.style.left=pv.style.right="auto";pv.style[p.indexOf("top")===0?"top":"bottom"]="0";pv.style[p.slice(-5)==="right"?"right":"left"]="0";}
document.querySelectorAll(".ikm-seg input,#ki-opacity").forEach(function(e){e.addEventListener("input",up)});up();})();</script>';

$fragment = new rex_fragment();
$fragment->setVar('body', $content, false);
echo $fragment->parse('core/page/section.php');

$info = '<p style="margin:0">Die Texte der drei Hinweise sind fest („Hintergrund KI-generiert“, „Mit KI verändert“, „KI-generiert“). Sie stehen auch im Alt-Text der Bilder und werden dort beim Speichern automatisch gesetzt und ersetzt; frei änderbare Texte würden alte Alt-Texte verwaisen lassen.</p>';
$fragment = new rex_fragment();
$fragment->setVar('title', 'Texte', false);
$fragment->setVar('body', $info, false);
echo $fragment->parse('core/page/section.php');
