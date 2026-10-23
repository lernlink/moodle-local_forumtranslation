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

namespace local_forumtranslation\translator;

/**
 * Translator backed by the DeepL Pro API v2 (US-013).
 *
 * Uses tag_handling=html to preserve formatting (AK-013.3) and the
 * detected_source_language from the response (AK-009.1).
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class deepl_translator implements translator_interface {
    /** @var string DeepL Pro API endpoint. */
    const ENDPOINT_PRO = 'https://api.deepl.com/v2/translate';

    /** @var string DeepL API Free endpoint (keys ending in ':fx'). */
    const ENDPOINT_FREE = 'https://api-free.deepl.com/v2/translate';

    /** @var \curl|null HTTP client given to the constructor (unit tests); null creates one per request. */
    private ?\curl $curl;

    /**
     * Constructor.
     *
     * @param \curl|null $curl HTTP client to use, mainly for unit tests; null creates one per request.
     */
    public function __construct(?\curl $curl = null) {
        $this->curl = $curl;
    }

    #[\Override]
    public function translate(string $html, string $targetlang, \context $context, int $userid): translation_result {
        global $CFG;

        $apikey = get_config('local_forumtranslation', 'deeplapikey');
        if (empty($apikey)) {
            throw new config_exception('errornodeeplkey', 'local_forumtranslation');
        }

        require_once($CFG->libdir . '/filelib.php');

        $curl = $this->curl ?? new \curl();
        $curl->setHeader('Authorization: DeepL-Auth-Key ' . $apikey);
        $curl->setHeader('Content-Type: application/x-www-form-urlencoded');

        $params = [
            'text' => $html,
            'target_lang' => self::map_target_lang($targetlang),
            'tag_handling' => 'html',
        ];

        $response = $curl->post(self::endpoint_for_key($apikey), http_build_query($params, '', '&'), [
            'CURLOPT_TIMEOUT' => 30,
            'CURLOPT_CONNECTTIMEOUT' => 10,
        ]);

        $info = $curl->get_info();
        $httpcode = (int) ($info['http_code'] ?? 0);
        if ($httpcode !== 200) {
            self::handle_http_error($httpcode);
        }

        $data = json_decode($response, true);
        if (!is_array($data) || empty($data['translations'][0])) {
            throw new \moodle_exception('errortranslation', 'local_forumtranslation');
        }

        $translation = $data['translations'][0];
        $sourcelang = strtolower((string) ($translation['detected_source_language'] ?? ''));
        $text = (string) ($translation['text'] ?? '');

        return new translation_result($text, $sourcelang);
    }

    #[\Override]
    public function is_available(): bool {
        return !empty(get_config('local_forumtranslation', 'deeplapikey'));
    }

    #[\Override]
    public function get_name(): string {
        return 'deepl';
    }

    /**
     * Current usage of the configured DeepL account.
     *
     * DeepL only reports the current usage period; a lifetime total as shown in
     * the DeepL account dashboard is not available through the API. API Pro
     * accounts also report the start and end of the period.
     *
     * @return array{count: int, limit: int, periodstart: ?int, periodend: ?int}|null
     *         Characters used and allowed in the current usage period and the period
     *         bounds as timestamps (null when DeepL does not report them); null if
     *         there is no key or the request failed.
     */
    public function get_usage(): ?array {
        global $CFG;

        $apikey = (string) get_config('local_forumtranslation', 'deeplapikey');
        if ($apikey === '') {
            return null;
        }

        require_once($CFG->libdir . '/filelib.php');

        $curl = $this->curl ?? new \curl();
        $curl->setHeader('Authorization: DeepL-Auth-Key ' . $apikey);
        $endpoint = str_replace('/translate', '/usage', self::endpoint_for_key($apikey));
        $response = $curl->get($endpoint, [], ['CURLOPT_TIMEOUT' => 15, 'CURLOPT_CONNECTTIMEOUT' => 5]);

        $data = json_decode((string) $response, true);
        $httpcode = (int) ($curl->get_info()['http_code'] ?? 0);
        if ($httpcode !== 200 || !is_array($data) || !isset($data['character_count'], $data['character_limit'])) {
            return null;
        }
        $timestamp = fn(?string $iso): ?int => $iso ? (strtotime($iso) ?: null) : null;
        return [
            'count' => (int) $data['character_count'],
            'limit' => (int) $data['character_limit'],
            'periodstart' => $timestamp($data['start_time'] ?? null),
            'periodend' => $timestamp($data['end_time'] ?? null),
        ];
    }

    /**
     * Select the DeepL endpoint based on the API key type.
     *
     * DeepL API Free keys end in ':fx' and use a separate host.
     *
     * @param string $apikey The configured DeepL API key.
     * @return string The matching API endpoint URL.
     */
    private static function endpoint_for_key(string $apikey): string {
        return str_ends_with(trim($apikey), ':fx') ? self::ENDPOINT_FREE : self::ENDPOINT_PRO;
    }

    /**
     * Map an internal language code to the DeepL target language code.
     *
     * @param string $lang Internal language code, see languages::CATALOGUE.
     * @return string DeepL target_lang value.
     */
    private static function map_target_lang(string $lang): string {
        return \local_forumtranslation\local\languages::deepl_target($lang);
    }

    /**
     * Map a non-200 DeepL HTTP status to a specific exception (AK-013.4).
     *
     * Authentication errors and an exhausted quota are configuration errors
     * that a retry cannot fix; all other statuses may be transient.
     *
     * @param int $httpcode The HTTP status code returned by DeepL.
     * @return void
     * @throws config_exception For 401, 403 and 456.
     * @throws \moodle_exception For all other statuses.
     */
    private static function handle_http_error(int $httpcode): void {
        switch ($httpcode) {
            case 401:
            case 403:
                throw new config_exception('errordeeplauth', 'local_forumtranslation');
            case 456:
                throw new config_exception('errordeeplquota', 'local_forumtranslation');
            default:
                throw new \moodle_exception('errordeeplhttp', 'local_forumtranslation', '', $httpcode);
        }
    }
}
