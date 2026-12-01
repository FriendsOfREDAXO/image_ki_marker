<?php

$version = rex_addon::get('image_ki_marker')->getVersion();
echo rex_view::title(rex_i18n::msg('image_ki_marker_title') . ' <small style="opacity:.7;font-size:.6em;">v' . rex_escape($version) . '</small>');

rex_be_controller::includeCurrentPageSubPath();
