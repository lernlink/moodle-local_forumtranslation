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

namespace local_forumtranslation\admin;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/adminlib.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\local_forumtranslation\admin\setting_languages::class)]
/**
 * Tests for the active target languages admin setting.
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_forumtranslation\admin\setting_languages
 */
final class setting_languages_test extends \advanced_testcase {
    /** @var setting_languages The setting under test. */
    private setting_languages $setting;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setting = new setting_languages();
        set_config('languages', 'de,en,es,it,fr', 'local_forumtranslation');
    }

    public function test_write_setting_stores_known_codes_in_the_given_order(): void {
        $this->assertSame('', $this->setting->write_setting('uk,de,en'));
        $this->assertSame('uk,de,en', get_config('local_forumtranslation', 'languages'));
        $this->assertSame('uk,de,en', $this->setting->get_setting());
    }

    public function test_write_setting_normalises_case_and_duplicates(): void {
        $this->assertSame('', $this->setting->write_setting(' de , EN,de'));
        $this->assertSame('de,en', get_config('local_forumtranslation', 'languages'));
    }

    public function test_write_setting_requires_the_minimum_number_of_languages(): void {
        $error = $this->setting->write_setting('de');

        $this->assertSame(
            get_string('settings_languages_minimum', 'local_forumtranslation', setting_languages::MINIMUM),
            $error
        );
        $this->assertSame('de,en,es,it,fr', get_config('local_forumtranslation', 'languages'), 'Config must be unchanged');
    }

    public function test_write_setting_rejects_unknown_codes(): void {
        $error = $this->setting->write_setting('de,en,xx');

        $this->assertStringContainsString('xx', $error);
        $this->assertSame('de,en,es,it,fr', get_config('local_forumtranslation', 'languages'));
    }

    public function test_output_html_shows_active_chips_and_offers_the_rest(): void {
        $this->setAdminUser();

        $html = $this->setting->output_html('de,uk');

        $this->assertStringContainsString('data-code="de"', $html);
        $this->assertStringContainsString('data-code="uk"', $html);
        $this->assertStringNotContainsString('data-code="fr"', $html);
        $this->assertStringContainsString('<option value="fr">', $html);
        $this->assertStringNotContainsString('<option value="de">', $html);
        $this->assertStringContainsString('value="de,uk"', $html);
        $this->assertStringContainsString(get_string('settings_languages_remove', 'local_forumtranslation', 'German'), $html);
    }
}
