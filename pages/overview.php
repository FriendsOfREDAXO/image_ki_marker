<?php

/**
 * Übersicht: Zahlen zu den Bildern im Medienpool und Liste der gekennzeichneten Bilder (mit Link in den Medienpool).
 */

use FriendsOfRedaxo\ImageKiMarker\Marker;

// Ohne das Feld der Kennzeichnung (z. B. in der Metainfo gelöscht) gibt es nichts anzuzeigen
if (!Marker::hasColumn(Marker::FIELD)) {
    echo rex_view::error(Marker::msg('ov_no_field', Marker::FIELD));
    return;
}

$altField = Marker::altField();
$stats = Marker::stats();
$images = max(1, $stats['images']);
// Anteil in Prozent; ein einzelnes Bild unter Tausenden soll nicht als „0 %“ erscheinen
$pct = static fn (int $n): int => $n > 0 ? max(1, (int) round($n / $images * 100)) : 0;

// ---------------------------------------------------------------- Zahlen (Kacheln im Stil des upkeep-Dashboards)
$missing = $stats['marked_without_alt'];
$ok = 0 === $missing;
$bannerTitle = Marker::msg('ov_banner_title', (string) $stats['marked'], (string) $stats['images']);
$bannerText = $ok
    ? ($stats['marked'] > 0 ? Marker::msg('ov_banner_ok') : Marker::msg('ov_banner_none'))
    : Marker::msg('ov_banner_missing', (string) $missing);
if (null === $altField) {
    $ok = $ok && 0 === $stats['marked'];
    $bannerText = Marker::msg('ov_banner_no_alt_field');
}

$tile = static function (string $icon, string $color, string $title, int $count, string $sub, int $percent, string $link = '') use ($images): string {
    $shown = $count > 0 && $count * 100 < $images ? '< 1' : (string) $percent;
    return '<div class="ikm-card"><div class="ikm-card-head"><span class="ikm-icon ikm-' . $color . '"><i class="rex-icon ' . $icon . '"></i></span><strong>' . rex_escape($title) . '</strong></div>'
        . '<div class="ikm-big">' . $count . ' <small>' . rex_escape($sub) . '</small></div>'
        . '<div class="ikm-bar"><span class="ikm-' . $color . '" style="width:' . $percent . '%"></span></div>'
        . '<div class="ikm-foot"><span>' . Marker::msg('ov_percent', $shown) . '</span>' . ('' === $link ? '' : '<a href="' . $link . '">' . Marker::msg('ov_show') . '</a>') . '</div></div>';
};

$cards = $tile('fa-image', 'green', Marker::optionLabel('none'), $stats['none'], Marker::msg('ov_images'), $pct($stats['none']))
    . $tile('fa-picture-o', 'blue', Marker::optionLabel('background'), $stats['background'], Marker::msg('ov_images'), $pct($stats['background']), rex_url::currentBackendPage(['status' => 'background']))
    . $tile('fa-magic', 'orange', Marker::optionLabel('partial'), $stats['partial'], Marker::msg('ov_images'), $pct($stats['partial']), rex_url::currentBackendPage(['status' => 'partial']))
    . $tile('fa-flag', 'red', Marker::optionLabel('full'), $stats['full'], Marker::msg('ov_images'), $pct($stats['full']), rex_url::currentBackendPage(['status' => 'full']));

$summary = '<style>
.ikm-banner{display:flex;align-items:center;gap:16px;padding:16px 20px;margin-bottom:16px;border:1px solid rgba(128,128,128,.25);border-radius:6px;background:rgba(128,128,128,.08)}
.ikm-banner .ikm-icon{width:44px;height:44px;font-size:20px}
.ikm-banner strong{display:block;font-size:18px}
.ikm-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px;margin-bottom:20px}
@media(max-width:991px){.ikm-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:560px){.ikm-grid{grid-template-columns:1fr}}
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
$fragment->setVar('title', Marker::msg('overview'), false);
$fragment->setVar('body', $summary, false);
echo $fragment->parse('core/page/section.php');

// ---------------------------------------------------------------- Liste
$filter = rex_request::get('status', 'string', '');
$filter = isset(Marker::LABELS[$filter]) ? $filter : '';

$buttons = '<div class="btn-group" style="margin-bottom:15px">';
$buttons .= '<a class="btn btn-default' . ('' === $filter ? ' active' : '') . '" href="' . rex_url::currentBackendPage() . '">' . Marker::msg('ov_all_marked') . '</a>';
foreach (Marker::LABELS as $key => $label) {
    $buttons .= '<a class="btn btn-default' . ($key === $filter ? ' active' : '') . '" href="' . rex_url::currentBackendPage(['status' => $key]) . '">' . rex_escape(Marker::optionLabel($key)) . '</a>';
}
$buttons .= '</div>';

$where = '' === $filter
    ? '`' . Marker::FIELD . '` IN (\'background\', \'partial\', \'full\')'
    : '`' . Marker::FIELD . '` = ' . rex_sql::factory()->escape($filter);
$altSelect = null === $altField ? '' : ', `' . $altField . '` AS alt' . (Marker::hasColumn(Marker::DECORATIVE_FIELD) ? ', `' . Marker::DECORATIVE_FIELD . '`' : '');
$list = rex_list::factory('SELECT id, category_id, filename, title, `' . Marker::FIELD . '` AS ki' . $altSelect . ', updatedate FROM ' . rex::getTable('media') . ' WHERE filetype LIKE \'image/%\' AND ' . $where . ' ORDER BY updatedate DESC', 25, 'image_ki_marker_list');
$list->addTableAttribute('class', 'table-striped table-hover');
$list->setNoRowsMessage(Marker::msg('ov_no_rows'));
$list->removeColumn('id');
$list->removeColumn('category_id');

$list->addColumn('preview', '', 0, ['<th style="width:90px">' . Marker::msg('ov_col_preview') . '</th>', '<td>###VALUE###</td>']);
$list->setColumnFormat('preview', 'custom', static function ($params) {
    $l = $params['list'];
    $file = (string) $l->getValue('filename');
    $src = rex_url::backendController(['rex_media_type' => 'rex_media_small', 'rex_media_file' => $file]);
    $href = rex_url::backendPage('mediapool/media', ['file_id' => (int) $l->getValue('id'), 'rex_file_category' => (int) $l->getValue('category_id')]);
    $js = 'openMediaDetails(\'\', ' . (int) $l->getValue('id') . ', ' . (int) $l->getValue('category_id') . '); return false;';
    return '<a href="' . $href . '" onclick="' . $js . '" title="' . rex_escape(Marker::msg('ov_open_pool')) . '"><img src="' . $src . '" alt="" style="max-width:80px;max-height:60px" loading="lazy"></a>';
});

$list->setColumnLabel('filename', Marker::msg('ov_col_file'));
$list->setColumnFormat('filename', 'custom', static function ($params) {
    $l = $params['list'];
    $href = rex_url::backendPage('mediapool/media', ['file_id' => (int) $l->getValue('id'), 'rex_file_category' => (int) $l->getValue('category_id')]);
    // wie überall im Backend: der Medienpool öffnet in einem eigenen Fenster (mediapool.js); der href bleibt als Rückfall (mittlere Maustaste, ohne JavaScript)
    $js = 'openMediaDetails(\'\', ' . (int) $l->getValue('id') . ', ' . (int) $l->getValue('category_id') . '); return false;';
    return '<a href="' . $href . '" onclick="' . $js . '" title="' . rex_escape(Marker::msg('ov_open_pool')) . '"><i class="rex-icon rex-icon-media"></i> ' . rex_escape((string) $l->getValue('filename')) . '</a>';
});
$list->setColumnLabel('title', Marker::msg('ov_col_title'));
$list->setColumnLabel('ki', Marker::msg('ov_col_marking'));
$list->setColumnFormat('ki', 'custom', static function ($params) {
    $l = $params['list'];
    $ki = (string) $l->getValue('ki');
    $out = isset(Marker::LABELS[$ki]) ? rex_escape(Marker::optionLabel($ki)) : '';
    // SVG und andere Formate ohne GD-Unterstützung: Hinweis nur im Alt-Text, nicht im Bild
    if ('' !== $out && !Marker::canMark((string) $l->getValue('filename'))) {
        $out .= '<br><small class="text-warning"><i class="rex-icon fa-exclamation-triangle"></i> ' . Marker::msg('ov_alt_only') . '</small>';
    }
    return $out;
});
if (null !== $altField) {
    if (Marker::hasColumn(Marker::DECORATIVE_FIELD)) {
        $list->removeColumn(Marker::DECORATIVE_FIELD);
    }
    $list->setColumnLabel('alt', Marker::msg('ov_col_alt_field', $altField));
    $list->setColumnFormat('alt', 'custom', static function ($params) {
        $l = $params['list'];
        if (Marker::hasColumn(Marker::DECORATIVE_FIELD) && Marker::isDecorative([Marker::DECORATIVE_FIELD => $l->getValue(Marker::DECORATIVE_FIELD)])) {
            return '<span class="text-muted">' . Marker::msg('ov_decorative') . '</span>';
        }
        $t = (string) $l->getValue('alt');
        return '' === $t ? '<span class="text-danger">' . Marker::msg('ov_missing') . '</span>' : rex_escape($t);
    });
}
$list->setColumnLabel('updatedate', Marker::msg('ov_col_changed'));
$list->setColumnFormat('updatedate', 'custom', static fn ($params) => rex_escape(rex_formatter::intlDateTime(strtotime((string) $params['list']->getValue('updatedate')), IntlDateFormatter::SHORT)));
$list->setColumnSortable('filename');
$list->setColumnSortable('updatedate');

$fragment = new rex_fragment();
$fragment->setVar('title', Marker::msg('ov_list_title'), false);
$fragment->setVar('body', $buttons . $list->get(), false);
echo $fragment->parse('core/page/section.php');
