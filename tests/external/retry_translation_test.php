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
use local_forumtranslation\task\translate_post;

/**
 * Tests for the retry_translation web service: only visible posts of the forum can be retried.
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_forumtranslation\external\retry_translation
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_forumtranslation\external\retry_translation::class)]
final class retry_translation_test extends \advanced_testcase {
    /** @var \stdClass Test course. */
    private \stdClass $course;

    /** @var \stdClass Forum activity instance. */
    private \stdClass $forum;

    /** @var \stdClass Student who reads translations in English. */
    private \stdClass $reader;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->course = $this->getDataGenerator()->create_course();
        $this->forum = $this->getDataGenerator()->create_module('forum', ['course' => $this->course->id]);
        $this->reader = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        set_user_preference(manager::PREF_TARGETLANG, 'en', $this->reader->id);
    }

    /**
     * Create a discussion whose first post has a failed English translation.
     *
     * @param \stdClass $forum Forum instance.
     * @return int First post id.
     */
    private function create_failed_post(\stdClass $forum): int {
        global $DB;
        $author = $this->getDataGenerator()->create_and_enrol(get_course($forum->course), 'student');
        $discussion = $this->getDataGenerator()->get_plugin_generator('mod_forum')->create_discussion((object) [
            'course' => $forum->course,
            'forum' => $forum->id,
            'userid' => $author->id,
        ]);
        $DB->insert_record('local_forumtranslation_cache', (object) [
            'postid' => $discussion->firstpost,
            'targetlang' => 'en',
            'status' => manager::STATUS_FAILED,
            'timecreated' => time(),
            'timemodified' => time(),
        ]);
        return (int) $discussion->firstpost;
    }

    /**
     * Call the web service as the reader and clean the result.
     *
     * @param int $postid Forum post id.
     * @return bool Whether the retry was queued.
     */
    private function retry(int $postid): bool {
        $this->setUser($this->reader);
        $result = retry_translation::execute((int) $this->forum->cmid, $postid);
        return external_api::clean_returnvalue(retry_translation::execute_returns(), $result)['success'];
    }

    public function test_retry_queues_task_for_visible_failed_post(): void {
        global $DB;
        $postid = $this->create_failed_post($this->forum);

        $this->assertTrue($this->retry($postid));

        $status = $DB->get_field('local_forumtranslation_cache', 'status', ['postid' => $postid, 'targetlang' => 'en']);
        $this->assertSame(manager::STATUS_PENDING, (int) $status);
        $this->assertCount(1, \core\task\manager::get_adhoc_tasks(translate_post::class));
    }

    public function test_retry_ignores_posts_of_other_forums(): void {
        global $DB;
        $othercourse = $this->getDataGenerator()->create_course();
        $otherforum = $this->getDataGenerator()->create_module('forum', ['course' => $othercourse->id]);
        $postid = $this->create_failed_post($otherforum);

        $this->assertFalse($this->retry($postid));

        $status = $DB->get_field('local_forumtranslation_cache', 'status', ['postid' => $postid, 'targetlang' => 'en']);
        $this->assertSame(manager::STATUS_FAILED, (int) $status);
        $this->assertCount(0, \core\task\manager::get_adhoc_tasks(translate_post::class));
    }
}
