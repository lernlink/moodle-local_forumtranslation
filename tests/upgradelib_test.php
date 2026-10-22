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

namespace local_forumtranslation;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/local/forumtranslation/db/upgradelib.php');

#[\PHPUnit\Framework\Attributes\CoversFunction('local_forumtranslation_rename_openai_service')]
#[\PHPUnit\Framework\Attributes\CoversFunction('local_forumtranslation_delete_orphaned_data')]
/**
 * Unit tests for the upgrade helper functions.
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     ::local_forumtranslation_rename_openai_service
 * @covers     ::local_forumtranslation_delete_orphaned_data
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

    public function test_delete_orphaned_data_removes_translations_of_missing_and_deleted_posts(): void {
        global $DB;
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $forum = $this->getDataGenerator()->create_module('forum', ['course' => $course->id]);
        $author = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_forum');
        $kept = (int) $generator->create_discussion((object) [
            'course' => $course->id, 'forum' => $forum->id, 'userid' => $author->id,
        ])->firstpost;
        $deleted = (int) $generator->create_discussion((object) [
            'course' => $course->id, 'forum' => $forum->id, 'userid' => $author->id,
        ])->firstpost;
        $DB->set_field('forum_posts', 'deleted', 1, ['id' => $deleted]);

        $keptid = $this->create_cache_row($kept, 'deepl');
        $this->create_cache_row($deleted, 'deepl');
        $this->create_cache_row(999999, 'deepl');
        $DB->insert_record('local_forumtranslation_forum', ['forumid' => $forum->id, 'enabled' => 1, 'timemodified' => time()]);
        $DB->insert_record('local_forumtranslation_forum', ['forumid' => 999999, 'enabled' => 1, 'timemodified' => time()]);

        local_forumtranslation_delete_orphaned_data();

        $this->assertSame([$keptid], array_map('intval', $DB->get_fieldset_select('local_forumtranslation_cache', 'id', '1 = 1')));
        $this->assertSame(
            [(int) $forum->id],
            array_map('intval', $DB->get_fieldset_select('local_forumtranslation_forum', 'forumid', '1 = 1'))
        );
    }

    public function test_rename_openai_service_keeps_deepl_setting(): void {
        $this->resetAfterTest();

        set_config('service', 'deepl', 'local_forumtranslation');

        local_forumtranslation_rename_openai_service();

        $this->assertSame('deepl', get_config('local_forumtranslation', 'service'));
    }
}
