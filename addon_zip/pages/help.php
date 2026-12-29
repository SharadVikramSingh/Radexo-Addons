<?php

ob_start();
require rex_path::addon('addon_zip', 'help.php');
$fragment = new rex_fragment();
$fragment->setVar('title', rex_i18n::msg('addon_zip_help'), false);
$fragment->setVar('body', ob_get_clean(), false);
echo $fragment->parse('core/page/section.php');
