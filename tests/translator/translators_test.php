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

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/filelib.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\local_forumtranslation\translator\deepl_translator::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_forumtranslation\translator\coreai_translator::class)]
/**
 * Tests for the translation backends: request, response handling and
 * which errors count as configuration errors (no automatic retry).
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_forumtranslation\translator\deepl_translator
 * @covers     \local_forumtranslation\translator\coreai_translator
 */
final class translators_test extends \advanced_testcase {
    public function test_deepl_without_api_key_is_a_configuration_error(): void {
        $this->resetAfterTest();
        set_config('deeplapikey', '', 'local_forumtranslation');

        $this->expectException(config_exception::class);
        (new deepl_translator())->translate('<p>Hallo</p>', 'en', \context_system::instance(), 0);
    }

    public function test_coreai_without_provider_is_a_configuration_error(): void {
        $this->resetAfterTest();
        // No AI provider is enabled on a fresh test site.
        $translator = new coreai_translator();
        $this->assertFalse($translator->is_available());

        $this->expectException(config_exception::class);
        $translator->translate('<p>Hallo</p>', 'en', \context_system::instance(), 0);
    }

    /**
     * A DeepL translator whose HTTP client returns the given response.
     *
     * @param string $apikey   Configured API key.
     * @param int    $httpcode HTTP status of the response.
     * @param string $body     Response body.
     * @param string $endpoint Endpoint the request must go to.
     * @return deepl_translator The translator.
     */
    private function deepl(string $apikey, int $httpcode, string $body, string $endpoint): deepl_translator {
        set_config('deeplapikey', $apikey, 'local_forumtranslation');
        $curl = $this->createMock(\curl::class);
        $curl->expects($this->once())
            ->method('post')
            ->with($endpoint, $this->logicalAnd(
                $this->stringContains('target_lang=EN-GB'),
                $this->stringContains('tag_handling=html')
            ))
            ->willReturn($body);
        $curl->method('get_info')->willReturn(['http_code' => $httpcode]);
        return new deepl_translator($curl);
    }

    /**
     * Translate a fixed text into English.
     *
     * @param deepl_translator $translator The translator.
     * @return translation_result The result.
     */
    private function translate_to_english(deepl_translator $translator): translation_result {
        return $translator->translate('<p>Hallo</p>', 'en', \context_system::instance(), 0);
    }

    public function test_deepl_success_returns_text_and_detected_language(): void {
        $this->resetAfterTest();
        $body = json_encode(['translations' => [['detected_source_language' => 'DE', 'text' => '<p>Hello</p>']]]);

        $result = $this->translate_to_english($this->deepl('key:fx', 200, $body, deepl_translator::ENDPOINT_FREE));

        $this->assertSame('<p>Hello</p>', $result->text);
        $this->assertSame('de', $result->sourcelang);
    }

    public function test_deepl_pro_key_uses_the_pro_endpoint(): void {
        $this->resetAfterTest();
        $body = json_encode(['translations' => [['detected_source_language' => 'DE', 'text' => '<p>Hello</p>']]]);

        $result = $this->translate_to_english($this->deepl('prokey', 200, $body, deepl_translator::ENDPOINT_PRO));

        $this->assertSame('<p>Hello</p>', $result->text);
    }

    public function test_deepl_authentication_and_quota_errors_are_configuration_errors(): void {
        $this->resetAfterTest();
        foreach ([401 => 'errordeeplauth', 403 => 'errordeeplauth', 456 => 'errordeeplquota'] as $httpcode => $errorcode) {
            try {
                $this->translate_to_english($this->deepl('key:fx', $httpcode, '', deepl_translator::ENDPOINT_FREE));
                $this->fail("HTTP {$httpcode} must throw");
            } catch (config_exception $e) {
                $this->assertSame($errorcode, $e->errorcode, "HTTP {$httpcode}");
            }
        }
    }

    public function test_deepl_server_error_can_be_retried(): void {
        $this->resetAfterTest();
        try {
            $this->translate_to_english($this->deepl('key:fx', 503, '', deepl_translator::ENDPOINT_FREE));
            $this->fail('HTTP 503 must throw');
        } catch (config_exception $e) {
            $this->fail('HTTP 503 is transient and must not be a configuration error');
        } catch (\moodle_exception $e) {
            $this->assertSame('errordeeplhttp', $e->errorcode);
        }
    }

    public function test_deepl_invalid_response_body(): void {
        $this->resetAfterTest();
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('errortranslation', 'local_forumtranslation'));
        $this->translate_to_english($this->deepl('key:fx', 200, 'not json', deepl_translator::ENDPOINT_FREE));
    }

    public function test_deepl_usage_is_read_from_the_usage_endpoint(): void {
        $this->resetAfterTest();
        set_config('deeplapikey', 'key:fx', 'local_forumtranslation');
        $curl = $this->createMock(\curl::class);
        $curl->expects($this->once())
            ->method('get')
            ->with('https://api-free.deepl.com/v2/usage')
            ->willReturn(json_encode(['character_count' => 180118, 'character_limit' => 1250000]));
        $curl->method('get_info')->willReturn(['http_code' => 200]);

        // Free accounts report no period bounds.
        $this->assertSame(
            ['count' => 180118, 'limit' => 1250000, 'periodstart' => null, 'periodend' => null],
            (new deepl_translator($curl))->get_usage()
        );
    }

    public function test_deepl_usage_includes_the_period_bounds_of_pro_accounts(): void {
        $this->resetAfterTest();
        set_config('deeplapikey', 'prokey', 'local_forumtranslation');
        $curl = $this->createMock(\curl::class);
        $curl->method('get')->willReturn(json_encode([
            'character_count' => 5216,
            'character_limit' => 1000000,
            'start_time' => '2026-09-30T00:00:00Z',
            'end_time' => '2026-10-30T00:00:00Z',
        ]));
        $curl->method('get_info')->willReturn(['http_code' => 200]);

        $usage = (new deepl_translator($curl))->get_usage();

        $this->assertSame(5216, $usage['count']);
        $this->assertSame(strtotime('2026-09-30T00:00:00Z'), $usage['periodstart']);
        $this->assertSame(strtotime('2026-10-30T00:00:00Z'), $usage['periodend']);
    }

    public function test_deepl_usage_is_null_without_key_or_on_error(): void {
        $this->resetAfterTest();
        set_config('deeplapikey', '', 'local_forumtranslation');
        $this->assertNull((new deepl_translator())->get_usage());

        set_config('deeplapikey', 'prokey', 'local_forumtranslation');
        $curl = $this->createMock(\curl::class);
        $curl->method('get')->willReturn('{"message":"Forbidden"}');
        $curl->method('get_info')->willReturn(['http_code' => 403]);
        $this->assertNull((new deepl_translator($curl))->get_usage());
    }
}
