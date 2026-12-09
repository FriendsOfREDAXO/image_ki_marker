<?php

/**
 * Übersicht: Zahlen zu den Bildern im Medienpool und Liste der gekennzeichneten Bilder (mit Link in den Medienpool).
 */

use ImageKiMarker\Marker;

$stats = Marker::stats();
$images = max(1, $stats['images']);
$pct = static fn (int $n): int => (int) round($n / $images * 100);

// ---------------------------------------------------------------- Zahlen (Kacheln im Stil des upkeep-Dashboards)
$missing = $stats['marked_without_alt'];
$ok = 0 === $missing;
$bannerTitle = $stats['marked'] . ' von ' . $stats['images'] . ' Bildern sind als KI gekennzeichnet';
$bannerText = $ok
    ? ($stats['marked'] > 0 ? 'Alle gekennzeichneten Bilder haben eine Beschreibung (Alt-Text).' : 'Aktuell ist kein Bild als KI-Bild gekennzeichnet.')
    : $missing . ' gekennzeichnete(s) Bild(er) ohne Beschreibung (Alt-Text) – bitte im Medienpool ergänzen.';

$tile = static function (string $icon, string $color, string $title, int $count, string $sub, int $percent, string $link = '', string $linkText = 'Anzeigen'): string {
    return '<div class="ikm-card"><div class="ikm-card-head"><span class="ikm-icon ikm-' . $color . '"><i class="rex-icon ' . $icon . '"></i></span><strong>' . rex_escape($title) . '</strong></div>'
        . '<div class="ikm-big">' . $count . ' <small>' . rex_escape($sub) . '</small></div>'
        . '<div class="ikm-bar"><span class="ikm-' . $color . '" style="width:' . $percent . '%"></span></div>'
        . '<div class="ikm-foot"><span>' . $percent . ' % der Bilder</span>' . ('' === $link ? '' : '<a href="' . $link . '">' . $linkText . '</a>') . '</div></div>';
};

$cards = $tile('fa-image', 'green', Marker::OPTIONS['none'], $stats['none'], 'Bilder', $pct($stats['none']))
    . $tile('fa-picture-o', 'blue', Marker::OPTIONS['background'], $stats['background'], 'Bilder', $pct($stats['background']), rex_url::currentBackendPage(['status' => 'background']))
    . $tile('fa-magic', 'orange', Marker::OPTIONS['partial'], $stats['partial'], 'Bilder', $pct($stats['partial']), rex_url::currentBackendPage(['status' => 'partial']))
    . $tile('fa-flag', 'red', Marker::OPTIONS['full'], $stats['full'], 'Bilder', $pct($stats['full']), rex_url::currentBackendPage(['status' => 'full']));

$summary = '<style>
.ikm-banner{display:flex;align-items:center;gap:16px;padding:16px 20px;margin-bottom:16px;border:1px solid rgba(128,128,128,.25);border-radius:6px;background:rgba(128,128,128,.08)}
.ikm-banner .ikm-icon{width:44px;height:44px;font-size:20px}
.ikm-banner strong{display:block;font-size:18px}
.ikm-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:16px;margin-bottom:20px}
.ikm-card{padding:16px;border:1px solid rgba(128,128,128,.25);border-radius:6px;background:rgba(128,128,128,.08)}
.ikm-card-head{display:flex;align-items:center;gap:10px;margin-bottom:12px}
.ikm-icon{display:inline-flex;align-items:center;justify-content:center;width:30px;height:30px;border-radius:6px;color:#fff;flex:none}
.ikm-big{font-size:28px;line-height:1.2;margin-bottom:8px}.ikm-big small{font-size:13px;opacity:.7}
.ikm-bar{height:6px;border-radius:3px;background:rgba(128,128,128,.25);overflow:hidden}.ikm-bar span{display:block;height:100%}
.ikm-foot{display:flex;justify-content:space-between;margin-top:10px;font-size:12px;opacity:.9}
.ikm-green{background:#3f8f4f}.ikm-blue{background:#2f6fd0}.ikm-orange{background:#c97a1c}.ikm-red{background:#c0443c}
</style>'
    . '<div class="ikm-banner"><span class="ikm-icon ' . ($ok ? 'ikm-green' : 'ikm-orange') . '"><i class="rex-icon ' . ($ok ? 'fa-check' : 'fa-exclamation-triangle') . '"></i></span>'
    . '<div><strong>' . rex_escape($bannerTitle) . '</strong>' . rex_escape($bannerText) . '</div></div>'
    . '<div class="ikm-grid">' . $cards . '</div>';

$fragment = new rex_fragment();
$fragment->setVar('title', 'Übersicht', false);
$fragment->setVar('body', $summary, false);
echo $fragment->parse('core/page/section.php');

// ---------------------------------------------------------------- Liste
$filter = rex_request::get('status', 'string', '');
$filter = isset(Marker::LABELS[$filter]) ? $filter : '';

$buttons = '<div class="btn-group" style="margin-bottom:15px">';
$buttons .= '<a class="btn btn-default' . ('' === $filter ? ' active' : '') . '" href="' . rex_url::currentBackendPage() . '">Alle gekennzeichneten</a>';
foreach (Marker::LABELS as $key => $label) {
    $buttons .= '<a class="btn btn-default' . ($key === $filter ? ' active' : '') . '" href="' . rex_url::currentBackendPage(['status' => $key]) . '">' . rex_escape(Marker::OPTIONS[$key]) . '</a>';
}
$buttons .= '</div>';

$where = '' === $filter
    ? '`' . Marker::FIELD . '` IN (\'background\', \'partial\', \'full\')'
    : '`' . Marker::FIELD . '` = ' . rex_sql::factory()->escape($filter);
$list = rex_list::factory('SELECT id, category_id, filename, title, `' . Marker::FIELD . '` AS ki, med_description, updatedate FROM ' . rex::getTable('media') . ' WHERE filetype LIKE \'image/%\' AND ' . $where . ' ORDER BY updatedate DESC', 25, 'image_ki_marker_list');
$list->addTableAttribute('class', 'table-striped table-hover');
$list->setNoRowsMessage('Keine gekennzeichneten Bilder gefunden.');
$list->removeColumn('id');
$list->removeColumn('category_id');

$list->addColumn('preview', '', 0, ['<th style="width:90px">Vorschau</th>', '<td>###VALUE###</td>']);
$list->setColumnFormat('preview', 'custom', static function ($params) {
    $l = $params['list'];
    $file = (string) $l->getValue('filename');
    $src = rex_url::backendController(['rex_media_type' => 'rex_media_small', 'rex_media_file' => $file]);
    $href = rex_url::backendPage('mediapool/media', ['file_id' => (int) $l->getValue('id'), 'rex_file_category' => (int) $l->getValue('category_id')]);
    $js = 'openMediaDetails(\'\', ' . (int) $l->getValue('id') . ', ' . (int) $l->getValue('category_id') . '); return false;';
    return '<a href="' . $href . '" onclick="' . $js . '" title="Im Medienpool öffnen"><img src="' . $src . '" alt="" style="max-width:80px;max-height:60px" loading="lazy"></a>';
});

$list->setColumnLabel('filename', 'Datei');
$list->setColumnFormat('filename', 'custom', static function ($params) {
    $l = $params['list'];
    $href = rex_url::backendPage('mediapool/media', ['file_id' => (int) $l->getValue('id'), 'rex_file_category' => (int) $l->getValue('category_id')]);
    // wie überall im Backend: der Medienpool öffnet in einem eigenen Fenster (mediapool.js); der href bleibt als Rückfall (mittlere Maustaste, ohne JavaScript)
    $js = 'openMediaDetails(\'\', ' . (int) $l->getValue('id') . ', ' . (int) $l->getValue('category_id') . '); return false;';
    return '<a href="' . $href . '" onclick="' . $js . '" title="Im Medienpool öffnen"><i class="rex-icon rex-icon-media"></i> ' . rex_escape((string) $l->getValue('filename')) . '</a>';
});
$list->setColumnLabel('title', 'Titel');
$list->setColumnLabel('ki', 'Kennzeichnung');
$list->setColumnFormat('ki', 'custom', static fn ($params) => rex_escape(Marker::OPTIONS[(string) $params['list']->getValue('ki')] ?? ''));
$list->setColumnLabel('med_description', 'Beschreibung (Alt-Text)');
$list->setColumnFormat('med_description', 'custom', static function ($params) {
    $t = (string) $params['list']->getValue('med_description');
    return '' === $t ? '<span class="text-danger">fehlt</span>' : rex_escape($t);
});
$list->setColumnLabel('updatedate', 'Geändert');
$list->setColumnFormat('updatedate', 'custom', static fn ($params) => rex_escape(rex_formatter::intlDateTime(strtotime((string) $params['list']->getValue('updatedate')), IntlDateFormatter::SHORT)));
$list->setColumnSortable('filename');
$list->setColumnSortable('updatedate');

$fragment = new rex_fragment();
$fragment->setVar('title', 'Gekennzeichnete Bilder', false);
$fragment->setVar('body', $buttons . $list->get(), false);
echo $fragment->parse('core/page/section.php');
