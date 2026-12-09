<?php

/**
 * Wartung: Buster der gekennzeichneten Bilder erneuern.
 */

use FriendsOfRedaxo\ImageKiMarker\Marker;

$csrf = rex_csrf_token::factory('image_ki_marker');
$message = '';

if (rex_post('renew', 'bool')) {
    if (!$csrf->isValid()) {
        $message = rex_view::error(rex_i18n::msg('csrf_token_invalid'));
    } else {
        $n = Marker::renewBusters();
        $message = rex_view::success(Marker::msg('mt_done', (string) $n));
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
.ikm-more{margin-top:24px}.ikm-more h3{font-size:16px;font-weight:600;margin:0 0 10px}.ikm-more p{font-size:14px;line-height:1.6;margin:0 0 10px;max-width:900px}
@media(max-width:800px){.ikm-row{flex-wrap:wrap}}
</style>'
    . '<div class="ikm-intro"><span class="ikm-icon ikm-orange"><i class="rex-icon fa-wrench"></i></span><div><strong>' . Marker::msg('maintenance') . '</strong><span class="t">' . Marker::msg('mt_sub') . '</span></div></div>'
    . '<div class="ikm-label">' . Marker::msg('mt_actions') . '</div>'
    . '<form action="' . rex_url::currentBackendPage() . '" method="post"><div class="ikm-list"><div class="ikm-row">'
    . '<span class="ikm-icon ikm-blue"><i class="rex-icon fa-refresh"></i></span>'
    . '<div class="ikm-row-text"><strong>' . Marker::msg('mt_renew') . '</strong><span>' . Marker::msg('mt_renew_text') . '</span></div>'
    . '<div class="ikm-row-ctl"><span class="ikm-pill">' . Marker::msg('mt_count', (string) $count) . '</span>'
    . $csrf->getHiddenField()
    . '<button class="btn btn-primary" type="submit" name="renew" value="1"' . (0 === $count ? ' disabled' : '') . '>' . Marker::msg('mt_button') . '</button></div>'
    . '</div></div></form>'
    . '<div class="ikm-more"><h3>' . Marker::msg('mt_when') . '</h3>'
    . '<p>' . Marker::msg('mt_p1') . '</p>'
    . '<p>' . Marker::msg('mt_p2') . '</p></div>';

$fragment = new rex_fragment();
$fragment->setVar('body', $content, false);
echo $fragment->parse('core/page/section.php');
