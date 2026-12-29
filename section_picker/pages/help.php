<?php

ob_start();
require rex_path::addon('section_picker', 'help.php');
$fragment = new rex_fragment();
$fragment->setVar('title', rex_i18n::msg('section_picker_help'), false);
$fragment->setVar('body', ob_get_clean(), false);
echo $fragment->parse('core/page/section.php');
