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
    const TOKEN_TEMPLATE = '{{PII_%s_%s}}';

    /** @var string Wrapper keeping tokens untouched by HTML-aware backends (DeepL). */
    const TOKEN_WRAPPER = '<span translate="no">%s</span>';

    /** @var array Array with infos about available anonymisers */
    const ANONMYSIERS = [
        'iban' => [self::class, 'mask_iban'],
        'email' => [self::class, 'mask_email'],
        'phone' => [self::class, 'mask_phone'],
        'participantnames' => [self::class, 'mask_participantnames'],
        'ips' => [self::class, 'mask_ips'],
        'exturls' => [self::class, 'mask_exturls']
    ];
    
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
        // Load all enabled anonymisers.
        $enabled_anonymisers = explode(',', get_config('local_forumtranslation', 'anonymisecategories'));
        $tokens = [];
        
        // Load all available anonymisers and their callback.
        foreach(SELF::ANONMYSIERS as $anonymiser => $callback) {
            if (!in_array($anonymiser, $enabled_anonymisers)) {
                continue;
            }
            
            // Finally call it.
            call_user_func_array($callback, [&$html, &$tokens, $courseid]);
        }

        return new masked_content($html, [$tokens]);
    }
    
    /**
     * Replace emails with placeholder tokens.
     *
     * @param string $html     The original post content (HTML).
     * @param array $tokens    Array of tokens and matching values.
     * @param int   $courseid Course id used to resolve some specific data.
     * @return void
     */
    public static function mask_email(string &$html, array &$tokens, int $courseid): void {
        $html = preg_replace_callback(
            '/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/',
            function ($match) use (&$tokens) {
                $token = sprintf(self::TOKEN_TEMPLATE, 'email', md5($match[0]));
                $tokens[$token] = $match[0];
                return $token;
            },
            $html
        ); 
    }
    
    /**
     * Replace IBANS with placeholder tokens.
     *
     * @param string $html     The original post content (HTML).
     * @param array $tokens    Array of tokens and matching values.
     * @param int   $courseid Course id used to resolve some specific data.
     * @return void
     */
    public static function mask_iban(string &$html, array &$tokens, int $courseid): void {
        $html = preg_replace_callback(
            '/\b[A-Za-z]{2}[ \t]?[0-9]{2}(?:[ \t]?[A-Za-z0-9]{4}){2,7}[ \t]?[A-Za-z0-9]{1,4}\b/',
            function ($match) use (&$tokens) {
                $token = sprintf(self::TOKEN_TEMPLATE, 'iban', md5($match[0]));
                $tokens[$token] = $match[0];
                return $token;
            },
            $html
        );
    }
    
    /**
     * Replace external URLs with placeholder tokens.
     *
     * @param string $html     The original post content (HTML).
     * @param array $tokens    Array of tokens and matching values.
     * @param int   $courseid Course id used to resolve some specific data.
     * @return void
     */
    public static function mask_exturls(string &$html, array &$tokens, int $courseid): void {
        $html = preg_replace_callback(
            '/\bhttps?:\/\/[^\s"\'<>]+/i',
            function ($match) use (&$tokens) {
                $token = sprintf(self::TOKEN_TEMPLATE, 'exturl', md5($match[0]));
                $tokens[$token] = $match[0];
                return $token;
            },
            $html
        );
    }

    /**
     * Replace participant names of the course with placeholder tokens.
     *
     * @param string $html     The original post content (HTML).
     * @param array $tokens    Array of tokens and matching values.
     * @param int   $courseid Course id used to resolve some specific data.
     * @return void
     */
    public static function mask_participantnames(string &$html, array &$tokens, int $courseid): void {
        // Static var for caching the participant-names.
        static $participantnamescache = [];

        // We did not checked yet.
        if (!isset($participantnamescache[$courseid])) {
            $participantnames = [];
            
            // Get the instace of the course.
            $context = \context_course::instance($courseid);

            // Load ALL enrolles users.
            foreach (get_enrolled_users($context) as $user) {
                // Add it with ID and the generated full name.
                $participantnames[$user->id] = \fullname($user);
            }
            
            // Finally to cache.
            $participantnamescache[$courseid] = $participantnames;
        }

        // Generate the tokens and replace the real names.
        foreach ($participantnamescache[$courseid] as $id => $fullname) {
            $token = sprintf(self::TOKEN_TEMPLATE, 'participantnames', $id);
            $html = str_ireplace($fullname, $token, $html);
            $tokens[$token] = $fullname;
        }
}

    /**
     * Replace ips with placeholder tokens.
     *
     * @param string $html     The original post content (HTML).
     * @param array $tokens    Array of tokens and matching values.
     * @param int   $courseid Course id used to resolve some specific data.
     * @return void
     */
    public static function mask_ips(string &$html, array &$tokens, int $courseid): void {
        $patterns = [
            '/\b(?:\d{1,3}\.){3}\d{1,3}\b/',
            '/(?<![:\w])(?:[0-9a-fA-F]{0,4}:){2,7}[0-9a-fA-F]{0,4}(?![:\w])/',
        ];
        // Loop throught every IP-regex.
        foreach($patterns as $regex) {
            
            // Replace the HTML with the token.
            $html = preg_replace_callback(
               $regex,
                function ($match) use (&$tokens) {
                    $token = sprintf(self::TOKEN_TEMPLATE, 'ip', md5($match[0]));
                    $tokens[$token] = $match[0];
                    return $token;
                },
                $html
            );
        }
    }
    /**
     * Replace phone numbers (DACH) with placeholder tokens.
     *
     * @param string $html     The original post content (HTML).
     * @param array $tokens    Array of tokens and matching values.
     * @param int   $courseid Course id used to resolve some specific data.
     * @return void
     */
    public static function mask_phone(string &$html, array &$tokens, int $courseid): void {
        // Array with patterns for phone numbers.
        $patterns = [
            'de' => '/(?<!\w)(?:(?:\+49|0049)[ \/.\-]?(?:\(0\)[ \/.\-]?)?|0)[1-9][0-9]{0,4}(?:[ \/.\-]?[0-9]{2,4}){1,4}(?!\w)/',
            'at' => '/(?<!\w)(?:(?:\+43|0043)[ \/.\-]?(?:\(0\)[ \/.\-]?)?|0)[1-9][0-9]{0,4}(?:[ \/.\-]?[0-9]{2,4}){1,4}(?!\w)/',
            'ch' => '/(?<!\w)(?:(?:\+41|0041)[ \/.\-]?(?:\(0\)[ \/.\-]?)?|0)[1-9][0-9]{0,4}(?:[ \/.\-]?[0-9]{2,4}){1,4}(?!\w)/',
        ];
        
        // Loop throught every phone-regex.
        foreach($patterns as $regex) {
            
            // Replace the HTML with the token.
            $html = preg_replace_callback(
               $regex,
                function ($match) use (&$tokens) {
                    $token = sprintf(self::TOKEN_TEMPLATE, 'phone', md5($match[0]));
                    $tokens[$token] = $match[0];
                    return $token;
                },
                $html
            );
        }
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
        $tokens = $masked->map[0];
        
        foreach($tokens as $token => $value) {
            $translated = str_replace($token, $value, $translated, $count);
            
            if ($count == 0) {
                // ERROR, TOKEN NOT FOUND!
            }
        }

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
