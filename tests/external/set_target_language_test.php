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

namespace local_forumtranslation\external;

use core_external\external_api;
use local_forumtranslation\manager;
use local_forumtranslation\task\translate_forum_backlog;

#[\PHPUnit\Framework\Attributes\CoversClass(\local_forumtranslation\external\set_target_language::class)]
/**
 * Tests for the set_target_language web service.
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_forumtranslation\external\set_target_language
 */
final class set_target_language_test extends \advanced_testcase {
    /** @var \stdClass Forum activity instance. */
    private \stdClass $forum;

    /** @var \stdClass Student setting the language. */
    private \stdClass $student;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $this->forum = $this->getDataGenerator()->create_module('forum', ['course' => $course->id]);
        $this->student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        set_config('languages', 'de,en-us,uk', 'local_forumtranslation');
        $this->setUser($this->student);
    }

    /**
     * Call the web service and clean the result.
     *
     * @param string $targetlang Target language code.
     * @return bool The success flag.
     */
    private function set_language(string $targetlang): bool {
        $result = set_target_language::execute((int) $this->forum->cmid, $targetlang);
        return external_api::clean_returnvalue(set_target_language::execute_returns(), $result)['success'];
    }

    public function test_regional_variant_is_stored_and_backlog_queued(): void {
        $this->assertTrue($this->set_language('en-us'));

        $this->assertSame('en-us', get_user_preferences(manager::PREF_TARGETLANG, '', $this->student->id));
        $tasks = \core\task\manager::get_adhoc_tasks(translate_forum_backlog::class);
        $this->assertCount(1, $tasks);
        $this->assertSame('en-us', reset($tasks)->get_custom_data()->targetlang);
    }

    public function test_inactive_language_is_rejected(): void {
        set_user_preference(manager::PREF_TARGETLANG, 'de', $this->student->id);

        $this->assertFalse($this->set_language('fr'));

        $this->assertSame('de', get_user_preferences(manager::PREF_TARGETLANG, '', $this->student->id));
        $this->assertCount(0, \core\task\manager::get_adhoc_tasks(translate_forum_backlog::class));
    }

    public function test_empty_value_switches_translation_off(): void {
        set_user_preference(manager::PREF_TARGETLANG, 'uk', $this->student->id);

        $this->assertTrue($this->set_language(''));

        $this->assertSame('', get_user_preferences(manager::PREF_TARGETLANG, 'unset', $this->student->id));
        $this->assertCount(0, \core\task\manager::get_adhoc_tasks(translate_forum_backlog::class));
    }
}
