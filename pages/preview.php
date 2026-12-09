<?php

/**
 * Ausgabebeispiel: Ein Bild durch alle (oder einen) Media-Manager-Typen schicken und mit dem Hinweis anzeigen.
 * Es wird nichts gespeichert und nichts im Medienpool geändert; gerendert wird in einem eigenen Temp-Cache.
 */

use FriendsOfRedaxo\ImageKiMarker\Marker;
use FriendsOfRedaxo\ImageKiMarker\Preview;

$types = array_column(rex_sql::factory()->getArray('SELECT name FROM ' . rex::getTable('media_manager_type') . ' ORDER BY name'), 'name');

$file = trim(rex_get('file', 'string', ''));
$file = '' !== $file ? basename($file) : '';
$status = rex_get('status', 'string', 'full');
$status = isset(Marker::LABELS[$status]) ? $status : 'full';
$type = rex_get('type', 'string', '');

$opt = static function (array $items, string $current): string {
    $o = '';
    foreach ($items as $value => $label) {
        $o .= '<option value="' . rex_escape((string) $value) . '"' . ((string) $value === $current ? ' selected' : '') . '>' . rex_escape((string) $label) . '</option>';
    }
    return $o;
};
$typeItems = ['' => Marker::msg('pv_choose')] + array_combine($types, $types);
$statusItems = [];
foreach (array_keys(Marker::LABELS) as $key) {
    $statusItems[$key] = '<label><input type="radio" name="status" value="' . $key . '"' . ($key === $status ? ' checked' : '') . '><span>' . rex_escape(Marker::optionLabel($key)) . '</span></label>';
}

$form = '<style>
.ikm-intro{display:flex;align-items:center;gap:14px;margin-bottom:18px}.ikm-intro .ikm-icon{width:44px;height:44px;font-size:20px}
.ikm-intro strong{display:block;font-size:20px}.ikm-intro span.t{opacity:.75}
.ikm-icon{display:inline-flex;align-items:center;justify-content:center;width:34px;height:34px;border-radius:6px;color:#fff;flex:none}.ikm-blue{background:#2f6fd0}
.ikm-pf{display:flex;flex-wrap:wrap;gap:16px 32px;align-items:flex-end;margin-bottom:20px;padding:14px 16px;border:1px solid rgba(128,128,128,.25);border-radius:6px;background:rgba(128,128,128,.08)}
.ikm-pf>div>label{margin:0 0 8px;font-weight:600;font-size:12px;display:block;opacity:.85}.ikm-pf .form-control{min-width:220px}.ikm-pf .input-group{min-width:320px}.ikm-pf .bootstrap-select{position:relative!important;min-width:240px;width:240px!important}.ikm-pf select.selectpicker{min-width:0!important}
.ikm-seg{display:flex;flex-wrap:wrap;gap:6px}.ikm-seg label{margin:0;font-weight:400;cursor:pointer;opacity:1}
.ikm-seg input{position:absolute;opacity:0;pointer-events:none}
.ikm-seg span{display:flex;align-items:center;padding:8px 12px;border:1px solid rgba(128,128,128,.35);border-radius:6px;font-size:13px;white-space:nowrap}
.ikm-seg label:hover span{background:rgba(128,128,128,.15)}
.ikm-seg input:checked+span{background:#2f6fd0;border-color:#2f6fd0;color:#fff}
.ikm-seg input:focus-visible+span{outline:2px solid #6aa0f0;outline-offset:2px}
.ikm-pgrid{display:block}
.ikm-pcard{border:1px solid rgba(128,128,128,.25);border-radius:6px;background:rgba(128,128,128,.08);overflow:hidden;display:flex;flex-direction:column}
.ikm-pcard header{padding:10px 12px;display:flex;justify-content:space-between;gap:8px;font-size:12px}.ikm-pcard header strong{font-size:13px;word-break:break-all}.ikm-pcard header span{opacity:.75;white-space:nowrap}
.ikm-pimg{flex:1;display:block;overflow:auto;padding:12px;background:repeating-conic-gradient(rgba(128,128,128,.18) 0 25%,transparent 0 50%) 0 0/16px 16px}
.ikm-zw{position:relative;display:block;width:fit-content;max-width:100%;margin:0 auto;line-height:0}
.ikm-pimg img{max-width:100%;width:auto;height:auto;display:block}
.ikm-zw.scaled{cursor:zoom-in}
.ikm-lb{position:fixed;inset:0;z-index:100000;display:flex;flex-direction:column;background:rgba(0,0,0,.96)}
.ikm-lb-bar{display:flex;justify-content:space-between;align-items:center;gap:16px;padding:12px 20px;color:#fff;font-size:13px}
.ikm-lb-bar button{border:1px solid rgba(255,255,255,.5);background:transparent;color:#fff;border-radius:6px;padding:6px 14px;font-size:13px;cursor:pointer}
.ikm-lb-bar button:hover,.ikm-lb-bar button:focus-visible{background:rgba(255,255,255,.18);outline:none}
.ikm-lb-body{flex:1;overflow:auto;padding:0 20px 20px;text-align:left}
.ikm-lb-body img{display:block;max-width:none;margin:0 auto;box-shadow:0 4px 30px rgba(0,0,0,.6)}
.ikm-zhint{display:none;font-size:12px;opacity:.85;padding:0 12px 10px}.ikm-zhint.on{display:block}
.ikm-pcard header span{display:flex;gap:10px}
.ikm-pcard.none{opacity:.7}.ikm-pcard.none .ikm-pimg{min-height:80px;font-size:12px}
.ikm-note{font-size:12px;opacity:.8;margin:-8px 0 16px 2px}
</style>'
    . '<div class="ikm-intro"><span class="ikm-icon ikm-blue"><i class="rex-icon fa-eye"></i></span><div><strong>' . Marker::msg('preview') . '</strong><span class="t">' . Marker::msg('pv_sub') . '</span></div></div>'
    . '<form method="get" action="' . rex_url::backendController() . '" class="ikm-pf">'
    . '<input type="hidden" name="page" value="image_ki_marker/preview">'
    . '<div><label>' . Marker::msg('pv_image') . '</label>' . rex_var_media::getWidget(1, 'file', $file, ['types' => 'gif,jpg,jpeg,png,webp']) . '</div>'
    . '<div><label>' . Marker::msg('pv_status') . '</label><div class="ikm-seg">' . implode('', $statusItems) . '</div></div>'
    . '<div><label for="ikm-type">' . Marker::msg('pv_type') . '</label><select class="form-control selectpicker" id="ikm-type" name="type" data-live-search="true" data-size="10">' . $opt($typeItems, $type) . '</select></div>'
    . '</form>'
    . '<script>(function(){var M=' . json_encode(['scaled' => Marker::msg('pv_scaled', '{0}'), 'close' => Marker::msg('pv_close')], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . ';
var lb=null,opener=null;
function closeLb(){if(!lb){return}document.removeEventListener("keydown",onKey);lb.parentNode.removeChild(lb);lb=null;document.body.style.overflow="";if(opener){opener.focus()}}
function onKey(e){if(e.key==="Escape"){closeLb()}}
function openLb(img,title,info){opener=document.activeElement;lb=document.createElement("div");lb.className="ikm-lb";lb.setAttribute("role","dialog");lb.setAttribute("aria-modal","true");lb.setAttribute("aria-label",title);
var bar=document.createElement("div");bar.className="ikm-lb-bar";var t=document.createElement("span");t.textContent=title+" · "+info;var b=document.createElement("button");b.type="button";b.textContent=M.close+" (Esc)";b.addEventListener("click",closeLb);bar.appendChild(t);bar.appendChild(b);
var body=document.createElement("div");body.className="ikm-lb-body";var im=document.createElement("img");im.src=img.src;im.alt=img.alt;body.appendChild(im);
body.addEventListener("click",function(e){if(e.target===body){closeLb()}});
lb.appendChild(bar);lb.appendChild(body);document.body.appendChild(lb);document.body.style.overflow="hidden";document.addEventListener("keydown",onKey);b.focus()}
function setup(w){var img=w.querySelector("img"),hint=w.parentNode.nextElementSibling,nat=parseInt(w.getAttribute("data-w"),10),h=parseInt(img.getAttribute("height"),10),title=w.getAttribute("data-title")||"";
function check(){var shown=img.clientWidth,sc=shown<nat-1;w.classList.toggle("scaled",sc);w.setAttribute("tabindex",sc?"0":"-1");hint.classList.toggle("on",sc);if(sc){hint.textContent=M.scaled.replace("{0}",Math.round(shown/nat*100))}}
check();img.addEventListener("load",check);window.addEventListener("load",check);window.addEventListener("resize",check);
function open(){if(w.classList.contains("scaled")){openLb(img,title,nat+" × "+h+" px")}}
w.addEventListener("click",open);w.addEventListener("keydown",function(e){if(e.key==="Enter"||e.key===" "){e.preventDefault();open()}})}
function init(){document.querySelectorAll(".ikm-zw").forEach(setup)}if("loading"===document.readyState){document.addEventListener("DOMContentLoaded",init)}else{init()}})();</script>'
    . '<script>(function(){var f=document.querySelector(".ikm-pf"),sent=false;function go(){if(sent){return}sent=true;f.submit()}
f.querySelectorAll(".ikm-seg input").forEach(function(e){e.addEventListener("change",go)});
if(window.jQuery){window.jQuery("#ikm-type,#REX_MEDIA_1").on("change",go)}})();</script>'
    . '<div class="ikm-note">' . Marker::msg('pv_note') . '</div>';

$body = $form;
if ('' !== $file && !is_file(rex_path::media($file))) {
    $body .= rex_view::warning(Marker::msg('pv_notfound'));
} else {
    if ('' === $file) {
        $body .= '<div class="ikm-note" style="margin-top:0">' . Marker::msg('pv_example') . '</div>';
    }
    $show = '' !== $type && in_array($type, $types, true) ? [$type] : [];
    if ([] === $show) {
        $body .= rex_view::info(Marker::msg('pv_choose_hint'));
    }
    $cards = '';
    foreach ($show as $t) {
        $r = Preview::render($t, $file, $status);
        if (null === $r) {
            $cards .= '<div class="ikm-pcard none"><header><strong>' . rex_escape($t) . '</strong><span>' . Marker::msg('pv_noimg') . '</span></header><div class="ikm-pimg">' . Marker::msg('pv_noimg_text') . '</div></div>';
            continue;
        }
        $cards .= '<div class="ikm-pcard"><header><strong>' . rex_escape($t) . '</strong><span>' . $r['w'] . ' × ' . $r['h'] . ' px · ' . number_format($r['bytes'] / 1024, 0, Marker::msg('number_decimal'), Marker::msg('number_thousands')) . ' KB</span></header>'
            . '<div class="ikm-pimg"><div class="ikm-zw" data-w="' . $r['w'] . '" data-title="' . rex_escape($t) . '" role="button"><img src="' . $r['src'] . '" alt="' . rex_escape($t) . '" width="' . $r['w'] . '" height="' . $r['h'] . '"></div></div><div class="ikm-zhint"></div></div>';
    }
    if ('' !== $cards) {
        $body .= '<div class="ikm-pgrid">' . $cards . '</div>';
    }
}

$fragment = new rex_fragment();
$fragment->setVar('body', $body, false);
echo $fragment->parse('core/page/section.php');
