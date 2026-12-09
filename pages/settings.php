<?php

/**
 * Einstellungen: Position und Deckkraft des Hinweises im Bild.
 * Nach dem Speichern werden die Bild-Adressen (Buster) der gekennzeichneten Bilder erneuert, damit die Änderung sofort überall sichtbar ist.
 */

use FriendsOfRedaxo\ImageKiMarker\Marker;

$addon = rex_addon::get('image_ki_marker');
$csrf = rex_csrf_token::factory('image_ki_marker_settings');
$message = '';

if (rex_post('save', 'bool')) {
    if (!$csrf->isValid()) {
        $message = rex_view::error(rex_i18n::msg('csrf_token_invalid'));
    } else {
        $pos = rex_post('position', 'string', 'bottom-right');
        $scheme = rex_post('scheme', 'string', 'light');
        $size = rex_post('size', 'string', 'normal');
        $scheme = isset(Marker::SCHEMES[$scheme]) ? $scheme : 'light';
        $customBg = Marker::normalizeHex(rex_post('custom_bg', 'string', ''));
        $customFg = Marker::normalizeHex(rex_post('custom_fg', 'string', ''));
        $error = '';
        // Alt-Text-Feld: leer = automatisch, sonst nur ein vorhandenes Textfeld
        $altField = rex_post('alt_field', 'string', '');
        if ('' !== $altField && !isset(Marker::altFieldChoices()[$altField])) {
            $error = Marker::msg('st_err_alt_field');
        }
        if ('' === $error && 'custom' === $scheme) {
            if (null === $customBg || null === $customFg) {
                $error = Marker::msg('st_err_hex');
            } elseif (Marker::contrast($customBg, $customFg) < Marker::MIN_CONTRAST) {
                $error = Marker::msg('st_err_contrast', number_format(Marker::contrast($customBg, $customFg), 2, Marker::msg('number_decimal'), ''));
            }
        }
        if ('' !== $error) {
            $message = rex_view::error($error);
        } else {
            $addon->setConfig('size', isset(Marker::SIZES[$size]) ? $size : 'normal');
            $addon->setConfig('position', isset(Marker::POSITIONS[$pos]) ? $pos : 'bottom-right');
            $addon->setConfig('opacity', max(30, min(100, rex_post('opacity', 'int', 80))));
            $addon->setConfig('scheme', $scheme);
            $addon->setConfig('alt_field', $altField);
            if (null !== $customBg && null !== $customFg) {
                $addon->setConfig('custom_bg', $customBg);
                $addon->setConfig('custom_fg', $customFg);
            }
            $n = Marker::renewBusters();
            $message = rex_view::success(Marker::msg('st_saved', (string) $n));
        }
    }
}
echo $message;

$options = '';
foreach (Marker::translated('pos', Marker::POSITIONS) as $key => $label) {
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
    'light' => '<i class="ikm-sw" style="background:#fff;border-color:#999"></i>' . rex_escape(Marker::msg('scheme_light')),
    'dark' => '<i class="ikm-sw" style="background:#000"></i>' . rex_escape(Marker::msg('scheme_dark')),
    'custom' => '<i class="ikm-sw" style="background:linear-gradient(135deg,#e5484d,#f5d90a,#30a46c,#3e63dd)"></i>' . rex_escape(Marker::msg('scheme_custom')),
];
$curBg = Marker::customBackground();
$curFg = Marker::customText();
$colorField = static fn (string $name, string $label, string $val): string => '<label class="ikm-cf"><span>' . $label . '</span><input type="color" data-for="' . $name . '" value="' . $val . '" aria-label="' . $label . ' ' . Marker::msg('st_pick') . '">'
    . '<input type="text" class="form-control" id="' . $name . '" name="' . $name . '" value="' . $val . '" maxlength="7" spellcheck="false" autocomplete="off"></label>';
$customPanel = '<div class="ikm-custom" id="ikm-custom">'
    . $colorField('custom_bg', Marker::msg('st_bg'), $curBg) . $colorField('custom_fg', Marker::msg('st_fg'), $curFg)
    . '<div class="ikm-check" id="ikm-check" role="status" aria-live="polite"></div></div>';

$rows = $row('fa-arrows', 'blue', Marker::msg('st_position'), Marker::msg('st_position_text'),
    $seg('position', $esc(Marker::translated('pos', Marker::POSITIONS)), Marker::position(), 'ikm-grid2'))
    . $row('fa-adjust', 'purple', Marker::msg('st_colors'), Marker::msg('st_colors_text'),
        $seg('scheme', $schemeItems, Marker::scheme(), 'ikm-stack') . $customPanel)
    . $row('fa-text-height', 'green', Marker::msg('st_size'), Marker::msg('st_size_text'),
        $seg('size', $esc(Marker::translated('size', Marker::SIZES)), Marker::size()))
    . $row('fa-tint', 'orange', Marker::msg('st_opacity'), Marker::msg('st_opacity_text'),
        '<div class="ikm-range"><input type="range" min="30" max="100" step="5" id="ki-opacity" name="opacity" value="' . Marker::opacity() . '"><output id="ki-opacity-out">' . Marker::opacity() . ' %</output></div>');

// Alt-Text-Feld: „Automatisch“ zeigt, welches Feld dann genommen wird
$altChoices = Marker::altFieldChoices();
$altCurrent = (string) $addon->getConfig('alt_field', '');
$altAuto = isset($altChoices['med_alt']) ? 'med_alt' : (isset($altChoices['med_description']) ? 'med_description' : '');
$altOptions = '<option value="">' . rex_escape('' !== $altAuto ? Marker::msg('st_alt_field_auto', $altAuto) : Marker::msg('st_alt_field_none')) . '</option>';
foreach ($altChoices as $name => $title) {
    $altOptions .= '<option value="' . rex_escape($name) . '"' . ($name === $altCurrent ? ' selected' : '') . '>' . rex_escape($name . ('' !== $title && $title !== $name ? ' – ' . $title : '')) . '</option>';
}
$rows .= $row('fa-font', 'red', Marker::msg('st_alt_field'), Marker::msg('st_alt_field_text'),
    '<select class="form-control" name="alt_field" id="ikm-alt-field">' . $altOptions . '</select>');

$content = '<style>
.ikm-intro{display:flex;align-items:center;gap:14px;margin-bottom:18px}.ikm-intro .ikm-icon{width:44px;height:44px;font-size:20px}
.ikm-intro strong{display:block;font-size:20px}.ikm-intro span.t{opacity:.75}
.ikm-save{text-align:right}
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
.ikm-range{display:flex;align-items:center;gap:12px}.ikm-range input{flex:1;accent-color:#2f6fd0}.ikm-range output{width:52px;text-align:right;font-size:15px;font-weight:600;color:inherit!important;opacity:1!important}
.ikm-icon{display:inline-flex;align-items:center;justify-content:center;width:34px;height:34px;border-radius:6px;color:#fff;flex:none}
.ikm-green{background:#3f8f4f}.ikm-blue{background:#2f6fd0}.ikm-orange{background:#c97a1c}.ikm-purple{background:#6a4fc4}.ikm-red{background:#c0443c}
.ikm-preview{position:relative;height:150px;border-radius:6px;overflow:hidden;margin-bottom:22px;background:linear-gradient(135deg,#46576b,#1f2a37 55%,#6b4f3a)}
.ikm-preview span{position:absolute;padding:5px 10px;font:600 13px/1.2 sans-serif;margin:0}
.ikm-custom{display:none;margin-top:10px;padding:10px;border:1px solid rgba(128,128,128,.3);border-radius:6px}.ikm-custom.on{display:block}
.ikm-cf{display:flex;align-items:center;gap:8px;margin:0 0 8px;font-weight:400}.ikm-cf>span{width:52px;font-size:12px;opacity:.8}
.ikm-cf input[type=color]{width:38px;height:34px;padding:2px;border:1px solid rgba(128,128,128,.4);border-radius:6px;background:transparent;cursor:pointer;flex:none}
.ikm-cf input[type=text]{width:110px;font-family:monospace}
.ikm-check{font-size:12px;line-height:1.4;padding:8px 10px;border-radius:6px;border:1px solid transparent}
.ikm-check.ok{background:rgba(63,143,79,.18);border-color:#3f8f4f}.ikm-check.bad{background:rgba(192,68,60,.18);border-color:#c0443c}.ikm-check.warn{background:rgba(201,122,28,.18);border-color:#c97a1c}
@media(max-width:800px){.ikm-row{flex-wrap:wrap}.ikm-row-ctl{width:100%}}
</style>'
    . '<form action="' . rex_url::currentBackendPage() . '" method="post">'
    . $csrf->getHiddenField()
    . '<div class="ikm-intro"><span class="ikm-icon ikm-blue"><i class="rex-icon fa-sliders"></i></span><div><strong>' . Marker::msg('st_title') . '</strong><span class="t">' . Marker::msg('st_sub') . '</span></div></div>'
    . '<div class="ikm-label">' . Marker::msg('st_preview') . '</div><div class="ikm-preview"><span id="ikm-pv">KI-generiert</span></div>'
    . '<div class="ikm-label">' . Marker::msg('settings') . '</div><div class="ikm-list">' . $rows . '</div>'
    . '<div class="ikm-save"><button class="btn btn-save" type="submit" name="save" value="1">' . Marker::msg('st_save') . '</button></div>'
    . '</form>'
    . '<script>(function(){var T=' . json_encode(['hex' => Marker::msg('js_hex'), 'low' => Marker::msg('js_low'), 'aa' => Marker::msg('js_aa'), 'aaa' => Marker::msg('js_aaa'), 'warn' => Marker::msg('js_warn'), 'dec' => Marker::msg('number_decimal')], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . ';var q=function(i){return document.getElementById(i)},pv=q("ikm-pv"),btn=document.querySelector("button[name=save]"),r=function(n){return document.querySelector("input[name="+n+"]:checked").value};
function hex(v){v=(v||"").trim().replace(/^#/,"");if(/^[0-9a-f]{3}$/i.test(v))v=v.replace(/./g,function(c){return c+c});return /^[0-9a-f]{6}$/i.test(v)?"#"+v.toLowerCase():null}
function lum(h){var l=0;[[.2126,1],[.7152,3],[.0722,5]].forEach(function(w){var c=parseInt(h.substr(w[1],2),16)/255;l+=w[0]*(c<=.03928?c/12.92:Math.pow((c+.055)/1.055,2.4))});return l}
function ratio(a,b){var x=lum(a),y=lum(b);return (Math.max(x,y)+.05)/(Math.min(x,y)+.05)}
function rgba(h,o){return "rgba("+parseInt(h.substr(1,2),16)+","+parseInt(h.substr(3,2),16)+","+parseInt(h.substr(5,2),16)+","+o+")"}
function up(){var s=r("scheme"),op=parseInt(q("ki-opacity").value,10)||80,o=op/100,p=r("position"),z={small:.8,normal:1,large:1.25}[r("size")]||1,bg="#ffffff",fg="#000000",ok=true,box=q("ikm-custom"),chk=q("ikm-check");
if(s==="dark"){bg="#000000";fg="#ffffff"}
box.classList.toggle("on",s==="custom");
if(s==="custom"){var b=hex(q("custom_bg").value),f=hex(q("custom_fg").value);
 document.querySelector("[data-for=custom_bg]").value=b||"#ffffff";document.querySelector("[data-for=custom_fg]").value=f||"#000000";
 if(!b||!f){ok=false;chk.className="ikm-check bad";chk.textContent=T.hex}
 else{bg=b;fg=f;var c=ratio(b,f),t=c.toFixed(2).replace(".",T.dec)+" : 1";
  if(c<4.5){ok=false;chk.className="ikm-check bad";chk.textContent=T.low.replace("{0}",t)}
  else{chk.className="ikm-check ok";chk.textContent=(c>=7?T.aaa:T.aa).replace("{0}",t)}
  if(ok&&op<90){chk.className="ikm-check warn";chk.textContent+=" "+T.warn}}}
q("ki-opacity-out").textContent=op+" %";
pv.style.background=rgba(bg,o);pv.style.color=fg;pv.style.fontSize=(13*z)+"px";
pv.style.top=pv.style.bottom=pv.style.left=pv.style.right="auto";pv.style[p.indexOf("top")===0?"top":"bottom"]="0";pv.style[p.slice(-5)==="right"?"right":"left"]="0";
btn.disabled=!ok}
document.querySelectorAll("[data-for]").forEach(function(c){c.addEventListener("input",function(){q(c.getAttribute("data-for")).value=c.value;up()})});
document.querySelectorAll(".ikm-seg input,#ki-opacity,#custom_bg,#custom_fg").forEach(function(e){e.addEventListener("input",up)});up();})();</script>';

$fragment = new rex_fragment();
$fragment->setVar('body', $content, false);
echo $fragment->parse('core/page/section.php');

$info = '<p style="margin:0">' . Marker::msg('st_texts_text') . '</p>';
$fragment = new rex_fragment();
$fragment->setVar('title', Marker::msg('st_texts'), false);
$fragment->setVar('body', $info, false);
echo $fragment->parse('core/page/section.php');
