<?php

namespace FriendsOfRedaxo\FormStudio;

use rex_addon;
use rex_clang;
use rex_extension;
use rex_extension_point;

/**
 * Alle automatischen Texte, die Besucher sehen (Knöpfe, Meldungen, E-Mail, PDF) – zentral änderbar unter Form Studio → Texte.
 *
 * Reihenfolge (das Spätere gewinnt): Standardtext der Sprache (de/en, sonst Deutsch) → Angabe unter „Texte“ → Extension Point FORM_STUDIO_TEXT.
 * Angaben im Formular (z. B. Beschriftung des Absende-Buttons) gehen immer vor.
 *
 * Extension Point FORM_STUDIO_TEXT: Subject = Text mit Platzhaltern, Params: key, clang_id, form (Form oder null).
 * Die Texte sind nicht maskiert – bei der Ausgabe immer rex_escape() verwenden.
 */
final class Texts
{
    /** Schlüssel => Gruppe (Seite „Texte“) und Standardtexte; {…} sind Platzhalter */
    public const TEXTS = [
        'nav_next' => ['group' => 'nav', 'de' => 'Weiter', 'en' => 'Next'],
        'nav_prev' => ['group' => 'nav', 'de' => 'Zurück', 'en' => 'Back'],
        'submit_label' => ['group' => 'nav', 'de' => 'Anfrage senden', 'en' => 'Send enquiry'],
        'nav_progress' => ['group' => 'nav', 'de' => 'Fortschritt', 'en' => 'Progress'],
        'step_default' => ['group' => 'nav', 'de' => 'Schritt {nr}', 'en' => 'Step {nr}'],
        'step_counter' => ['group' => 'nav', 'de' => 'Schritt {nr} von {total}', 'en' => 'Step {nr} of {total}'],
        'step_live' => ['group' => 'nav', 'de' => 'Schritt {nr} von {total}: {title}', 'en' => 'Step {nr} of {total}: {title}'],

        'review_title' => ['group' => 'review', 'de' => 'Überprüfen', 'en' => 'Review'],
        'review_heading' => ['group' => 'review', 'de' => 'Ihre Angaben im Überblick', 'en' => 'Your details at a glance'],
        'review_intro' => ['group' => 'review', 'de' => 'Bitte prüfen Sie Ihre Angaben. Über „Ändern“ gelangen Sie direkt zum jeweiligen Schritt.', 'en' => 'Please check your details. Use “Edit” to go straight to the relevant step.'],
        'review_edit' => ['group' => 'review', 'de' => 'Ändern', 'en' => 'Edit'],
        'review_edit_label' => ['group' => 'review', 'de' => '{title} ändern', 'en' => 'Edit {title}'],
        'review_empty' => ['group' => 'review', 'de' => 'Keine Angaben', 'en' => 'No details provided'],
        'review_time' => ['group' => 'review', 'de' => '{time} Uhr', 'en' => '{time}'],

        'success_title' => ['group' => 'success', 'de' => 'Vielen Dank für Ihre Anfrage!', 'en' => 'Thank you for your enquiry!'],
        'success_text' => ['group' => 'success', 'de' => 'Wir melden uns schnellstmöglich bei Ihnen.', 'en' => 'We will get back to you as soon as possible.', 'multiline' => true],
        'success_pdf' => ['group' => 'success', 'de' => 'Ihre Anfrage als PDF speichern', 'en' => 'Save your enquiry as a PDF'],
        'error_pdf_gone' => ['group' => 'success', 'de' => 'Die Anfrage ist nicht mehr verfügbar.', 'en' => 'This enquiry is no longer available.'],

        'required_note' => ['group' => 'fields', 'de' => 'Pflichtangabe', 'en' => 'Required field'],
        'select_placeholder' => ['group' => 'fields', 'de' => 'Bitte wählen …', 'en' => 'Please choose …'],
        'counter_less' => ['group' => 'fields', 'de' => 'weniger', 'en' => 'less'],
        'counter_more' => ['group' => 'fields', 'de' => 'mehr', 'en' => 'more'],

        'error_summary' => ['group' => 'error', 'de' => 'Bitte prüfen Sie die markierten Angaben.', 'en' => 'Please check the highlighted details.'],
        'error_session' => ['group' => 'error', 'de' => 'Die Sitzung ist abgelaufen. Bitte senden Sie das Formular erneut ab.', 'en' => 'Your session has expired. Please submit the form again.'],
        'error_expired' => ['group' => 'error', 'de' => 'Das Formular war sehr lange geöffnet. Bitte prüfen Sie Ihre Angaben und senden Sie es erneut ab.', 'en' => 'The form has been open for a very long time. Please check your details and submit it again.'],
        'error_rate_limit' => ['group' => 'error', 'de' => 'Sie haben in kurzer Zeit bereits mehrere Anfragen gesendet. Bitte versuchen Sie es später erneut oder rufen Sie uns an.', 'en' => 'You have already sent several enquiries in a short time. Please try again later or give us a call.'],
        'error_required' => ['group' => 'error', 'de' => 'Bitte füllen Sie „{label}“ aus.', 'en' => 'Please fill in “{label}”.'],
        'error_consent' => ['group' => 'error', 'de' => 'Bitte bestätigen Sie: {label}', 'en' => 'Please confirm: {label}'],
        'error_switch' => ['group' => 'error', 'de' => 'Bitte schalten Sie „{label}“ ein.', 'en' => 'Please switch on “{label}”.'],
        'error_email' => ['group' => 'error', 'de' => 'Bitte geben Sie eine gültige E-Mail-Adresse an.', 'en' => 'Please enter a valid e-mail address.'],
        'error_tel' => ['group' => 'error', 'de' => 'Bitte geben Sie eine gültige Telefonnummer an.', 'en' => 'Please enter a valid phone number.'],
        'error_number' => ['group' => 'error', 'de' => '„{label}“ muss eine Zahl sein.', 'en' => '“{label}” must be a number.'],
        'error_min' => ['group' => 'error', 'de' => '„{label}“ muss mindestens {min} sein.', 'en' => '“{label}” must be at least {min}.'],
        'error_max' => ['group' => 'error', 'de' => '„{label}“ darf höchstens {max} sein.', 'en' => '“{label}” must be no more than {max}.'],
        'error_date' => ['group' => 'error', 'de' => 'Bitte geben Sie ein gültiges Datum an.', 'en' => 'Please enter a valid date.'],
        'error_date_ahead' => ['group' => 'error', 'de' => 'Bitte wählen Sie ein Datum frühestens in {days} Tagen.', 'en' => 'Please choose a date at least {days} days from now.'],
        'error_field_required' => ['group' => 'error', 'de' => 'Bitte füllen Sie dieses Feld aus.', 'en' => 'Please fill in this field.'],
        'error_choose_one' => ['group' => 'error', 'de' => 'Bitte wählen Sie eine Option.', 'en' => 'Please choose an option.'],
        'error_choose_some' => ['group' => 'error', 'de' => 'Bitte wählen Sie mindestens eine Option.', 'en' => 'Please choose at least one option.'],
        'error_choose_entry' => ['group' => 'error', 'de' => 'Bitte wählen Sie einen Eintrag.', 'en' => 'Please choose an entry.'],
        'error_choose_date' => ['group' => 'error', 'de' => 'Bitte wählen Sie ein Datum.', 'en' => 'Please choose a date.'],
        'error_choose_time' => ['group' => 'error', 'de' => 'Bitte wählen Sie eine Uhrzeit.', 'en' => 'Please choose a time.'],
        'error_confirm' => ['group' => 'error', 'de' => 'Bitte bestätigen Sie diesen Punkt.', 'en' => 'Please confirm this item.'],
        'error_value_min' => ['group' => 'error', 'de' => 'Der Wert muss mindestens {min} sein.', 'en' => 'The value must be at least {min}.'],
        'error_value_max' => ['group' => 'error', 'de' => 'Der Wert darf höchstens {max} sein.', 'en' => 'The value must be no more than {max}.'],
        'error_input' => ['group' => 'error', 'de' => 'Bitte prüfen Sie Ihre Eingabe.', 'en' => 'Please check your entry.'],

        'switch_on' => ['group' => 'switch', 'de' => 'Ja', 'en' => 'Yes'],
        'switch_off' => ['group' => 'switch', 'de' => 'Nein', 'en' => 'No'],
        'consent_yes' => ['group' => 'switch', 'de' => 'ja', 'en' => 'yes'],
        'consent_no' => ['group' => 'switch', 'de' => 'nein', 'en' => 'no'],

        'repeater_row' => ['group' => 'repeater', 'de' => 'Eintrag', 'en' => 'Entry'],
        'repeater_add' => ['group' => 'repeater', 'de' => '{label} hinzufügen', 'en' => 'Add {label}'],
        'repeater_remove' => ['group' => 'repeater', 'de' => 'Entfernen', 'en' => 'Remove'],
        'repeater_remove_label' => ['group' => 'repeater', 'de' => '{label} entfernen', 'en' => 'Remove {label}'],
        'repeater_added' => ['group' => 'repeater', 'de' => '{label} hinzugefügt.', 'en' => '{label} added.'],
        'repeater_removed' => ['group' => 'repeater', 'de' => '{label} entfernt.', 'en' => '{label} removed.'],
        'error_repeater_one' => ['group' => 'repeater', 'de' => 'Bitte geben Sie mindestens {min} Eintrag bei „{label}“ an.', 'en' => 'Please add at least {min} entry for “{label}”.'],
        'error_repeater_many' => ['group' => 'repeater', 'de' => 'Bitte geben Sie mindestens {min} Einträge bei „{label}“ an.', 'en' => 'Please add at least {min} entries for “{label}”.'],

        'iban_valid' => ['group' => 'iban', 'de' => 'IBAN gültig', 'en' => 'IBAN valid'],
        'iban_invalid' => ['group' => 'iban', 'de' => 'Die IBAN ist nicht gültig – bitte prüfen Sie die Eingabe.', 'en' => 'The IBAN is not valid – please check your entry.'],
        'error_iban_format' => ['group' => 'iban', 'de' => 'Bitte geben Sie eine vollständige IBAN an (z. B. DE89 3704 0044 0532 0130 00).', 'en' => 'Please enter a complete IBAN (e.g. DE89 3704 0044 0532 0130 00).'],
        'error_iban_length' => ['group' => 'iban', 'de' => 'Eine IBAN aus {country} hat {length} Zeichen – bitte prüfen Sie die Eingabe.', 'en' => 'An IBAN from {country} has {length} characters – please check your entry.'],
        'error_iban_check' => ['group' => 'iban', 'de' => 'Die IBAN ist nicht gültig (Prüfziffer stimmt nicht). Bitte prüfen Sie die Eingabe.', 'en' => 'The IBAN is not valid (incorrect check digits). Please check your entry.'],

        'address_street' => ['group' => 'address', 'de' => 'Straße und Hausnummer', 'en' => 'Street and house number'],
        'address_zip' => ['group' => 'address', 'de' => 'PLZ', 'en' => 'Postcode'],
        'address_city' => ['group' => 'address', 'de' => 'Ort', 'en' => 'Town/city'],
        'address_country' => ['group' => 'address', 'de' => 'Land', 'en' => 'Country'],
        'address_suggestions' => ['group' => 'address', 'de' => 'Adressvorschläge', 'en' => 'Address suggestions'],
        'address_hint' => ['group' => 'address', 'de' => 'Tippen Sie die Adresse ein – wir schlagen passende Adressen vor.', 'en' => 'Start typing the address – we will suggest matching addresses.'],
        'error_address' => ['group' => 'address', 'de' => 'Bitte geben Sie die vollständige Adresse an (Straße und Hausnummer, PLZ, Ort).', 'en' => 'Please enter the complete address (street and house number, postcode, town/city).'],
        'error_zip' => ['group' => 'address', 'de' => 'Bitte prüfen Sie die Postleitzahl.', 'en' => 'Please check the postcode.'],
        'country_de' => ['group' => 'address', 'de' => 'Deutschland', 'en' => 'Germany'],
        'country_nl' => ['group' => 'address', 'de' => 'Niederlande', 'en' => 'Netherlands'],
        'country_be' => ['group' => 'address', 'de' => 'Belgien', 'en' => 'Belgium'],
        'country_at' => ['group' => 'address', 'de' => 'Österreich', 'en' => 'Austria'],
        'country_ch' => ['group' => 'address', 'de' => 'Schweiz', 'en' => 'Switzerland'],
        'country_lu' => ['group' => 'address', 'de' => 'Luxemburg', 'en' => 'Luxembourg'],
        'country_fr' => ['group' => 'address', 'de' => 'Frankreich', 'en' => 'France'],
        'country_dk' => ['group' => 'address', 'de' => 'Dänemark', 'en' => 'Denmark'],
        'country_pl' => ['group' => 'address', 'de' => 'Polen', 'en' => 'Poland'],
        'country_cz' => ['group' => 'address', 'de' => 'Tschechien', 'en' => 'Czechia'],
        'country_it' => ['group' => 'address', 'de' => 'Italien', 'en' => 'Italy'],
        'country_es' => ['group' => 'address', 'de' => 'Spanien', 'en' => 'Spain'],
        'country_gb' => ['group' => 'address', 'de' => 'Vereinigtes Königreich', 'en' => 'United Kingdom'],

        'draft_restored' => ['group' => 'draft', 'de' => 'Ihre Eingaben wurden wiederhergestellt.', 'en' => 'Your entries have been restored.'],
        'draft_clear' => ['group' => 'draft', 'de' => 'Eingaben löschen', 'en' => 'Clear entries'],
        'draft_cleared' => ['group' => 'draft', 'de' => 'Ihre gespeicherten Eingaben wurden gelöscht.', 'en' => 'Your saved entries have been deleted.'],

        'copy_subject' => ['group' => 'mail', 'de' => 'Ihre Anfrage bei {name}', 'en' => 'Your enquiry at {name}'],
        'copy_greeting' => ['group' => 'mail', 'de' => 'Guten Tag,', 'en' => 'Hello,'],
        'copy_intro' => ['group' => 'mail', 'de' => 'vielen Dank für Ihre Anfrage. Hier noch einmal Ihre Angaben im Überblick – das PDF im Anhang können Sie für Ihre Unterlagen speichern. Wir melden uns schnellstmöglich bei Ihnen.', 'en' => 'thank you for your enquiry. Here is a summary of your details – you can keep the attached PDF for your records. We will get back to you as soon as possible.', 'multiline' => true],
        'copy_closing' => ['group' => 'mail', 'de' => 'Herzliche Grüße', 'en' => 'Kind regards'],
        'mail_subject' => ['group' => 'mail', 'de' => 'Neue Anfrage: {form}', 'en' => 'New enquiry: {form}'],
        'mail_intro' => ['group' => 'mail', 'de' => 'Über das Formular „{form}“ ist eine neue Anfrage eingegangen ({domain}).', 'en' => 'A new enquiry has been received via the form “{form}” ({domain}).', 'multiline' => true],

        'pdf_intro' => ['group' => 'pdf', 'de' => 'Vielen Dank für Ihre Anfrage. Diese Übersicht enthält Ihre Angaben; wir melden uns schnellstmöglich bei Ihnen.', 'en' => 'Thank you for your enquiry. This summary contains your details; we will get back to you as soon as possible.', 'multiline' => true],
        'pdf_meta' => ['group' => 'pdf', 'de' => 'Eingegangen am {date}, {time} Uhr · Vorgang {reference}', 'en' => 'Received on {date}, {time} · Reference {reference}'],
        'pdf_phone' => ['group' => 'pdf', 'de' => 'Tel. {phone}', 'en' => 'Tel. {phone}'],
        'pdf_more' => ['group' => 'pdf', 'de' => 'Weitere Angaben', 'en' => 'Further details'],
        'pdf_signature_labels' => ['group' => 'pdf', 'de' => 'Ort, Datum | Unterschrift', 'en' => 'Place, date | Signature'],
    ];

    /** Texte, die form-studio.js braucht (über data-fs-config) */
    public const JS_KEYS = [
        'step_default', 'step_counter', 'step_live', 'review_title', 'review_edit', 'review_edit_label', 'review_empty', 'review_time',
        'error_field_required', 'error_choose_one', 'error_choose_some', 'error_choose_entry', 'error_choose_date', 'error_choose_time', 'error_confirm',
        'error_email', 'error_value_min', 'error_value_max', 'error_input', 'switch_on', 'switch_off',
        'repeater_row', 'repeater_remove_label', 'repeater_added', 'repeater_removed', 'iban_valid', 'iban_invalid',
        'draft_restored', 'draft_clear', 'draft_cleared',
    ];

    /** @var array<string, string> */
    private static array $cache = [];

    /**
     * @param array<string, string|int|float> $replace Platzhalter ohne Klammern => Wert, z. B. ['label' => 'Name']
     */
    public static function get(string $key, array $replace = [], ?Form $form = null, ?int $clangId = null): string
    {
        $clangId = null !== $clangId && rex_clang::exists($clangId) ? $clangId : rex_clang::getCurrentId();
        $cacheKey = $clangId . '|' . $form?->id . '|' . $key;
        if (!isset(self::$cache[$cacheKey])) {
            $text = self::configured($key, $clangId);
            $text = '' !== $text ? $text : self::defaultText($key, self::language($clangId));
            /** @var mixed $result Handler können Beliebiges zurückgeben */
            $result = rex_extension::registerPoint(new rex_extension_point('FORM_STUDIO_TEXT', $text, ['key' => $key, 'clang_id' => $clangId, 'form' => $form]));
            self::$cache[$cacheKey] = is_string($result) ? $result : $text;
        }
        $text = self::$cache[$cacheKey];
        $pairs = [];
        foreach ($replace as $name => $value) {
            $pairs['{' . $name . '}'] = (string) $value;
        }
        return $pairs ? strtr($text, $pairs) : $text;
    }

    /** Standardtext einer Sprache (Sprachcode, de/en; sonst Deutsch) */
    public static function defaultText(string $key, string $language): string
    {
        $text = self::TEXTS[$key] ?? null;
        return null === $text ? $key : (string) ($text[$language] ?? $text['de']);
    }

    /** Unter „Texte“ eingetragener Text, leer = Standard */
    public static function configured(string $key, int $clangId): string
    {
        $all = rex_addon::get('form_studio')->getConfig('texts', []);
        $text = is_array($all) ? ($all[$clangId][$key] ?? '') : '';
        return is_string($text) ? trim($text) : '';
    }

    /** Sprachkürzel einer REDAXO-Sprache: „de“, „de_de“ und „de-AT“ sind Deutsch */
    public static function language(int $clangId): string
    {
        $code = (string) rex_clang::get($clangId)?->getCode();
        return strtolower((string) (preg_split('/[^A-Za-z]/', $code)[0] ?? ''));
    }

    /**
     * Platzhalter eines Textes, z. B. ['{label}'].
     *
     * @return list<string>
     */
    public static function placeholders(string $key): array
    {
        preg_match_all('/\{\w+\}/', self::defaultText($key, 'de'), $m);
        return array_values(array_unique($m[0]));
    }

    /** @return array<string, list<string>> Gruppe => Schlüssel */
    public static function groups(): array
    {
        $groups = [];
        foreach (self::TEXTS as $key => $text) {
            $groups[$text['group']][] = $key;
        }
        return $groups;
    }

    /**
     * Texte für form-studio.js (mit Platzhaltern). Der Name des Prüfschritts im Formular geht vor.
     *
     * @return array<string, string>
     */
    public static function forJs(Form $form): array
    {
        $texts = [];
        foreach (self::JS_KEYS as $key) {
            $texts[$key] = self::get($key, [], $form);
        }
        $texts['review_title'] = (string) $form->setting('review_title', $texts['review_title']);
        return $texts;
    }

    /** Zwischenspeicher leeren (nach dem Speichern der Texte) */
    public static function reset(): void
    {
        self::$cache = [];
    }
}
