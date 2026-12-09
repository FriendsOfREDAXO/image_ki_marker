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
$content = '<style>
.ikm-intro{display:flex;align-items:center;gap:14px;margin-bottom:18px}.ikm-intro .ikm-icon{width:44px;height:44px;font-size:20px}
.ikm-intro strong{display:block;font-size:20px}.ikm-intro span.t{opacity:.75}
.ikm-label{font-size:12px;font-weight:600;margin:0 0 6px 2px;opacity:.8}
.ikm-list{border:1px solid rgba(128,128,128,.25);border-radius:6px;background:rgba(128,128,128,.08);margin-bottom:16px}
.ikm-row{display:flex;align-items:center;gap:16px;padding:14px 16px}
.ikm-row-text{flex:1;min-width:0}.ikm-row-text strong{display:block;font-size:15px}.ikm-row-text span{display:block;font-size:12px;opacity:.75;margin-top:2px}
.ikm-row-ctl{flex:none;display:flex;align-items:center;gap:14px}
.ikm-pill{padding:3px 10px;border-radius:12px;font-size:12px;background:rgba(128,128,128,.25);white-space:nowrap}
.ikm-icon{display:inline-flex;align-items:center;justify-content:center;width:34px;height:34px;border-radius:6px;color:#fff;flex:none}
.ikm-blue{background:#2f6fd0}.ikm-orange{background:#c97a1c}
.ikm-more{font-size:13px;opacity:.85}.ikm-more summary{cursor:pointer;margin-bottom:8px}.ikm-more p{margin:0 0 8px}
@media(max-width:800px){.ikm-row{flex-wrap:wrap}}
</style>'
    . '<div class="ikm-intro"><span class="ikm-icon ikm-orange"><i class="rex-icon fa-wrench"></i></span><div><strong>Wartung</strong><span class="t">Bild-Adressen der gekennzeichneten Bilder auffrischen.</span></div></div>'
    . '<div class="ikm-label">Aktionen</div>'
    . '<form action="' . rex_url::currentBackendPage() . '" method="post"><div class="ikm-list"><div class="ikm-row">'
    . '<span class="ikm-icon ikm-blue"><i class="rex-icon fa-refresh"></i></span>'
    . '<div class="ikm-row-text"><strong>Bild-URLs erneuern (Buster)</strong><span>Setzt das Änderungsdatum aller gekennzeichneten Bilder auf jetzt und leert den Media-Manager-Cache. Besucher laden die Bilder danach neu.</span></div>'
    . '<div class="ikm-row-ctl"><span class="ikm-pill">' . $count . ' gekennzeichnete Bilder</span>'
    . $csrf->getHiddenField()
    . '<button class="btn btn-primary" type="submit" name="renew" value="1"' . (0 === $count ? ' disabled' : '') . '>Jetzt erneuern</button></div>'
    . '</div></div></form>'
    . '<details class="ikm-more"><summary>Wann ist das nötig?</summary>'
    . '<p>Der Media Manager liefert Bilder ein Jahr lang als „unveränderlich“ aus dem Browser-Cache aus. Die Adresse eines Bildes ändert sich nur über den Zusatz <code>?buster=…</code>, der aus dem Änderungsdatum der Datei im Medienpool entsteht.</p>'
    . '<p>Beim Speichern der Einstellungen, beim Installieren/Aktualisieren des AddOns und beim Ändern der Kennzeichnung im Medienpool passiert das automatisch. Der Knopf ist für alle anderen Fälle, z. B. nach einer Änderung am Code des Effekts.</p></details>';

$fragment = new rex_fragment();
$fragment->setVar('body', $content, false);
echo $fragment->parse('core/page/section.php');
