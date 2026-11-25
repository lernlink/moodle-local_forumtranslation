<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace local_forumtranslation\local;

/**
 * Catalogue of target languages the plugin can offer.
 *
 * Internal codes are lowercase ISO 639-1 codes, with a regional suffix
 * where DeepL distinguishes variants (en-us, pt-br, zh-hant, ...). They
 * are stored in user preferences and in the translation cache. The
 * catalogue is a snapshot of the DeepL target languages (October 2026).
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class languages {
    /** @var string[] Languages active on a fresh installation. */
    const DEFAULT_CODES = ['de', 'en', 'es', 'it', 'fr'];

    /**
     * @var array<string, array{0: string, 1: string}> Internal code => [DeepL target code, English name].
     * The English name is the fallback when Moodle has no translated name for the code.
     */
    const CATALOGUE = [
        'af' => ['AF', 'Afrikaans'],
        'an' => ['AN', 'Aragonese'],
        'ar' => ['AR', 'Arabic'],
        'as' => ['AS', 'Assamese'],
        'ay' => ['AY', 'Aymara'],
        'az' => ['AZ', 'Azerbaijani'],
        'ba' => ['BA', 'Bashkir'],
        'be' => ['BE', 'Belarusian'],
        'bg' => ['BG', 'Bulgarian'],
        'bn' => ['BN', 'Bengali'],
        'br' => ['BR', 'Breton'],
        'bs' => ['BS', 'Bosnian'],
        'ca' => ['CA', 'Catalan'],
        'cs' => ['CS', 'Czech'],
        'cy' => ['CY', 'Welsh'],
        'da' => ['DA', 'Danish'],
        'de' => ['DE', 'German'],
        'de-ch' => ['DE-CH', 'German (Switzerland)'],
        'el' => ['EL', 'Greek'],
        'en' => ['EN-GB', 'English'],
        'en-us' => ['EN-US', 'English (United States)'],
        'eo' => ['EO', 'Esperanto'],
        'es' => ['ES', 'Spanish'],
        'es-419' => ['ES-419', 'Spanish (Latin America)'],
        'et' => ['ET', 'Estonian'],
        'eu' => ['EU', 'Basque'],
        'fa' => ['FA', 'Persian'],
        'fi' => ['FI', 'Finnish'],
        'fr' => ['FR', 'French'],
        'fr-ca' => ['FR-CA', 'French (Canada)'],
        'ga' => ['GA', 'Irish'],
        'gl' => ['GL', 'Galician'],
        'gn' => ['GN', 'Guarani'],
        'gu' => ['GU', 'Gujarati'],
        'ha' => ['HA', 'Hausa'],
        'he' => ['HE', 'Hebrew'],
        'hi' => ['HI', 'Hindi'],
        'hr' => ['HR', 'Croatian'],
        'ht' => ['HT', 'Haitian Creole'],
        'hu' => ['HU', 'Hungarian'],
        'hy' => ['HY', 'Armenian'],
        'id' => ['ID', 'Indonesian'],
        'ig' => ['IG', 'Igbo'],
        'is' => ['IS', 'Icelandic'],
        'it' => ['IT', 'Italian'],
        'ja' => ['JA', 'Japanese'],
        'jv' => ['JV', 'Javanese'],
        'ka' => ['KA', 'Georgian'],
        'kk' => ['KK', 'Kazakh'],
        'ko' => ['KO', 'Korean'],
        'ky' => ['KY', 'Kyrgyz'],
        'la' => ['LA', 'Latin'],
        'lb' => ['LB', 'Luxembourgish'],
        'ln' => ['LN', 'Lingala'],
        'lt' => ['LT', 'Lithuanian'],
        'lv' => ['LV', 'Latvian'],
        'mg' => ['MG', 'Malagasy'],
        'mi' => ['MI', 'Maori'],
        'mk' => ['MK', 'Macedonian'],
        'ml' => ['ML', 'Malayalam'],
        'mn' => ['MN', 'Mongolian'],
        'mr' => ['MR', 'Marathi'],
        'ms' => ['MS', 'Malay'],
        'mt' => ['MT', 'Maltese'],
        'my' => ['MY', 'Burmese'],
        'nb' => ['NB', 'Norwegian (Bokmål)'],
        'ne' => ['NE', 'Nepali'],
        'nl' => ['NL', 'Dutch'],
        'oc' => ['OC', 'Occitan'],
        'om' => ['OM', 'Oromo'],
        'pa' => ['PA', 'Punjabi'],
        'pl' => ['PL', 'Polish'],
        'ps' => ['PS', 'Pashto'],
        'pt' => ['PT-PT', 'Portuguese'],
        'pt-br' => ['PT-BR', 'Portuguese (Brazil)'],
        'qu' => ['QU', 'Quechua'],
        'ro' => ['RO', 'Romanian'],
        'ru' => ['RU', 'Russian'],
        'sa' => ['SA', 'Sanskrit'],
        'sk' => ['SK', 'Slovak'],
        'sl' => ['SL', 'Slovenian'],
        'sq' => ['SQ', 'Albanian'],
        'sr' => ['SR', 'Serbian'],
        'st' => ['ST', 'Sesotho'],
        'su' => ['SU', 'Sundanese'],
        'sv' => ['SV', 'Swedish'],
        'sw' => ['SW', 'Swahili'],
        'ta' => ['TA', 'Tamil'],
        'te' => ['TE', 'Telugu'],
        'tg' => ['TG', 'Tajik'],
        'th' => ['TH', 'Thai'],
        'tk' => ['TK', 'Turkmen'],
        'tl' => ['TL', 'Tagalog'],
        'tn' => ['TN', 'Tswana'],
        'tr' => ['TR', 'Turkish'],
        'ts' => ['TS', 'Tsonga'],
        'tt' => ['TT', 'Tatar'],
        'uk' => ['UK', 'Ukrainian'],
        'ur' => ['UR', 'Urdu'],
        'uz' => ['UZ', 'Uzbek'],
        'vi' => ['VI', 'Vietnamese'],
        'wo' => ['WO', 'Wolof'],
        'xh' => ['XH', 'Xhosa'],
        'yi' => ['YI', 'Yiddish'],
        'zh' => ['ZH-HANS', 'Chinese (simplified)'],
        'zh-hant' => ['ZH-HANT', 'Chinese (traditional)'],
        'zu' => ['ZU', 'Zulu'],
    ];

    /**
     * Whether a code is in the catalogue.
     *
     * @param string $code Internal language code.
     * @return bool True if known.
     */
    public static function is_known(string $code): bool {
        return isset(self::CATALOGUE[$code]);
    }

    /**
     * Normalise a comma-separated list of codes: trimmed, lowercase, unique, known codes only.
     *
     * @param string $csv Comma-separated codes, e.g. the languages setting.
     * @return string[] Known codes in the given order.
     */
    public static function parse_list(string $csv): array {
        $codes = array_map(fn(string $code): string => strtolower(trim($code)), explode(',', $csv));
        $codes = array_filter(array_unique($codes), [self::class, 'is_known']);
        return array_values($codes);
    }

    /**
     * Base language of a code: 'en-us' => 'en'.
     *
     * Used to compare a detected source language (DeepL reports 'EN', never a
     * variant) with the target language.
     *
     * @param string $code Internal or detected language code.
     * @return string Lowercase base code.
     */
    public static function base(string $code): string {
        return strtolower(explode('-', $code, 2)[0]);
    }

    /**
     * Whether a language is written from right to left.
     *
     * @param string $code Internal language code.
     * @return bool True for Arabic, Hebrew, Persian, Urdu, Pashto and Yiddish.
     */
    public static function is_rtl(string $code): bool {
        return in_array(self::base($code), ['ar', 'fa', 'he', 'ps', 'ur', 'yi'], true);
    }

    /**
     * DeepL target_lang value for an internal code.
     *
     * @param string $code Internal language code.
     * @return string DeepL code; unknown codes are passed through in upper case.
     */
    public static function deepl_target(string $code): string {
        return self::CATALOGUE[$code][0] ?? strtoupper($code);
    }

    /**
     * Display name of a language in the current (or given) interface language.
     *
     * Regional variants use plugin strings; base codes use Moodle's translated
     * ISO 639-1 list, which keeps names consistent with the rest of the site.
     *
     * @param string      $code Internal language code.
     * @param string|null $lang Interface language, null for the current one.
     * @return string Language name.
     */
    public static function get_name(string $code, ?string $lang = null): string {
        $stringmanager = get_string_manager();
        $variantkey = 'langvariant_' . str_replace('-', '_', $code);
        if (str_contains($code, '-') && $stringmanager->string_exists($variantkey, 'local_forumtranslation')) {
            return $stringmanager->get_string($variantkey, 'local_forumtranslation', null, $lang);
        }
        $names = $stringmanager->get_list_of_languages($lang);
        $base = self::base($code);
        if (isset($names[$base])) {
            // Moodle lists synonyms after a semicolon ("Spanish; Castilian"); the first one is enough.
            return trim(explode(';', $names[$base])[0]);
        }
        return self::CATALOGUE[$code][1] ?? strtoupper($code);
    }

    /**
     * All catalogue languages with display names, sorted by name.
     *
     * @param string|null $lang Interface language, null for the current one.
     * @return array<string, string> Internal code => name.
     */
    public static function get_all(?string $lang = null): array {
        $all = [];
        foreach (array_keys(self::CATALOGUE) as $code) {
            $all[$code] = self::get_name($code, $lang);
        }
        \core_collator::asort($all);
        return $all;
    }
}
