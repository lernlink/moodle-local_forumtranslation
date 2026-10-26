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

namespace local_forumtranslation\anonymizer;

/**
 * Pseudonymisation of personal data before external translation.
 *
 * Pipeline: detect -> mask -> translate -> restore. The post HTML is parsed
 * with DOMDocument and only text nodes and the href, src, title and alt
 * attributes are searched, so markup such as style attributes is never
 * touched. Detected personal data (e-mail, phone, IBAN, IP addresses,
 * external URLs, course participant names) is replaced by placeholder
 * tokens of the form {{PII_<type>_<md5>}}. Tokens in text are wrapped in a
 * translate="no" span so HTML-aware backends (DeepL) leave them untouched.
 * After translation the tokens are restored from the in-memory mapping.
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <vadym.nersesov@lernlink.de>, Lukas "MuLu" Müller <lukas.mueller@lernlink.de>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class anonymizer {
    /** @var string Token template, sprintf'd with the type and a unique identifier. */
    const TOKEN_TEMPLATE = '{{PII_%s_%s}}';

    /** @var string Regex matching a complete token, used to split masked text. */
    const TOKEN_PATTERN = '/(\{\{PII_[a-z]+_[0-9a-f]{32}\}\})/';

    /** @var string[] Attributes whose values may carry personal data (mailto links, URLs, image texts). */
    const MASKED_ATTRIBUTES = ['href', 'src', 'title', 'alt'];

    /** @var array Available anonymisers: category => callback, applied in this order. */
    const ANONYMISERS = [
        'iban' => [self::class, 'mask_iban'],
        'email' => [self::class, 'mask_email'],
        'phone' => [self::class, 'mask_phone'],
        'participantnames' => [self::class, 'mask_participantnames'],
        'ips' => [self::class, 'mask_ips'],
        'exturls' => [self::class, 'mask_exturls'],
    ];

    /** @var array<int, string[]> Participant name patterns per course id, valid for one mask() call. */
    private static array $participantpatterns = [];

    /**
     * Replace personal data in the content with placeholder tokens.
     *
     * Categories are controlled by the anonymisecategories admin setting:
     * - email: e-mail addresses
     * - phone: DE/AT/CH phone numbers (at least 6 digits)
     * - iban: IBAN account numbers with a valid checksum
     * - participantnames: full names and last names of enrolled users
     * - ips: valid IPv4 and IPv6 addresses
     * - exturls: http(s) URLs
     *
     * @param string $html     The original post content (HTML).
     * @param int    $courseid Course id used to resolve participant names.
     * @return masked_content Masked HTML plus in-memory token map. If nothing
     *                        was found the original HTML is returned unchanged.
     */
    public function mask(string $html, int $courseid): masked_content {
        $enabled = explode(',', (string) get_config('local_forumtranslation', 'anonymisecategories'));
        $callbacks = [];
        foreach (self::ANONYMISERS as $category => $callback) {
            if (in_array($category, $enabled, true)) {
                $callbacks[] = $callback;
            }
        }
        if (empty($callbacks) || trim($html) === '') {
            return new masked_content($html, []);
        }

        self::$participantpatterns = [];
        $doc = self::load_fragment($html);
        $body = $doc->getElementsByTagName('body')->item(0);
        if ($body === null) {
            return new masked_content($html, []);
        }

        $tokens = [];
        $xpath = new \DOMXPath($doc);

        $textnodes = $xpath->query('//body//text()[not(ancestor::script) and not(ancestor::style)]');
        foreach (iterator_to_array($textnodes) as $textnode) {
            $masked = self::apply($callbacks, $textnode->nodeValue, $tokens, $courseid);
            if ($masked !== $textnode->nodeValue) {
                self::replace_text_node($textnode, $masked, $tokens);
            }
        }

        $names = implode(' or ', array_map(fn(string $name): string => "name()='{$name}'", self::MASKED_ATTRIBUTES));
        foreach (iterator_to_array($xpath->query("//body//@*[{$names}]")) as $attribute) {
            // Tokens cannot be wrapped inside attribute values; backends do not translate href/src anyway.
            $masked = self::apply($callbacks, $attribute->value, $tokens, $courseid);
            if ($masked !== $attribute->value) {
                $attribute->value = $masked;
            }
        }

        if (empty($tokens)) {
            return new masked_content($html, []);
        }
        return new masked_content(self::save_fragment($body), $tokens);
    }

    /**
     * Replace e-mail addresses with placeholder tokens.
     *
     * @param string $text     Plain text (a text node or attribute value).
     * @param array  $tokens   Map of tokens and matching values, extended in place.
     * @param int    $courseid Course id (unused).
     * @return void
     */
    public static function mask_email(string &$text, array &$tokens, int $courseid): void {
        self::replace_matches('/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/', 'email', $text, $tokens);
    }

    /**
     * Replace IBANs with a valid checksum with placeholder tokens.
     *
     * @param string $text     Plain text (a text node or attribute value).
     * @param array  $tokens   Map of tokens and matching values, extended in place.
     * @param int    $courseid Course id (unused).
     * @return void
     */
    public static function mask_iban(string &$text, array &$tokens, int $courseid): void {
        self::replace_matches(
            '/\b[A-Za-z]{2}[ \t]?[0-9]{2}(?:[ \t]?[A-Za-z0-9]{4}){2,7}[ \t]?[A-Za-z0-9]{1,4}\b/',
            'iban',
            $text,
            $tokens,
            [self::class, 'is_valid_iban']
        );
    }

    /**
     * Replace external URLs with placeholder tokens.
     *
     * @param string $text     Plain text (a text node or attribute value).
     * @param array  $tokens   Map of tokens and matching values, extended in place.
     * @param int    $courseid Course id (unused).
     * @return void
     */
    public static function mask_exturls(string &$text, array &$tokens, int $courseid): void {
        self::replace_matches('/\bhttps?:\/\/[^\s"\'<>]+[^\s"\'<>.,;:!?)\]]/i', 'exturl', $text, $tokens);
    }

    /**
     * Replace names of the course participants with placeholder tokens.
     *
     * Full names (in the site's name format, "First Last", "Last First" and
     * "Last, First") are matched case-insensitively, last names of at least
     * three characters case-sensitively. First names alone are not masked:
     * too many of them are also common words. Longer names are matched first,
     * so "Max Mustermann" is never cut by a participant called "Max Muster".
     *
     * @param string $text     Plain text (a text node or attribute value).
     * @param array  $tokens   Map of tokens and matching values, extended in place.
     * @param int    $courseid Course id whose enrolled users are masked.
     * @return void
     */
    public static function mask_participantnames(string &$text, array &$tokens, int $courseid): void {
        if (!isset(self::$participantpatterns[$courseid])) {
            self::$participantpatterns[$courseid] = self::build_participant_patterns($courseid);
        }
        foreach (self::$participantpatterns[$courseid] as $pattern) {
            self::replace_matches($pattern, 'name', $text, $tokens);
        }
    }

    /**
     * Replace valid IPv4 and IPv6 addresses with placeholder tokens.
     *
     * Candidates are validated with filter_var(), so times such as 10:30:45
     * are not mistaken for IPv6 addresses.
     *
     * @param string $text     Plain text (a text node or attribute value).
     * @param array  $tokens   Map of tokens and matching values, extended in place.
     * @param int    $courseid Course id (unused).
     * @return void
     */
    public static function mask_ips(string &$text, array &$tokens, int $courseid): void {
        $isip = fn(string $candidate): bool => filter_var($candidate, FILTER_VALIDATE_IP) !== false;
        self::replace_matches('/\b(?:\d{1,3}\.){3}\d{1,3}\b/', 'ip', $text, $tokens, $isip);
        self::replace_matches('/(?<![:\w])(?:[0-9a-fA-F]{0,4}:){2,7}[0-9a-fA-F]{0,4}(?![:\w])/', 'ip', $text, $tokens, $isip);
    }

    /**
     * Replace phone numbers (DE/AT/CH) with placeholder tokens.
     *
     * Dots are not accepted as separators and at least six digits are
     * required, so dates such as 01.02.2026 are not masked.
     *
     * @param string $text     Plain text (a text node or attribute value).
     * @param array  $tokens   Map of tokens and matching values, extended in place.
     * @param int    $courseid Course id (unused).
     * @return void
     */
    public static function mask_phone(string &$text, array &$tokens, int $courseid): void {
        self::replace_matches(
            '/(?<!\w)(?:(?:\+|00)4[139][ \/\-]?(?:\(0\)[ \/\-]?)?|0)[1-9][0-9]{0,4}(?:[ \/\-]?[0-9]{2,4}){1,4}(?!\w)/',
            'phone',
            $text,
            $tokens,
            fn(string $candidate): bool => strlen(preg_replace('/\D/', '', $candidate)) >= 6
        );
    }

    /**
     * Restore the original values for all placeholder tokens.
     *
     * Tokens wrapped in their translate="no" span are replaced together with
     * the span. Restored values are HTML-escaped, as they were plain text
     * (or attribute values) in the original post.
     *
     * @param string         $translated Translated content containing tokens.
     * @param masked_content $masked     The masking result with the token map.
     * @return string Content with all tokens replaced by original values.
     * @throws \moodle_exception If a token is missing from the translation
     *                           (the translation must then be discarded, AK fail-safe).
     */
    public function unmask(string $translated, masked_content $masked): string {
        foreach ($masked->map as $token => $value) {
            $escaped = htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
            $wrapped = '~<span translate="no">\s*' . preg_quote($token, '~') . '\s*</span>~';
            $translated = preg_replace_callback($wrapped, fn(): string => $escaped, $translated, -1, $wrappedcount);
            $translated = str_replace($token, $escaped, $translated, $plaincount);

            if ($wrappedcount + $plaincount === 0) {
                throw new \moodle_exception('errortokenlost', 'local_forumtranslation');
            }
        }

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

    /**
     * Whether a candidate is an IBAN with a valid ISO 13616 checksum.
     *
     * @param string $candidate Matched text, possibly with spaces.
     * @return bool True if the checksum is valid.
     */
    public static function is_valid_iban(string $candidate): bool {
        $iban = strtoupper(preg_replace('/\s+/', '', $candidate));
        if (!preg_match('/^[A-Z]{2}[0-9]{2}[A-Z0-9]{11,30}$/', $iban)) {
            return false;
        }
        $numeric = '';
        foreach (str_split(substr($iban, 4) . substr($iban, 0, 4)) as $char) {
            $numeric .= ctype_alpha($char) ? (string) (ord($char) - 55) : $char;
        }
        $remainder = 0;
        foreach (str_split($numeric, 7) as $chunk) {
            $remainder = (int) (($remainder . $chunk) % 97);
        }
        return $remainder === 1;
    }

    /**
     * Run all enabled anonymisers over one piece of plain text.
     *
     * @param callable[] $callbacks Enabled anonymisers.
     * @param string     $text      Plain text.
     * @param array      $tokens    Map of tokens and matching values, extended in place.
     * @param int        $courseid  Course id for participant names.
     * @return string Text with tokens.
     */
    private static function apply(array $callbacks, string $text, array &$tokens, int $courseid): string {
        foreach ($callbacks as $callback) {
            call_user_func_array($callback, [&$text, &$tokens, $courseid]);
        }
        return $text;
    }

    /**
     * Replace regex matches with tokens of the given type.
     *
     * @param string        $pattern   Regex to search.
     * @param string        $type      Token type (lowercase letters).
     * @param string        $text      Text to modify in place.
     * @param array         $tokens    Map of tokens and matching values, extended in place.
     * @param callable|null $validator Optional check a match must pass to be masked.
     * @return void
     */
    private static function replace_matches(
        string $pattern,
        string $type,
        string &$text,
        array &$tokens,
        ?callable $validator = null
    ): void {
        $text = preg_replace_callback(
            $pattern,
            function (array $match) use ($type, &$tokens, $validator): string {
                if ($validator !== null && !$validator($match[0])) {
                    return $match[0];
                }
                $token = sprintf(self::TOKEN_TEMPLATE, $type, md5($match[0]));
                $tokens[$token] = $match[0];
                return $token;
            },
            $text
        );
    }

    /**
     * Build the participant name regexes of a course, longest names first.
     *
     * @param int $courseid Course id.
     * @return string[] Regexes: case-insensitive full names, then case-sensitive last names.
     */
    private static function build_participant_patterns(int $courseid): array {
        $context = \context_course::instance($courseid, IGNORE_MISSING);
        if (!$context) {
            return [];
        }
        $fields = 'u.id, ' . implode(', ', array_map(
            fn(string $field): string => 'u.' . $field,
            \core_user\fields::get_name_fields()
        ));

        $fullnames = [];
        $lastnames = [];
        foreach (get_enrolled_users($context, '', 0, $fields) as $user) {
            $first = trim($user->firstname);
            $last = trim($user->lastname);
            foreach ([fullname($user), "{$first} {$last}", "{$last} {$first}", "{$last}, {$first}"] as $variant) {
                $variant = trim($variant, " ,");
                if ($variant !== '') {
                    $fullnames[$variant] = true;
                }
            }
            if (\core_text::strlen($last) >= 3) {
                $lastnames[$last] = true;
            }
        }

        $patterns = [];
        foreach ([[array_keys($fullnames), 'iu'], [array_keys($lastnames), 'u']] as [$names, $flags]) {
            if (empty($names)) {
                continue;
            }
            usort($names, fn(string $a, string $b): int => \core_text::strlen($b) <=> \core_text::strlen($a));
            $alternatives = implode('|', array_map(fn(string $name): string => preg_quote($name, '/'), $names));
            $patterns[] = '/(?<![\p{L}\p{N}_])(?:' . $alternatives . ')(?![\p{L}\p{N}_])/' . $flags;
        }
        return $patterns;
    }

    /**
     * Parse an HTML fragment into a UTF-8 document with the fragment in its body.
     *
     * @param string $html HTML fragment.
     * @return \DOMDocument The document.
     */
    private static function load_fragment(string $html): \DOMDocument {
        $doc = new \DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML(
            '<?xml encoding="UTF-8"?><html><body>' . $html . '</body></html>',
            LIBXML_HTML_NODEFDTD | LIBXML_NONET
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        return $doc;
    }

    /**
     * Serialise the children of the body element back to an HTML fragment.
     *
     * libxml URL-encodes the braces of tokens in href and src attributes;
     * they are decoded again so unmask() finds the tokens.
     *
     * @param \DOMElement $body The body element.
     * @return string HTML fragment.
     */
    private static function save_fragment(\DOMElement $body): string {
        $html = '';
        foreach ($body->childNodes as $child) {
            $html .= $body->ownerDocument->saveHTML($child);
        }
        return preg_replace('/%7B%7B(PII_[a-z]+_[0-9a-f]{32})%7D%7D/i', '{{$1}}', $html);
    }

    /**
     * Replace a text node by text and translate="no" spans around its tokens.
     *
     * @param \DOMText $textnode The original text node.
     * @param string   $masked   Its text with tokens.
     * @param array    $tokens   Known tokens.
     * @return void
     */
    private static function replace_text_node(\DOMText $textnode, string $masked, array $tokens): void {
        $doc = $textnode->ownerDocument;
        $fragment = $doc->createDocumentFragment();
        foreach (preg_split(self::TOKEN_PATTERN, $masked, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) as $piece) {
            if (isset($tokens[$piece])) {
                $span = $doc->createElement('span');
                $span->setAttribute('translate', 'no');
                $span->appendChild($doc->createTextNode($piece));
                $fragment->appendChild($span);
            } else {
                $fragment->appendChild($doc->createTextNode($piece));
            }
        }
        $textnode->parentNode->replaceChild($fragment, $textnode);
    }
}
