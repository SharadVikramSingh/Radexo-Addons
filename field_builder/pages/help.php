<?php

ob_start();
require rex_path::addon('field_builder', 'help.php');
$fragment = new rex_fragment();
$fragment->setVar('title', rex_i18n::msg('field_builder_help'), false);
$fragment->setVar('body', ob_get_clean(), false);
echo $fragment->parse('core/page/section.php');
