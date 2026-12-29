<?php

$csrf = rex_csrf_token::factory('addon_zip');
$addons = rex_addon::getRegisteredAddons();
ksort($addons);
$message = '';

if (rex_request_method() === 'post') {
    // one button per AddOn, or all ticked ones
    $names = rex_post('single', 'string') ? [rex_post('single', 'string')] : rex_post('addons', 'array');
    $chosen = array_values(array_intersect_key($addons, array_flip(array_filter($names, is_string(...)))));
    if (!$csrf->isValid()) {
        $message = rex_view::error(rex_i18n::msg('csrf_token_invalid'));
    } elseif (!$chosen) {
        $message = rex_view::warning(rex_i18n::msg('addon_zip_nothing'));
    } else {
        try {
            $path = addon_zip::create($chosen);
            // also removes the file when the browser stops the download
            register_shutdown_function(static fn () => rex_file::delete($path));
            rex_response::cleanOutputBuffers();
            rex_response::sendFile($path, 'application/zip', 'attachment', addon_zip::fileName($chosen));
            exit;
        } catch (rex_exception $e) {
            rex_logger::logException($e);
            $message = rex_view::error(rex_i18n::msg('addon_zip_failed'));
        }
    }
}

echo $message;

$rows = '';
foreach ($addons as $name => $addon) {
    $files = addon_zip::files($addon);
    $size = array_sum(array_map(filesize(...), $files));
    $status = $addon->isAvailable() ? 'active' : ($addon->isInstalled() ? 'inactive' : 'not_installed');
    $safe = rex_escape($name);
    $rows .= '<tr><td class="rex-table-icon"><input type="checkbox" id="addon-zip-' . $safe . '" name="addons[]" value="' . $safe . '"></td>'
        . '<td><label for="addon-zip-' . $safe . '" style="margin:0">' . $safe . '</label></td>'
        . '<td>' . rex_escape((string) $addon->getVersion()) . '</td><td>' . rex_escape((string) $addon->getAuthor()) . '</td>'
        . '<td>' . rex_i18n::msg('addon_zip_' . $status) . '</td><td>' . count($files) . '</td><td>' . rex_formatter::bytes($size) . '</td>'
        . '<td class="rex-table-action"><button class="btn btn-primary btn-xs" type="submit" name="single" value="' . $safe . '"><i class="rex-icon fa-download"></i> ' . rex_i18n::msg('addon_zip_download') . '</button></td></tr>';
}
$head = '<th class="rex-table-icon"><input type="checkbox" id="addon-zip-all" aria-label="' . rex_i18n::msg('addon_zip_all') . '"></th>';
foreach (['name', 'version', 'author', 'status', 'files', 'size'] as $key) {
    $head .= '<th>' . rex_i18n::msg('addon_zip_' . $key) . '</th>';
}

$fragment = new rex_fragment();
$fragment->setVar('title', rex_i18n::msg('addon_zip_list'));
$fragment->setVar('content', '<table class="table table-hover"><thead><tr>' . $head . '<th></th></tr></thead><tbody>' . $rows . '</tbody></table>', false);
$fragment->setVar('buttons', '<button class="btn btn-save" type="submit"><i class="rex-icon fa-download"></i> ' . rex_i18n::msg('addon_zip_download_chosen') . '</button>', false);
echo rex_view::info(rex_i18n::msg('addon_zip_info'));
echo '<form id="addon-zip" action="' . rex_url::currentBackendPage() . '" method="post" data-pjax="false">' . $csrf->getHiddenField() . $fragment->parse('core/page/section.php') . '</form>';
?>
<script nonce="<?= rex_response::getNonce() ?>">
document.getElementById("addon-zip-all").addEventListener("change", (event) => {
  document.querySelectorAll("#addon-zip input[name='addons[]']").forEach((box) => { box.checked = event.target.checked; });
});
</script>
