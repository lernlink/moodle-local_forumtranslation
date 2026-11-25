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

#[\PHPUnit\Framework\Attributes\CoversClass(\local_forumtranslation\local\languages::class)]
/**
 * Tests for the target language catalogue.
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_forumtranslation\local\languages
 */
final class languages_test extends \advanced_testcase {
    public function test_defaults_are_part_of_the_catalogue(): void {
        foreach (languages::DEFAULT_CODES as $code) {
            $this->assertTrue(languages::is_known($code), $code);
        }
        $this->assertFalse(languages::is_known('xx'));
        $this->assertFalse(languages::is_known('EN'));
    }

    public function test_deepl_target_codes(): void {
        $this->assertSame('EN-GB', languages::deepl_target('en'));
        $this->assertSame('EN-US', languages::deepl_target('en-us'));
        $this->assertSame('PT-PT', languages::deepl_target('pt'));
        $this->assertSame('PT-BR', languages::deepl_target('pt-br'));
        $this->assertSame('ZH-HANS', languages::deepl_target('zh'));
        $this->assertSame('UK', languages::deepl_target('uk'));
        // Unknown codes are passed through so DeepL reports the error.
        $this->assertSame('XX', languages::deepl_target('xx'));
    }

    public function test_base_strips_the_region(): void {
        $this->assertSame('en', languages::base('en-us'));
        $this->assertSame('en', languages::base('EN'));
        $this->assertSame('zh', languages::base('zh-hant'));
        $this->assertSame('de', languages::base('de'));
    }

    public function test_parse_list_normalises_and_drops_unknown_codes(): void {
        $this->assertSame(['de', 'en', 'uk'], languages::parse_list(' DE, en ,xx,de,uk,'));
        $this->assertSame([], languages::parse_list(''));
    }

    public function test_get_name_uses_moodle_names_and_variant_strings(): void {
        $this->assertSame('German', languages::get_name('de', 'en'));
        // Moodle lists synonyms ("Spanish; Castilian"); only the first one is shown.
        $this->assertSame('Spanish', languages::get_name('es', 'en'));
        $this->assertSame('English (United States)', languages::get_name('en-us', 'en'));
        $this->assertSame('Portuguese (Brazil)', languages::get_name('pt-br', 'en'));
        $this->assertSame('XX', languages::get_name('xx', 'en'));
    }

    public function test_get_all_lists_the_whole_catalogue_sorted_by_name(): void {
        $all = languages::get_all('en');
        $this->assertCount(count(languages::CATALOGUE), $all);
        $this->assertSame('Ukrainian', $all['uk']);
        $names = array_values($all);
        $sorted = $names;
        \core_collator::asort($sorted);
        $this->assertSame(array_values($sorted), $names);
    }

    public function test_is_rtl(): void {
        $this->assertTrue(languages::is_rtl('ar'));
        $this->assertTrue(languages::is_rtl('he'));
        $this->assertFalse(languages::is_rtl('de'));
        $this->assertFalse(languages::is_rtl('en-us'));
    }
}
