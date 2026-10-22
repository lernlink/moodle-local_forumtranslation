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
 * Tests that missing backend configuration is reported as config_exception.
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
}
