<?php

namespace FriendsOfRedaxo\FormStudio;

use rex_addon;
use rex_clang;
use rex_csrf_token;
use rex_media;
use rex_url;

/**
 * Frontend-Ausgabe eines Formulars (framework-freies Markup mit fs-Klassen, progressive enhancement mit assets/form-studio.js).
 * Ohne JavaScript ist es ein vollständiges, einseitiges Formular.
 */
final class Renderer
{
    /** Elemente, die zusätzliche Klassen bekommen können */
    public const CLASS_KEYS = ['form', 'control', 'select', 'textarea', 'checkbox', 'radio', 'button_primary', 'button_secondary'];

    /**
     * @param array<string, mixed> $values bisherige Eingaben (nach Fehlern)
     * @param array<string, string> $errors Feldname => Meldung
     * @param array{success_text?: string, wrapper_class?: string} $options Vorgaben je Platzierung (Modul)
     */
    public static function render(Form $form, array $values = [], array $errors = [], string $formError = '', array $options = []): string
    {
        $id = 'fs-' . $form->id;
        $steps = $form->steps();
        $multi = count($steps) > 1;
        if (!$values && !$errors) {
            $values = self::presets($form);
        }
        $visible = $form->visibility($values);
        $config = self::clientConfig($form, $multi);

        $html = '<div class="fs' . self::wrapperClass($options) . '" id="' . $id . '">';
        $html .= self::assets();
        $html .= '<form class="fs-form" method="post" action="' . rex_escape(self::actionUrl()) . '#' . $id . '" novalidate data-fs-form'
            . ($multi ? ' data-fs-steps="' . count($steps) . '"' : '')
            . ($config ? ' data-fs-config="' . rex_escape(json_encode($config, JSON_UNESCAPED_UNICODE)) . '"' : '') . '>';
        $html .= '<input type="hidden" name="form_studio_id" value="' . $form->id . '">';
        $html .= rex_csrf_token::factory('form_studio_' . $form->id)->getHiddenField();
        $ts = Processor::timestamp();
        $html .= '<input type="hidden" name="form_studio_ts" value="' . rex_escape($ts) . '">';
        // Nachweis für einen echten Browser: form-studio.js überträgt den Wert in form_studio_js
        $html .= '<input type="hidden" name="form_studio_js" value="" data-fs-proof="' . rex_escape(strrev(SpamGuard::jsProof($ts))) . '">';
        // Honeypot (für Menschen unsichtbar, auch für Screenreader ausgeblendet)
        $html .= '<div class="fs-hp" aria-hidden="true"><label>Website<input type="text" name="form_studio_website" tabindex="-1" autocomplete="off"></label></div>';

        if ('' !== $formError || $errors) {
            $html .= '<div class="fs-alert fs-alert--danger" role="alert" tabindex="-1" data-fs-error-summary><p><strong>'
                . rex_escape($formError ?: self::t($form, 'error_summary')) . '</strong></p>';
            if ($errors) {
                $html .= '<ul class="fs-alert__list">';
                foreach ($errors as $name => $message) {
                    $html .= '<li><a href="#' . $id . '-' . rex_escape($name) . '">' . rex_escape($message) . '</a></li>';
                }
                $html .= '</ul>';
            }
            $html .= '</div>';
        }

        if ($multi) {
            $html .= '<ol class="fs-progress" aria-label="' . rex_escape(self::t($form, 'nav_progress')) . '" data-fs-progress>';
            foreach ($steps as $i => $step) {
                $html .= '<li data-fs-progress-item="' . $i . '"' . self::condAttr($step) . '><span class="fs-progress__nr">' . ($i + 1) . '</span><span class="fs-progress__label">'
                    . rex_escape((string) ($step['title'] ?? self::t($form, 'step_default', ['nr' => $i + 1]))) . '</span></li>';
            }
            // Eigener letzter Reiter zur Kontrolle (nur mit JavaScript, ohne JS bleibt es ein einseitiges Formular)
            $html .= '<li data-fs-progress-item="review" hidden><span class="fs-progress__nr" aria-hidden="true">✓</span><span class="fs-progress__label">'
                . rex_escape((string) $form->setting('review_title', self::t($form, 'review_title'))) . '</span></li>';
            $html .= '</ol>';
            if (!empty($config['counter'])) {
                // Text „Schritt 2 von 5“ – füllt form-studio.js (übersprungene Schritte zählen nicht)
                $html .= '<p class="fs-stepcount" data-fs-stepcount hidden></p>';
            }
            if (!empty($config['live'])) {
                $html .= '<div class="fs-sr" role="status" aria-live="polite" aria-atomic="true" data-fs-live></div>';
            }
        }

        foreach ($steps as $i => $step) {
            $html .= '<fieldset class="fs-step" data-fs-step="' . $i . '"' . self::condAttr($step) . '>';
            if (!empty($step['title'])) {
                $html .= '<legend class="fs-step__title">' . rex_escape((string) $step['title']) . '</legend>';
            }
            if (!empty($step['intro'])) {
                $html .= '<p class="fs-step__intro">' . nl2br(rex_escape((string) $step['intro'])) . '</p>';
            }
            $html .= '<div class="fs-grid">';
            foreach ($step['fields'] ?? [] as $field) {
                $html .= self::field($form, $field, $values, $errors, $visible);
            }
            $html .= '</div>';
            if ($multi) {
                $html .= '<div class="fs-nav">'
                    . ($i > 0 ? '<button type="button" class="fs-button fs-button--secondary" data-fs-prev hidden>' . rex_escape(self::t($form, 'nav_prev')) . '</button>' : '<span></span>')
                    . '<button type="button" class="fs-button fs-button--primary" data-fs-next hidden>' . rex_escape(self::t($form, 'nav_next')) . '</button>'
                    . '</div>';
            }
            $html .= '</fieldset>';
        }

        if ($multi) {
            $html .= '<section class="fs-review" data-fs-review hidden aria-labelledby="' . $id . '-review">'
                . '<h3 class="fs-step__title" id="' . $id . '-review" tabindex="-1">' . rex_escape(self::t($form, 'review_heading')) . '</h3>'
                . '<p class="fs-step__intro">' . rex_escape(self::t($form, 'review_intro')) . '</p>'
                . '<div class="fs-review__groups" data-fs-summary-list></div>'
                . '<div class="fs-nav"><button type="button" class="fs-button fs-button--secondary" data-fs-prev>' . rex_escape(self::t($form, 'nav_prev')) . '</button><span></span></div>'
                . '</section>';
        }
        $html .= '<div class="fs-submit"><button type="submit" class="fs-button fs-button--primary fs-button--large" data-fs-submit>'
            . rex_escape((string) $form->setting('submit_label', self::t($form, 'submit_label'))) . '</button></div>';
        $html .= '<p class="fs-required-note"><span aria-hidden="true">*</span> ' . rex_escape(self::t($form, 'required_note')) . '</p>';
        $html .= '</form>' . self::pickerAssets() . '</div>';
        return self::frameworkClasses($form, $html);
    }

    /**
     * Vorbelegung per Link, z. B. ?fs_preset[event_type]=tagung&fs_preset[house]=linde.
     * Nur Auswahlfelder und nur gültige Optionen – Freitext lässt sich so nicht einschleusen.
     *
     * @return array<string, mixed>
     */
    public static function presets(Form $form): array
    {
        $raw = rex_get('fs_preset', 'array', []);
        if (!$raw) {
            return [];
        }
        $choice = [];
        foreach ($form->valueFields() as $field) {
            $name = (string) $field['name'];
            if (isset($raw[$name]) && self::options($field) && in_array((string) ($field['type'] ?? ''), ['select', 'radio', 'checkboxes', 'cards'], true)) {
                $choice[$name] = $raw[$name];
            }
        }
        $clean = Processor::sanitize($form, $choice);
        return array_filter(array_intersect_key($clean, $choice), static fn ($v): bool => '' !== $v && [] !== $v);
    }

    /**
     * Erfolgsmeldung nach dem Absenden, optional mit PDF-Download.
     *
     * @param array{success_text?: string, wrapper_class?: string} $options Vorgaben je Platzierung (Modul)
     */
    public static function success(Form $form, string $token, array $options = []): string
    {
        $text = trim((string) ($options['success_text'] ?? ''));
        if ('' === $text) {
            $text = (string) $form->setting('success_text', self::t($form, 'success_text'));
        }
        // Erfolgsseite braucht nur Entwurf (verwerfen) und dataLayer
        $config = array_intersect_key(self::clientConfig($form, false), ['draft' => 1, 'datalayer' => 1, 'key' => 1]);
        $config = isset($config['draft']) || isset($config['datalayer']) ? $config : [];
        $html = '<div class="fs' . self::wrapperClass($options) . '" id="fs-' . $form->id . '">' . self::assets()
            . '<div class="fs-success" role="status" tabindex="-1" data-fs-success'
            . ($config ? ' data-fs-config="' . rex_escape(json_encode($config, JSON_UNESCAPED_UNICODE)) . '"' : '') . '>'
            . '<h2 class="fs-success__title">' . rex_escape((string) $form->setting('success_title', self::t($form, 'success_title'))) . '</h2>'
            . '<p>' . nl2br(rex_escape($text)) . '</p>';
        if ($form->setting('pdf', true) && '' !== $token) {
            // frontendController() liefert die URL bereits HTML-maskiert (&amp;) – nicht erneut escapen
            $url = rex_url::frontendController(self::withClang(['rex-api-call' => 'form_studio_pdf', 'token' => $token]));
            $html .= '<p><a class="fs-button fs-button--secondary" href="' . $url . '" download>'
                . '<svg class="fs-icon" viewBox="0 0 20 20" aria-hidden="true" focusable="false"><path d="M10 2v10m0 0-4-4m4 4 4-4M3 14v3h14v-3" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg> ' . rex_escape(self::t($form, 'success_pdf')) . '</a></p>';
        }
        return self::frameworkClasses($form, $html . '</div></div>');
    }

    /**
     * Zusätzliche CSS-Klassen für Formular, Eingabefelder und Buttons (z. B. UIkit oder Bootstrap).
     * Je Formular (Einstellungen „CSS-Klassen (Frameworks)“) oder global (AddOn-Einstellungen); leer = nichts ändern.
     *
     * @return array<string, string> Schlüssel aus CLASS_KEYS => Klassen
     */
    public static function cssClasses(Form $form): array
    {
        $global = (array) rex_addon::get('form_studio')->getConfig('css_classes', []);
        $out = [];
        foreach (self::CLASS_KEYS as $key) {
            $value = trim((string) $form->setting('class_' . $key, ''));
            if ('' === $value) {
                $value = trim((string) ($global[$key] ?? ''));
            }
            $classes = array_filter(preg_split('/\s+/', $value) ?: [], static fn (string $c): bool => 1 === preg_match('/^-?[A-Za-z_][A-Za-z0-9_:\/.-]*$/', $c));
            if ($classes) {
                $out[$key] = rex_escape(implode(' ', array_unique($classes)));
            }
        }
        return $out;
    }

    /** Hängt die zusätzlichen Klassen an das eigene Markup an (nur an class-Attribute, die mit einer fs-Klasse beginnen). */
    private static function frameworkClasses(Form $form, string $html): string
    {
        $classes = self::cssClasses($form);
        if (!$classes) {
            return $html;
        }
        return (string) preg_replace_callback('/class="(fs-(?:form|control|check|button)\b[^"]*)"/', static function (array $m) use ($classes): string {
            $list = explode(' ', $m[1]);
            $key = match (true) {
                'fs-form' === $list[0] => 'form',
                in_array('fs-control--select', $list, true) => isset($classes['select']) ? 'select' : 'control',
                in_array('fs-control--textarea', $list, true) => isset($classes['textarea']) ? 'textarea' : 'control',
                'fs-control' === $list[0] => 'control',
                in_array('fs-check--checkbox', $list, true) => 'checkbox',
                in_array('fs-check--radio', $list, true) => 'radio',
                in_array('fs-button--primary', $list, true) => 'button_primary',
                in_array('fs-button--secondary', $list, true) => 'button_secondary',
                default => '',
            };
            return isset($classes[$key]) ? 'class="' . $m[1] . ' ' . $classes[$key] . '"' : $m[0];
        }, $html);
    }

    /**
     * @param array<string, mixed> $field
     * @param array<string, mixed> $values
     * @param array<string, string> $errors
     * @param array<string, bool> $visible
     */
    private static function field(Form $form, array $field, array $values, array $errors, array $visible): string
    {
        $type = (string) ($field['type'] ?? 'text');
        $name = (string) ($field['name'] ?? '');
        $width = preg_match('/^\d-\d$/', (string) ($field['width'] ?? '')) ? $field['width'] : '1-1';
        $hidden = '' !== $name && false === ($visible[$name] ?? true);
        $wrap = '<div class="fs-field fs-w-' . $width . ' fs-field--' . rex_escape($type) . '" data-fs-field="' . rex_escape($name) . '"'
            . self::condAttr($field) . ($hidden ? ' hidden' : '') . '>';

        if ('heading' === $type) {
            $level = in_array($field['level'] ?? '', ['h3', 'h4', 'h5'], true) ? $field['level'] : 'h4';
            return $wrap . '<' . $level . ' class="fs-heading">' . rex_escape((string) ($field['text'] ?? '')) . '</' . $level . '></div>';
        }
        if ('info' === $type) {
            $style = in_array($field['style'] ?? '', ['primary', 'success', 'warning'], true) ? ' fs-info--' . $field['style'] : '';
            return $wrap . '<div class="fs-info' . $style . '">' . nl2br(rex_escape((string) ($field['text'] ?? ''))) . '</div></div>';
        }
        if ('hidden' === $type) {
            return '<input type="hidden" name="fs[' . rex_escape($name) . ']" value="' . rex_escape((string) ($values[$name] ?? $field['default'] ?? '')) . '">';
        }

        $id = 'fs-' . $form->id . '-' . $name;
        $required = !empty($field['required']);
        $value = $values[$name] ?? self::defaultValue($field);
        $error = $errors[$name] ?? '';
        $describedBy = [];
        $label = rex_escape((string) ($field['label'] ?? $name)) . ($required ? ' <span class="fs-req" aria-hidden="true">*</span>' : '');
        $help = '';
        if (!empty($field['help'])) {
            $help = '<div class="fs-help" id="' . $id . '-help">' . nl2br(rex_escape((string) $field['help'])) . '</div>';
            $describedBy[] = $id . '-help';
        }
        $err = '<div class="fs-error" id="' . $id . '-error" aria-live="polite">' . rex_escape($error) . '</div>';
        $describedBy[] = $id . '-error';
        $aria = ' aria-describedby="' . implode(' ', $describedBy) . '"' . ($required ? ' aria-required="true"' : '') . ('' !== $error ? ' aria-invalid="true"' : '');
        $inputName = 'fs[' . rex_escape($name) . ']';
        $req = $required ? ' required' : '';

        $control = '';
        switch ($type) {
            case 'textarea':
                $control = '<textarea class="fs-control fs-control--textarea" id="' . $id . '" name="' . $inputName . '" rows="' . max(2, (int) ($field['rows'] ?? 4)) . '"'
                    . self::attr('placeholder', $field['placeholder'] ?? null) . self::attr('maxlength', $field['maxlength'] ?? null) . $req . $aria . '>'
                    . rex_escape((string) $value) . '</textarea>';
                break;
            case 'select':
                $control = '<select class="fs-control fs-control--select" id="' . $id . '" name="' . $inputName . '"' . $req . $aria . '>'
                    . '<option value="">' . rex_escape((string) ($field['placeholder'] ?? self::t($form, 'select_placeholder'))) . '</option>';
                foreach (self::options($field) as $opt) {
                    $control .= '<option value="' . rex_escape($opt['value']) . '"' . ((string) $value === $opt['value'] ? ' selected' : '') . '>' . rex_escape($opt['label']) . '</option>';
                }
                $control .= '</select>';
                break;
            case 'radio':
            case 'checkboxes':
                $multiple = 'checkboxes' === $type;
                $selected = array_map('strval', (array) $value);
                $control = '<div class="fs-options' . (!empty($field['inline']) ? ' fs-options--inline' : '') . '" role="' . ($multiple ? 'group' : 'radiogroup') . '" aria-labelledby="' . $id . '-label"' . $aria . '>';
                foreach (self::options($field) as $k => $opt) {
                    $control .= '<label class="fs-option"><input class="fs-check fs-check--' . ($multiple ? 'checkbox' : 'radio') . '" type="' . ($multiple ? 'checkbox' : 'radio') . '" name="' . $inputName . ($multiple ? '[]' : '') . '" value="' . rex_escape($opt['value']) . '"'
                        . (in_array($opt['value'], $selected, true) ? ' checked' : '') . ($required && !$multiple ? ' required' : '') . ($k === 0 ? ' id="' . $id . '"' : '') . '> ' . rex_escape($opt['label']) . '</label>';
                }
                $control .= '</div>';
                return $wrap . '<div class="fs-label" id="' . $id . '-label">' . $label . '</div>' . $help . $control . $err . '</div>';
            case 'cards':
                $multiple = !empty($field['multiple']);
                $selected = array_map('strval', (array) $value);
                $cols = max(2, min(5, (int) ($field['columns'] ?? 3)));
                $control = '<div class="fs-cards" style="--fs-card-cols: ' . $cols . '" role="' . ($multiple ? 'group' : 'radiogroup') . '" aria-labelledby="' . $id . '-label"' . $aria . '>';
                foreach (self::options($field) as $k => $opt) {
                    $control .= '<div><label class="fs-card"><input class="fs-card__input" type="' . ($multiple ? 'checkbox' : 'radio') . '" name="' . $inputName . ($multiple ? '[]' : '') . '" value="' . rex_escape($opt['value']) . '"'
                        . (in_array($opt['value'], $selected, true) ? ' checked' : '') . ($required && !$multiple ? ' required' : '') . ($k === 0 ? ' id="' . $id . '"' : '') . '>'
                        . '<span class="fs-card__body">' . self::optionImage($opt) . '<span class="fs-card__label">' . rex_escape($opt['label']) . '</span>'
                        . ('' !== $opt['description'] ? '<span class="fs-card__desc">' . rex_escape($opt['description']) . '</span>' : '') . '</span></label></div>';
                }
                $control .= '</div>';
                return $wrap . '<div class="fs-label" id="' . $id . '-label">' . $label . '</div>' . $help . $control . $err . '</div>';
            case 'consent':
                $control = '<label class="fs-consent"><input class="fs-check fs-check--checkbox" type="checkbox" id="' . $id . '" name="' . $inputName . '" value="1"' . (!empty($value) ? ' checked' : '') . $req . $aria . '> '
                    . '<span class="fs-consent__text">' . self::inlineLinks((string) ($field['text'] ?? $field['label'] ?? '')) . ($required ? ' <span class="fs-req" aria-hidden="true">*</span>' : '') . '</span></label>';
                return $wrap . $control . $err . '</div>';
            case 'switch':
                // Ja/Nein-Schalter: echte Checkbox mit role="switch"; Zustandstext nur per CSS (ohne JavaScript korrekt)
                $on = trim((string) ($field['on_text'] ?? ''));
                $off = trim((string) ($field['off_text'] ?? ''));
                $on = '' !== $on ? $on : self::t($form, 'switch_on');
                $off = '' !== $off ? $off : self::t($form, 'switch_off');
                $checked = is_array($value) ? false : in_array(strtolower((string) $value), ['1', 'true', 'on', 'yes', 'ja'], true) || true === $value;
                $control = '<label class="fs-switch"><input class="fs-switch__input" type="checkbox" role="switch" id="' . $id . '" name="' . $inputName . '" value="1"'
                    . ($checked ? ' checked' : '') . $req . $aria . ' aria-labelledby="' . $id . '-label" data-fs-on="' . rex_escape($on) . '" data-fs-off="' . rex_escape($off) . '">'
                    . '<span class="fs-switch__track" aria-hidden="true"></span>'
                    . '<span class="fs-switch__state fs-switch__state--on" aria-hidden="true">' . rex_escape($on) . '</span>'
                    . '<span class="fs-switch__state fs-switch__state--off" aria-hidden="true">' . rex_escape($off) . '</span></label>';
                return $wrap . '<div class="fs-label" id="' . $id . '-label">' . $label . '</div>' . $help . $control . $err . '</div>';
            case 'iban':
                // Formatierung und Prüfung im Browser (form-studio.js), Bank/BIC über die Lookup-API (ohne Kontonummer)
                $lookup = false !== ($field['bank_lookup'] ?? true) ? self::lookupUrl('iban') : '';
                $control = '<input class="fs-control fs-control--iban" type="text" id="' . $id . '" name="' . $inputName . '" value="' . rex_escape(Iban::format((string) $value)) . '"'
                    . ' inputmode="text" autocomplete="off" autocapitalize="characters" spellcheck="false" maxlength="42" placeholder="DE00 0000 0000 0000 0000 00" data-fs-iban'
                    . ('' !== $lookup ? ' data-fs-iban-lookup="' . rex_escape($lookup) . '"' : '') . $req . $aria . '>'
                    . '<div class="fs-iban__bank" data-fs-iban-bank aria-live="polite"></div>';
                break;
            case 'address':
                return $wrap . '<div class="fs-label" id="' . $id . '-label">' . $label . '</div>' . $help . self::address($form, $field, $id, $inputName, (array) $value, $required, $aria) . $err . '</div>';
            case 'repeater':
                return $wrap . '<div class="fs-label" id="' . $id . '-label">' . $label . '</div>' . $help . self::repeater($form, $field, $id, $inputName, $value, $aria) . $err . '</div>';
            case 'counter':
                $min = (int) ($field['min'] ?? 0);
                $max = isset($field['max']) && '' !== $field['max'] ? (int) $field['max'] : null;
                $control = '<div class="fs-counter" data-fs-counter>'
                    . '<button type="button" class="fs-button fs-button--secondary fs-counter__btn" data-fs-dec aria-label="' . rex_escape(self::t($form, 'counter_less')) . '" aria-controls="' . $id . '">−</button>'
                    . '<input class="fs-control fs-counter__input" type="number" inputmode="numeric" id="' . $id . '" name="' . $inputName . '" value="' . rex_escape((string) $value) . '"'
                    . ' min="' . $min . '"' . (null !== $max ? ' max="' . $max . '"' : '') . ' step="' . max(1, (int) ($field['step'] ?? 1)) . '"' . $req . $aria . '>'
                    . '<button type="button" class="fs-button fs-button--secondary fs-counter__btn" data-fs-inc aria-label="' . rex_escape(self::t($form, 'counter_more')) . '" aria-controls="' . $id . '">+</button>'
                    . (!empty($field['unit']) ? '<span class="fs-counter__unit">' . rex_escape((string) $field['unit']) . '</span>' : '')
                    . '</div>';
                break;
            default:
                $inputType = in_array($type, ['email', 'tel', 'number', 'date', 'time'], true) ? $type : 'text';
                $min = $field['min'] ?? null;
                if ('date' === $type && !empty($field['min_days_ahead'])) {
                    $min = date('Y-m-d', strtotime('+' . (int) $field['min_days_ahead'] . ' days'));
                }
                $auto = $field['autocomplete'] ?? ['email' => 'email', 'tel' => 'tel'][$type] ?? null;
                $picker = '';
                if (in_array($type, ['date', 'time'], true) && self::pickerAvailable()) {
                    // Barrierefreier Picker (a11y_datetime_addon): Anzeige deutsch, Wert bleibt ISO (Y-m-d bzw. H:i)
                    self::$pickerUsed = true;
                    $inputType = 'text';
                    $picker = ' data-a11y-fs="1" data-locale="' . rex_escape(self::pickerLocale()) . '"'
                        . ('time' === $type ? ' data-enableTime="true" data-noCalendar="true" data-time_24hr="true"' : self::attr('data-minDate', $min) . self::attr('data-maxDate', $field['max'] ?? null))
                        . ' data-showMonthNavArrows="true"';
                    $min = null;
                }
                $control = '<input class="fs-control' . ('' !== $picker ? ' a11y_datetime' : '') . '" type="' . $inputType . '" id="' . $id . '" name="' . $inputName . '" value="' . rex_escape((string) $value) . '"'
                    . self::attr('placeholder', $field['placeholder'] ?? null) . self::attr('min', $min) . self::attr('max', $field['max'] ?? null)
                    . self::attr('step', $field['step'] ?? null) . self::attr('maxlength', $field['maxlength'] ?? null) . self::attr('autocomplete', $auto)
                    . $req . $aria . $picker . '>';
                if (!empty($field['unit'])) {
                    $control = '<div class="fs-unit">' . $control . '<span class="fs-unit__label">' . rex_escape((string) $field['unit']) . '</span></div>';
                }
        }
        return $wrap . '<label class="fs-label" for="' . $id . '">' . $label . '</label>' . $help . '<div class="fs-controls">' . $control . '</div>' . $err . '</div>';
    }

    /**
     * Vorgabewert eines Felds. Für Uhrzeit- und Datumsfelder auch relativ:
     * „now“ (jetzt, Uhrzeit auf 15 Minuten gerundet), „now+4h“, „now+30m“, „today“, „today+7d“.
     */
    public static function defaultValue(array $field): mixed
    {
        $default = $field['default'] ?? '';
        $type = (string) ($field['type'] ?? '');
        // Einstellung „Datum und Uhrzeit nie vorbelegen“: Gäste wählen Termin und Uhrzeit selbst
        if (in_array($type, ['time', 'date'], true) && self::noDateTimeDefaults()) {
            return '';
        }
        if (!is_string($default) || !in_array($type, ['time', 'date'], true) || !preg_match('/^(now|today)(?:\+(\d+)([mhd]))?$/', $default, $m)) {
            return $default;
        }
        $time = new \DateTimeImmutable('now', new \DateTimeZone(date_default_timezone_get()));
        if ('time' === $type) {
            $minutes = (int) $time->format('i');
            $time = $time->setTime((int) $time->format('G'), (int) (ceil($minutes / 15) * 15) % 60)->modify($minutes > 45 ? '+1 hour' : '+0 hour');
        }
        if (isset($m[2])) {
            $time = $time->modify('+' . (int) $m[2] . ' ' . ['m' => 'minutes', 'h' => 'hours', 'd' => 'days'][$m[3]]);
        }
        return 'time' === $type ? $time->format('H:i') : $time->format('Y-m-d');
    }

    /** AddOn-Einstellung „Datum und Uhrzeit nie vorbelegen“ */
    public static function noDateTimeDefaults(): bool
    {
        return (bool) rex_addon::get('form_studio')->getConfig('no_datetime_default', false);
    }

    /** @return list<array{value: string, label: string, image: string, description: string}> */
    public static function options(array $field): array
    {
        // Datenquelle (YForm-Tabelle, gespeicherte Abfrage, eigene Quelle) statt manueller Liste
        $fromSource = OptionSource::load($field);
        if (null !== $fromSource) {
            return array_map(static fn (array $o): array => $o + ['image' => '', 'description' => ''], $fromSource);
        }
        $out = [];
        foreach ((array) ($field['options'] ?? []) as $opt) {
            if (is_string($opt)) {
                [$v, $l] = array_pad(array_map('trim', explode('|', $opt, 2)), 2, '');
                $opt = ['value' => $v, 'label' => '' !== $l ? $l : $v];
            }
            $value = trim((string) ($opt['value'] ?? ''));
            if ('' === $value) {
                continue;
            }
            $out[] = ['value' => $value, 'label' => (string) ($opt['label'] ?? $value), 'image' => (string) ($opt['image'] ?? ''), 'description' => (string) ($opt['description'] ?? '')];
        }
        return $out;
    }

    /**
     * Adresse: Straße und Hausnummer (mit Vorschlägen beim Tippen), PLZ, Ort, optional Land.
     *
     * @param array<string, string> $value
     */
    private static function address(Form $form, array $field, string $id, string $inputName, array $value, bool $required, string $aria): string
    {
        $req = $required ? ' required' : '';
        $suggest = false !== ($field['address_suggest'] ?? true);
        $countries = array_values(array_filter(array_map('trim', explode(',', strtoupper((string) ($field['countries'] ?? '')))), static fn ($c) => isset(Address::COUNTRIES[$c])));
        $withCountry = !empty($field['with_country']);
        $v = static fn (string $k): string => rex_escape((string) ($value[$k] ?? ''));
        $lookup = $suggest ? self::lookupUrl('address') : '';
        $html = '<div class="fs-address" role="group" aria-labelledby="' . $id . '-label"' . ('' !== $lookup ? ' data-fs-address="' . rex_escape($lookup) . '" data-countries="' . rex_escape(implode(',', $countries)) . '"' : '') . '>';
        $html .= '<div class="fs-address__street"><label class="fs-sublabel" for="' . $id . '">' . rex_escape(self::t($form, 'address_street')) . '</label>'
            . '<div class="fs-combobox"><input class="fs-control" type="text" id="' . $id . '" name="' . $inputName . '[street]" value="' . $v('street') . '"'
            . ($suggest
                ? ' role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="' . $id . '-list" autocomplete="off" data-fs-address-input'
                : ' autocomplete="address-line1"')
            . $req . $aria . '>'
            . ($suggest ? '<ul class="fs-combobox__list" id="' . $id . '-list" role="listbox" aria-label="' . rex_escape(self::t($form, 'address_suggestions')) . '" hidden></ul>' : '')
            . '</div>' . ($suggest ? '<p class="fs-hint fs-address__hint" id="' . $id . '-hint">' . rex_escape(self::t($form, 'address_hint')) . '</p>' : '') . '</div>';
        $html .= '<div class="fs-address__zip"><label class="fs-sublabel" for="' . $id . '-zip">' . rex_escape(self::t($form, 'address_zip')) . '</label><input class="fs-control" type="text" id="' . $id . '-zip" name="' . $inputName . '[zip]" value="' . $v('zip') . '" autocomplete="postal-code" inputmode="text" maxlength="10" data-fs-address-zip' . $req . '></div>';
        $html .= '<div class="fs-address__city"><label class="fs-sublabel" for="' . $id . '-city">' . rex_escape(self::t($form, 'address_city')) . '</label><input class="fs-control" type="text" id="' . $id . '-city" name="' . $inputName . '[city]" value="' . $v('city') . '" autocomplete="address-level2" data-fs-address-city' . $req . '></div>';
        if ($withCountry) {
            $list = $countries ?: array_keys(Address::COUNTRIES);
            $current = (string) ($value['country'] ?? '') ?: $list[0];
            $html .= '<div class="fs-address__country"><label class="fs-sublabel" for="' . $id . '-country">' . rex_escape(self::t($form, 'address_country')) . '</label><select class="fs-control fs-control--select" id="' . $id . '-country" name="' . $inputName . '[country]" autocomplete="country" data-fs-address-country>';
            foreach ($list as $code) {
                $html .= '<option value="' . $code . '"' . ($code === $current ? ' selected' : '') . '>' . rex_escape(Address::countryName($code, $form)) . '</option>';
            }
            $html .= '</select></div>';
        }
        return $html . '</div>';
    }

    /**
     * Wiederholgruppe: Zeilen mit Unterfeldern, „hinzufügen“/„entfernen“ (form-studio.js), Vorlage für neue Zeilen.
     */
    private static function repeater(Form $form, array $field, string $id, string $inputName, mixed $value, string $aria): string
    {
        $subs = self::subfields($field);
        $rows = is_array($value) ? array_values(array_filter($value, 'is_array')) : [];
        $min = max(0, (int) ($field['min_rows'] ?? 1));
        $max = max(1, (int) ($field['max_rows'] ?? 10));
        while (count($rows) < max(1, $min)) {
            $rows[] = [];
        }
        $rowLabel = (string) ($field['row_label'] ?? '') ?: self::t($form, 'repeater_row');
        $html = '<div class="fs-repeater" data-fs-repeater data-min="' . $min . '" data-max="' . $max . '" data-row-label="' . rex_escape($rowLabel) . '"' . $aria . '>';
        $html .= '<ol class="fs-repeater__rows" data-fs-rows>';
        foreach ($rows as $i => $row) {
            $html .= self::repeaterRow($form, $subs, $id, $inputName, (string) $i, $row, $rowLabel, $i + 1);
        }
        $html .= '</ol>';
        $html .= '<template data-fs-row-template>' . self::repeaterRow($form, $subs, $id, $inputName, '__I__', [], $rowLabel, 0) . '</template>';
        $html .= '<button type="button" class="fs-button fs-button--secondary fs-repeater__add" data-fs-add>'
            . '<span aria-hidden="true">+</span> ' . rex_escape((string) ($field['add_label'] ?? '') ?: self::t($form, 'repeater_add', ['label' => $rowLabel])) . '</button>';
        $html .= '<p class="fs-hint fs-repeater__status" aria-live="polite" data-fs-repeater-status></p>';
        return $html . '</div>';
    }

    /** @param list<array<string, mixed>> $subs */
    private static function repeaterRow(Form $form, array $subs, string $id, string $inputName, string $index, array $row, string $rowLabel, int $nr): string
    {
        $html = '<li class="fs-repeater__row" data-fs-row><div class="fs-repeater__head"><span class="fs-repeater__title" data-fs-row-title>' . rex_escape($rowLabel) . ' ' . ($nr ?: '') . '</span>'
            . '<button type="button" class="fs-link-button fs-repeater__remove" data-fs-remove>' . rex_escape(self::t($form, 'repeater_remove')) . '</button></div><div class="fs-grid">';
        foreach ($subs as $sub) {
            $subName = (string) $sub['name'];
            $subId = $id . '-' . $index . '-' . $subName;
            $name = $inputName . '[' . $index . '][' . rex_escape($subName) . ']';
            $req = !empty($sub['required']) ? ' required aria-required="true"' : '';
            $val = rex_escape((string) ($row[$subName] ?? ''));
            $width = preg_match('/^\d-\d$/', (string) ($sub['width'] ?? '')) ? $sub['width'] : '1-2';
            $label = '<label class="fs-sublabel" for="' . $subId . '">' . rex_escape((string) ($sub['label'] ?? $subName)) . (!empty($sub['required']) ? ' <span class="fs-req" aria-hidden="true">*</span>' : '') . '</label>';
            $type = (string) ($sub['type'] ?? 'text');
            if ('select' === $type) {
                $control = '<select class="fs-control fs-control--select" id="' . $subId . '" name="' . $name . '"' . $req . '><option value="">' . rex_escape(self::t($form, 'select_placeholder')) . '</option>';
                foreach (self::options($sub) as $opt) {
                    $control .= '<option value="' . rex_escape($opt['value']) . '"' . ((string) ($row[$subName] ?? '') === $opt['value'] ? ' selected' : '') . '>' . rex_escape($opt['label']) . '</option>';
                }
                $control .= '</select>';
            } elseif ('textarea' === $type) {
                $control = '<textarea class="fs-control fs-control--textarea" id="' . $subId . '" name="' . $name . '" rows="3"' . $req . '>' . $val . '</textarea>';
            } else {
                $inputType = in_array($type, ['email', 'tel', 'number', 'date'], true) ? $type : 'text';
                $auto = ['email' => 'email', 'tel' => 'tel'][$type] ?? 'off';
                $control = '<input class="fs-control" type="' . $inputType . '" id="' . $subId . '" name="' . $name . '" value="' . $val . '" autocomplete="' . $auto . '"' . $req . '>';
            }
            $html .= '<div class="fs-field fs-w-' . $width . ' fs-subfield">' . $label . '<div class="fs-controls">' . $control . '</div></div>';
        }
        return $html . '</div></li>';
    }

    /**
     * Unterfelder einer Wiederholgruppe (bereinigt).
     *
     * @return list<array<string, mixed>>
     */
    public static function subfields(array $field): array
    {
        $out = [];
        foreach ((array) ($field['subfields'] ?? []) as $sub) {
            $name = (string) preg_replace('/[^a-z0-9_]/', '', strtolower((string) ($sub['name'] ?? '')));
            if ('' === $name || !isset(FieldTypes::SUBFIELD_TYPES[(string) ($sub['type'] ?? 'text')])) {
                continue;
            }
            $out[] = ['name' => $name] + $sub;
        }
        return $out;
    }

    private static function optionImage(array $opt): string
    {
        $image = $opt['image'];
        if ('' === $image) {
            return '';
        }
        // Mitgelieferte Grafik (assets/seating/…) oder Datei aus dem Medienpool
        if (str_starts_with($image, 'fs:')) {
            $file = 'seating/' . basename(substr($image, 3)) . '.svg';
            $addon = rex_addon::get('form_studio');
            $src = $addon->getAssetsUrl($file) . '?v=' . @filemtime($addon->getAssetsPath($file));
        } elseif (rex_media::get($image)) {
            $src = class_exists(\WellingsImage::class) ? \WellingsImage::url($image, '4_3', 480) : rex_url::media($image);
        } else {
            return '';
        }
        return '<span class="fs-card__media"><img src="' . rex_escape($src) . '" alt="" loading="lazy" width="320" height="240"></span>';
    }

    /** Markdown-artige Links [Text](URL) in Einwilligungstexten erlauben, sonst alles maskiert */
    private static function inlineLinks(string $text): string
    {
        $escaped = rex_escape($text);
        return preg_replace_callback('/\[([^\]]+)\]\((https?:\/\/[^\s)]+|\/[^\s)]*)\)/', static fn ($m) => '<a href="' . $m[2] . '" target="_blank" rel="noopener">' . $m[1] . '</a>', $escaped);
    }

    private static function condAttr(array $item): string
    {
        $cond = $item['show_if'] ?? null;
        if (!is_array($cond) || empty($cond['rules'])) {
            return '';
        }
        return ' data-fs-show-if="' . rex_escape(json_encode($cond, JSON_UNESCAPED_UNICODE)) . '"';
    }

    /** Wahrheitswert einer Einstellung (bool, 1/0, "1"/"0", "on") */
    private static function flag(Form $form, string $key): bool
    {
        $value = $form->setting($key, false);
        return is_string($value) ? in_array(strtolower(trim($value)), ['1', 'true', 'on', 'yes'], true) : (bool) $value;
    }

    /**
     * Einstellungen für form-studio.js: Texte (immer) und eingeschaltete Ablauf-Funktionen.
     *
     * @return array<string, mixed>
     */
    private static function clientConfig(Form $form, bool $multi): array
    {
        $config = [];
        if ($multi) {
            $transition = (string) $form->setting('transition', 'none');
            if (in_array($transition, ['slide', 'fade'], true)) {
                $config['transition'] = $transition;
            }
            if (self::flag($form, 'progress_nav')) {
                $config['nav'] = true;
            }
            if (self::flag($form, 'step_counter')) {
                $config['counter'] = true;
            }
            if (self::flag($form, 'auto_advance')) {
                $config['auto'] = true;
            }
        }
        if (self::flag($form, 'draft')) {
            $config['draft'] = 'fs-draft:' . ($form->key ?: $form->id);
            $config['draftDays'] = max(1, min(365, (int) $form->setting('draft_days', 7)));
        }
        if (self::flag($form, 'datalayer')) {
            $config['datalayer'] = true;
        }
        // Texte braucht das Skript immer (Meldungen, Übersicht, Wiederholgruppe …)
        $texts = Texts::forJs($form);
        if (!$config) {
            return ['i18n' => $texts];
        }
        // Ansage des Schritts für Screenreader, sobald eine der Schritt-Funktionen aktiv ist
        if (array_intersect_key($config, ['transition' => 1, 'nav' => 1, 'counter' => 1, 'auto' => 1])) {
            $config['live'] = true;
        }
        $config['key'] = $form->key;
        $config['i18n'] = $texts;
        return $config;
    }

    /** Zusätzliche CSS-Klassen für den Wrapper (Modul), nur sichere Zeichen */
    private static function wrapperClass(array $options): string
    {
        $classes = preg_split('/\s+/', trim((string) ($options['wrapper_class'] ?? ''))) ?: [];
        $classes = array_filter($classes, static fn ($c) => '' !== $c && preg_match('/^[A-Za-z_][\w-]*$/', $c));
        return $classes ? ' ' . implode(' ', $classes) : '';
    }

    /**
     * Automatischer Text (nicht maskiert), siehe Texts.
     *
     * @param array<string, string|int|float> $replace
     */
    private static function t(Form $form, string $key, array $replace = []): string
    {
        return Texts::get($key, $replace, $form);
    }

    private static function lookupUrl(string $kind): string
    {
        return rex_url::frontendController(self::withClang(['rex-api-call' => 'form_studio_lookup', 'kind' => $kind]), false);
    }

    /**
     * Bei mehreren Sprachen die aktuelle mitgeben (index.php kennt sie sonst nicht).
     *
     * @param array<string, string> $params
     * @return array<string, string|int>
     */
    private static function withClang(array $params): array
    {
        return rex_clang::count() > 1 ? $params + ['clang' => rex_clang::getCurrentId()] : $params;
    }

    private static function attr(string $name, mixed $value): string
    {
        return null === $value || '' === $value ? '' : ' ' . $name . '="' . rex_escape((string) $value) . '"';
    }

    private static function actionUrl(): string
    {
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        return preg_replace('/([?&])fs_done=[^&#]*&?/', '$1', $uri);
    }

    private static bool $assetsDone = false;

    private static bool $pickerUsed = false;

    /** Datums-Picker nutzen, wenn a11y_datetime_addon installiert und nicht abgeschaltet ist */
    private static function pickerAvailable(): bool
    {
        return rex_addon::get('a11y_datetime_addon')->isAvailable()
            && class_exists(\FriendsOfREDAXO\A11yDatetimeAddon\FrontendHelper::class)
            && (bool) rex_addon::get('form_studio')->getConfig('datepicker', true);
    }

    private static function pickerLocale(): string
    {
        $code = rex_clang::getCurrent()->getCode();
        return in_array($code, ['de', 'en', 'nl', 'fr', 'it', 'es'], true) ? ('en' === $code ? 'default' : $code) : 'de';
    }

    /** Picker-Assets, nur wenn ein Datums-/Zeitfeld gerendert wurde */
    private static function pickerAssets(): string
    {
        if (!self::$pickerUsed) {
            return '';
        }
        self::$pickerUsed = false;
        $locale = self::pickerLocale();
        return \FriendsOfREDAXO\A11yDatetimeAddon\FrontendHelper::getAssetsHtml('default' === $locale ? '' : $locale, false, false, true);
    }

    private static function assets(): string
    {
        if (self::$assetsDone) {
            return '';
        }
        self::$assetsDone = true;
        $addon = rex_addon::get('form_studio');
        $v = static fn (string $f) => $addon->getAssetsUrl($f) . '?v=' . @filemtime($addon->getAssetsPath($f));
        // Einstellung „Eigenes CSS laden“ aus: Gestaltung komplett durch die Website (z. B. UIkit, Bootstrap, Tailwind)
        $css = false !== $addon->getConfig('load_css', true) ? '<link rel="stylesheet" href="' . $v('form-studio.css') . '">' : '';
        return $css . '<script src="' . $v('form-studio.js') . '" defer></script>';
    }
}
