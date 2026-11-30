<?php

use FriendsOfRedaxo\FormStudio\Texts;

$addon = rex_addon::get('form_studio');
$csrf = rex_csrf_token::factory('form_studio_texts');
$user = rex::getUser();

if (!$user || (!$user->isAdmin() && !$user->hasPerm('form_studio[]'))) {
    echo rex_view::error(rex_i18n::msg('form_studio_texts_denied'));
    return;
}

// Nur Sprachen, die der Benutzer bearbeiten darf
$clangs = array_filter(rex_clang::getAll(), static fn (rex_clang $c): bool => $user->getComplexPerm('clang')->hasPerm($c->getId()));
// Vorbelegte Suche, z. B. für Verweise aus anderen AddOns: ?page=form_studio/texts&search=Weiter
$search = trim(rex_request('search', 'string', ''));

if ('post' === rex_request::requestMethod()) {
    $posted = rex_post('texts', 'array', []);
    if (!$csrf->isValid()) {
        echo rex_view::error(rex_i18n::msg('csrf_token_invalid'));
    } elseif (1 !== rex_post('texts_complete', 'int', 0)) {
        // letztes Feld des Formulars fehlt: PHP hat Eingaben abgeschnitten (max_input_vars)
        echo rex_view::error(rex_i18n::msg('form_studio_texts_incomplete'));
    } else {
        $saved = $addon->getConfig('texts', []);
        $saved = is_array($saved) ? $saved : [];
        foreach ($clangs as $clang) {
            $clean = [];
            foreach (Texts::TEXTS as $key => $text) {
                $value = $posted[$clang->getId()][$key] ?? '';
                $value = is_string($value) ? trim(str_replace("\r\n", "\n", $value)) : '';
                if (empty($text['multiline'])) {
                    $value = (string) preg_replace('/\s*\n\s*/', ' ', $value);
                }
                // nur eigene Texte speichern – ein unveränderter Standard bleibt Standard
                if ('' !== $value && $value !== Texts::defaultText($key, Texts::language($clang->getId()))) {
                    $clean[$key] = $value;
                }
            }
            unset($saved[$clang->getId()]);
            if ($clean) {
                $saved[$clang->getId()] = $clean;
            }
        }
        $addon->setConfig('texts', $saved);
        Texts::reset();
        echo rex_view::success(rex_i18n::msg('form_studio_texts_saved'));
    }
}

$many = count($clangs) > 1;
$backendLanguage = rex_i18n::getLanguage();
$content = '<p class="help-block">' . rex_i18n::msg('form_studio_texts_intro') . '</p>';
foreach (Texts::groups() as $group => $keys) {
    $rows = '';
    foreach ($keys as $key) {
        $default = Texts::defaultText($key, $backendLanguage);
        $haystack = [$key, Texts::TEXTS[$key]['de'], Texts::TEXTS[$key]['en']];
        $inputs = '';
        foreach ($clangs as $clang) {
            $id = 'fs-text-' . $clang->getId() . '-' . $key;
            $value = Texts::configured($key, $clang->getId());
            $haystack[] = $value;
            $attr = ' class="form-control" id="' . $id . '" name="texts[' . $clang->getId() . '][' . $key . ']" aria-describedby="fs-text-help-' . $key . '"'
                . ' placeholder="' . rex_escape(Texts::defaultText($key, Texts::language($clang->getId()))) . '" lang="' . rex_escape(Texts::language($clang->getId())) . '"';
            $inputs .= '<label for="' . $id . '"' . ($many ? '' : ' class="sr-only"') . '><span class="sr-only">' . rex_escape($default) . ' – </span>' . rex_escape($clang->getName()) . '</label>'
                . (empty(Texts::TEXTS[$key]['multiline'])
                    ? '<input type="text"' . $attr . ' value="' . rex_escape($value) . '">'
                    : '<textarea rows="3"' . $attr . '>' . rex_escape($value) . '</textarea>');
        }
        $placeholders = Texts::placeholders($key);
        $rows .= '<div class="row form-group" data-fs-text="' . rex_escape(mb_strtolower(implode("\n", $haystack))) . '">'
            . '<div class="col-sm-5"><strong>' . rex_escape($default) . '</strong>'
            . '<p class="help-block" id="fs-text-help-' . $key . '"><code>' . $key . '</code>'
            . ($placeholders ? ' · ' . rex_i18n::msg('form_studio_texts_placeholders') . ' <code>' . implode('</code> <code>', $placeholders) . '</code>' : '') . '</p></div>'
            . '<div class="col-sm-7">' . $inputs . '</div></div>';
    }
    $content .= '<fieldset data-fs-text-group><legend>' . rex_i18n::msg('form_studio_texts_group_' . $group) . '</legend>' . $rows . '</fieldset>';
}
$content .= '<input type="hidden" name="texts_complete" value="1">';

echo '<div class="form-group"><label for="fs-text-search">' . rex_i18n::msg('form_studio_texts_search') . '</label>'
    . '<input class="form-control" type="search" id="fs-text-search" value="' . rex_escape($search) . '" autocomplete="off" aria-describedby="fs-text-search-help fs-text-count">'
    . '<p class="help-block"><span id="fs-text-search-help">' . rex_i18n::msg('form_studio_texts_search_help') . '</span> <span id="fs-text-count" role="status" data-text="' . rex_i18n::msg('form_studio_texts_found', '{0}', '{1}') . '"></span></p></div>';

$fragment = new rex_fragment();
$fragment->setVar('title', rex_i18n::msg('form_studio_texts_title'), false);
$fragment->setVar('body', $content, false);
$fragment->setVar('buttons', '<button class="btn btn-save" type="submit">' . rex_i18n::msg('form_studio_texts_save') . '</button>', false);
echo '<form method="post" action="' . rex_url::currentBackendPage() . '" data-fs-texts>' . $csrf->getHiddenField()
    . '<input type="hidden" name="search" value="' . rex_escape($search) . '">' . $fragment->parse('core/page/section.php') . '</form>';
?>
<script nonce="<?= rex_response::getNonce() ?>">
(function () {
    var search = document.getElementById('fs-text-search');
    var form = document.querySelector('form[data-fs-texts]');
    var count = document.getElementById('fs-text-count');
    if (!search || !form) { return; }
    var rows = [].slice.call(form.querySelectorAll('[data-fs-text]'));
    function filter() {
        var q = search.value.trim().toLowerCase();
        var found = 0;
        rows.forEach(function (row) {
            // auch gerade eingegebene, noch nicht gespeicherte Texte finden
            var typed = [].map.call(row.querySelectorAll('input, textarea'), function (i) { return i.value; }).join('\n').toLowerCase();
            var hit = !q || (row.getAttribute('data-fs-text') + '\n' + typed).indexOf(q) !== -1;
            row.hidden = !hit;
            if (hit) { found++; }
        });
        [].forEach.call(form.querySelectorAll('[data-fs-text-group]'), function (group) {
            group.hidden = !group.querySelector('[data-fs-text]:not([hidden])');
        });
        count.textContent = q ? count.getAttribute('data-text').replace('{0}', found).replace('{1}', rows.length) : '';
        form.elements.search.value = search.value;
    }
    search.addEventListener('input', filter);
    filter();
})();
</script>
