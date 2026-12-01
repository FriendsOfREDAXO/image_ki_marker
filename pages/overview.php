<?php

/**
 * Übersicht: Zahlen zu den Bildern im Medienpool und Liste der gekennzeichneten Bilder (mit Link in den Medienpool).
 */

use ImageKiMarker\Marker;

$stats = Marker::stats();
$images = max(1, $stats['images']);
$pct = static fn (int $n): int => (int) round($n / $images * 100);

// ---------------------------------------------------------------- Zahlen
$rows = [
    ['none', Marker::OPTIONS['none'], 'success', $stats['none']],
    ['background', Marker::OPTIONS['background'], 'info', $stats['background']],
    ['partial', Marker::OPTIONS['partial'], 'warning', $stats['partial']],
    ['full', Marker::OPTIONS['full'], 'danger', $stats['full']],
];
$table = '<table class="table table-hover"><thead><tr><th>Kennzeichnung</th><th class="rex-table-number">Bilder</th><th class="rex-table-number">Anteil</th><th style="width:40%"></th></tr></thead><tbody>';
foreach ($rows as [$key, $label, $class, $count]) {
    $link = 'none' === $key ? '' : '<a href="' . rex_url::currentBackendPage(['status' => $key]) . '">' . rex_escape($label) . '</a>';
    $table .= '<tr><td>' . ('' === $link ? rex_escape($label) : $link) . '</td><td class="rex-table-number">' . $count . '</td><td class="rex-table-number">' . $pct($count) . ' %</td>'
        . '<td><div class="progress" style="margin:0"><div class="progress-bar progress-bar-' . $class . '" style="width:' . $pct($count) . '%"></div></div></td></tr>';
}
$table .= '</tbody></table>';

$summary = '<div class="row">'
    . '<div class="col-sm-4"><h3 style="margin-top:0">' . $stats['images'] . '</h3><p>Bilder im Medienpool</p></div>'
    . '<div class="col-sm-4"><h3 style="margin-top:0">' . $stats['marked'] . '</h3><p>mit KI-Hinweis gekennzeichnet (' . $pct($stats['marked']) . ' %)</p></div>'
    . '<div class="col-sm-4"><h3 style="margin-top:0">' . $stats['marked_without_alt'] . '</h3><p>gekennzeichnet, aber ohne Beschreibung (Alt-Text)</p></div>'
    . '</div>';

$fragment = new rex_fragment();
$fragment->setVar('title', 'Zahlen', false);
$fragment->setVar('body', $summary . $table, false);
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
