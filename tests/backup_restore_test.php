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
require_once($CFG->dirroot . '/course/lib.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\backup_local_forumtranslation_plugin::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\restore_local_forumtranslation_plugin::class)]
/**
 * Tests that the per-forum translation setting survives backup and restore.
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \backup_local_forumtranslation_plugin
 * @covers     \restore_local_forumtranslation_plugin
 */
final class backup_restore_test extends \advanced_testcase {
    /**
     * Duplicating an enabled forum carries the translation flag to the copy.
     *
     * @return void
     */
    public function test_duplicate_keeps_enabled_flag(): void {
        global $DB, $USER;
        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $forum = $this->getDataGenerator()->create_module('forum', ['course' => $course->id]);
        manager::set_forum_enabled($forum->id, true);

        $cm = get_coursemodule_from_instance('forum', $forum->id, 0, false, MUST_EXIST);
        $newcm = $this->duplicate_cm($course, $cm);

        $this->assertNotEquals($forum->id, (int) $newcm->instance);
        $this->assertTrue($DB->record_exists('local_forumtranslation_forum', ['forumid' => $newcm->instance]));
        $this->assertSame(
            1,
            (int) $DB->get_field('local_forumtranslation_forum', 'enabled', ['forumid' => $newcm->instance])
        );
        // The translation cache is intentionally not backed up.
        $this->assertFalse($DB->record_exists('local_forumtranslation_cache', ['postid' => $newcm->instance]));
    }

    /**
     * Duplicating a forum without translation enabled produces no setting row.
     *
     * @return void
     */
    public function test_duplicate_without_setting_creates_no_row(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $forum = $this->getDataGenerator()->create_module('forum', ['course' => $course->id]);

        $cm = get_coursemodule_from_instance('forum', $forum->id, 0, false, MUST_EXIST);
        $newcm = $this->duplicate_cm($course, $cm);

        $this->assertFalse($DB->record_exists('local_forumtranslation_forum', ['forumid' => $newcm->instance]));
    }

    /**
     * Duplicate a course module with the API of the running Moodle version.
     *
     * Moodle 5.2 deprecated duplicate_module() in favour of cmactions::duplicate().
     *
     * @param \stdClass $course The course record.
     * @param \stdClass $cm The course module record.
     * @return \cm_info The new course module.
     */
    private function duplicate_cm(\stdClass $course, \stdClass $cm): \cm_info {
        if (method_exists(\core_courseformat\local\cmactions::class, 'duplicate')) {
            return (new \core_courseformat\local\cmactions($course))->duplicate((int) $cm->id);
        }
        return duplicate_module($course, \cm_info::create($cm));
    }
}
