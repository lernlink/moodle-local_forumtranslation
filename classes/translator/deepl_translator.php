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
    const ENDPOINT = 'https://api.deepl.com/v2/translate';

    #[\Override]
    public function translate(string $html, string $targetlang): translation_result {
        $apikey = get_config('local_forumtranslation', 'deeplapikey');
        if (empty($apikey)) {
            throw new \moodle_exception('errornodeeplkey', 'local_forumtranslation');
        }

        $curl = new \curl();
        $curl->setHeader('Authorization: DeepL-Auth-Key ' . $apikey);
        $curl->setHeader('Content-Type: application/x-www-form-urlencoded');

        $params = [
            'text' => $html,
            'target_lang' => self::map_target_lang($targetlang),
            'tag_handling' => 'html',
        ];

        $response = $curl->post(self::ENDPOINT, $params, [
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

        if (get_config('local_forumtranslation', 'enablelogging')) {
            debugging(
                'local_forumtranslation DeepL: translated to ' . $targetlang
                    . ' (detected source ' . $sourcelang . ')',
                DEBUG_DEVELOPER
            );
        }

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
     * Map an internal language code to the DeepL target language code.
     *
     * @param string $lang Internal language code (de, en, es, it, fr).
     * @return string DeepL target_lang value.
     */
    private static function map_target_lang(string $lang): string {
        return match ($lang) {
            'en' => 'EN-GB',
            default => strtoupper($lang),
        };
    }

    /**
     * Map a non-200 DeepL HTTP status to a specific exception (AK-013.4).
     *
     * @param int $httpcode The HTTP status code returned by DeepL.
     * @return void
     * @throws \moodle_exception Always.
     */
    private static function handle_http_error(int $httpcode): void {
        switch ($httpcode) {
            case 401:
            case 403:
                throw new \moodle_exception('errordeeplauth', 'local_forumtranslation');
            case 456:
                throw new \moodle_exception('errordeeplquota', 'local_forumtranslation');
            default:
                throw new \moodle_exception('errordeeplhttp', 'local_forumtranslation', '', $httpcode);
        }
    }
}
