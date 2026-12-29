<?php

// Help in German (default) or English. Used by the "Help" tab and by AddOns → Help.
$addon = rex_addon::get('section_picker');
$language = 'en' === rex_get('help_lang', 'string') ? 'en' : 'de';
$markdown = rex_file::get($addon->getPath('README.' . $language . '.md'), '');

[$toc, $content] = rex_markdown::factory()->parseWithToc($markdown, 2, 3, [
    rex_markdown::SOFT_LINE_BREAKS => false,
    rex_markdown::HIGHLIGHT_PHP => true,
]);

// pictures: before the installation they are not public yet, so they are put into the page
$content = preg_replace_callback('~<img src="assets/(help/[\w-]+\.webp)"([^>]*)>~', static function (array $m) use ($addon) {
    if (is_file($addon->getAssetsPath($m[1]))) {
        $url = rex_escape($addon->getAssetsUrl($m[1]) . '?v=' . $addon->getVersion());
        return '<a href="' . $url . '" target="_blank"><img src="' . $url . '" loading="lazy"' . $m[2] . '></a>';
    }
    return '<img src="data:image/webp;base64,' . base64_encode((string) rex_file::get($addon->getPath('assets/' . $m[1]))) . '"' . $m[2] . '>';
}, $content);

$links = '';
foreach (['de' => 'Deutsch', 'en' => 'English'] as $key => $label) {
    $params = array_filter(['subpage' => rex_get('subpage', 'string'), 'package' => rex_get('package', 'string')]) + ['help_lang' => $key];
    $links .= '<a class="btn btn-xs ' . ($key === $language ? 'btn-primary' : 'btn-default') . '" lang="' . $key . '" href="' . rex_url::currentBackendPage($params) . '"' . ($key === $language ? ' aria-current="true"' : '') . '>' . $label . '</a> ';
}

$fragment = new rex_fragment();
$fragment->setVar('toc', $toc, false);
$fragment->setVar('content', $content, false);
?>
<style nonce="<?= rex_response::getNonce() ?>">
.addon-help-language { margin-bottom: 15px; text-align: right }
.addon-help img { max-width: 100%; height: auto; margin: 6px 0 10px; border: 1px solid #c1c9d4; border-radius: 6px }
.addon-help li { margin-bottom: 4px }
.addon-help p:has(img) + ol > li::marker { color: #d6336c; font-weight: 700 }
</style>
<div class="addon-help" lang="<?= $language ?>">
    <div class="addon-help-language"><?= $links ?></div>
    <?= $fragment->parse('core/page/docs.php') ?>
</div>
