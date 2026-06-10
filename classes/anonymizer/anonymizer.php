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
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle. If not, see <https://www.gnu.org/licenses/>.

namespace local_forumtranslation\anonymizer;

/**
 * Pseudonymisation of personal data before external translation.
 *
 * Pipeline: detect -> mask -> translate -> restore. Detected personal
 * data (e-mail, phone, IBAN, course participant names) is replaced by
 * placeholder tokens of the form {{PII_n}} wrapped in a translate="no"
 * span so translation backends leave them untouched. After translation
 * the tokens are restored from the in-memory mapping.
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class anonymizer {

    /** @var string Token template, sprintf'd with a sequence number. */
    const TOKEN_TEMPLATE = '{{PII_%d}}';

    /** @var string Wrapper keeping tokens untouched by HTML-aware backends (DeepL). */
    const TOKEN_WRAPPER = '<span translate="no">%s</span>';

    /**
     * Replace personal data in the content with placeholder tokens.
     *
     * Categories are controlled by the anonymisecategories admin setting:
     * - email: RFC-like e-mail addresses (regex)
     * - phone: DE/AT/CH phone number formats (regex)
     * - iban: IBAN account numbers (regex)
     * - participantnames: first/last/full names of enrolled users in the
     *   course context, resolved from the user table.
     *
     * @param string $html     The original post content (HTML).
     * @param int    $courseid Course id used to resolve participant names.
     * @return masked_content Masked text plus in-memory token map.
     */
    public function mask(string $html, int $courseid): masked_content {
        // TODO (Stage 4b): implement regex detectors and the participant
        // name lookup (cached per course), replacing matches with tokens.
        return new masked_content($html, []);
    }

    /**
     * Restore the original values for all placeholder tokens.
     *
     * @param string         $translated Translated content containing tokens.
     * @param masked_content $masked     The masking result with the token map.
     * @return string Content with all tokens replaced by original values.
     * @throws \moodle_exception If a token is missing from the translation
     *                           (the translation must then be discarded, AK fail-safe).
     */
    public function unmask(string $translated, masked_content $masked): string {
        // TODO (Stage 4b): verify every token from the map is present in
        // $translated (throw errortokenlost otherwise), then replace all
        // tokens (and their wrapper spans) with the original values.
        return $translated;
    }

    /**
     * Whether pseudonymisation is enabled in the plugin settings.
     *
     * @return bool True if enabled.
     */
    public static function is_enabled(): bool {
        return (bool) get_config('local_forumtranslation', 'anonymise');
    }
}
