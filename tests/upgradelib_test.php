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

namespace local_forumtranslation;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/local/forumtranslation/db/upgradelib.php');

/**
 * Unit tests for the upgrade helper functions.
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     ::local_forumtranslation_rename_openai_service
 */
final class upgradelib_test extends \advanced_testcase {

    /**
     * Insert a cache row for the given service identifier.
     *
     * @param int $postid Forum post id.
     * @param string $service Service identifier.
     * @return int The new record id.
     */
    private function create_cache_row(int $postid, string $service): int {
        global $DB;
        return $DB->insert_record('local_forumtranslation_cache', [
            'postid' => $postid,
            'targetlang' => 'en',
            'translation' => '<p>Hello</p>',
            'service' => $service,
            'status' => 1,
            'failcount' => 0,
            'timecreated' => time(),
            'timemodified' => time(),
        ]);
    }

    public function test_rename_openai_service_migrates_setting_and_cache(): void {
        global $DB;
        $this->resetAfterTest();

        set_config('service', 'openai', 'local_forumtranslation');
        $openaiid = $this->create_cache_row(1, 'openai');
        $deeplid = $this->create_cache_row(2, 'deepl');

        local_forumtranslation_rename_openai_service();

        $this->assertSame('coreai', get_config('local_forumtranslation', 'service'));
        $this->assertSame('coreai', $DB->get_field('local_forumtranslation_cache', 'service', ['id' => $openaiid]));
        $this->assertSame('deepl', $DB->get_field('local_forumtranslation_cache', 'service', ['id' => $deeplid]));
        $this->assertSame(0, $DB->count_records('local_forumtranslation_cache', ['service' => 'openai']));
    }

    public function test_rename_openai_service_keeps_deepl_setting(): void {
        $this->resetAfterTest();

        set_config('service', 'deepl', 'local_forumtranslation');

        local_forumtranslation_rename_openai_service();

        $this->assertSame('deepl', get_config('local_forumtranslation', 'service'));
    }
}
