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
require_once($CFG->dirroot . '/mod/forum/lib.php');
require_once($CFG->dirroot . '/course/lib.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\local_forumtranslation\observer::class)]
/**
 * Tests that translations and forum settings are deleted together with
 * their posts, discussions, forums and courses (GDPR).
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_forumtranslation\observer
 */
final class observer_test extends \advanced_testcase {
    /** @var \stdClass Test course. */
    private \stdClass $course;

    /** @var \stdClass Forum activity instance. */
    private \stdClass $forum;

    /** @var \stdClass Discussion record (with firstpost). */
    private \stdClass $discussion;

    /** @var \stdClass Reply to the first post. */
    private \stdClass $reply;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        // Delete modules and courses immediately instead of backing them up to the recycle bin.
        set_config('coursebinenable', 0, 'tool_recyclebin');
        set_config('categorybinenable', 0, 'tool_recyclebin');

        $this->course = $this->getDataGenerator()->create_course();
        $this->forum = $this->getDataGenerator()->create_module('forum', ['course' => $this->course->id]);
        $author = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_forum');
        $this->discussion = $generator->create_discussion((object) [
            'course' => $this->course->id,
            'forum' => $this->forum->id,
            'userid' => $author->id,
        ]);
        $this->reply = $generator->create_post((object) [
            'discussion' => $this->discussion->id,
            'parent' => $this->discussion->firstpost,
            'userid' => $author->id,
        ]);
        $this->cache_translation((int) $this->discussion->firstpost);
        $this->cache_translation((int) $this->reply->id);
        manager::set_forum_enabled((int) $this->forum->id, true);
    }

    /**
     * Store a finished English translation for a post.
     *
     * @param int $postid Forum post id.
     * @return void
     */
    private function cache_translation(int $postid): void {
        global $DB;
        $DB->insert_record('local_forumtranslation_cache', (object) [
            'postid' => $postid,
            'targetlang' => 'en',
            'translation' => '<p>Translation</p>',
            'status' => manager::STATUS_DONE,
            'timecreated' => time(),
            'timemodified' => time(),
        ]);
    }

    /**
     * Number of cached translations of a post.
     *
     * @param int $postid Forum post id.
     * @return int Row count.
     */
    private function count_translations(int $postid): int {
        global $DB;
        return $DB->count_records('local_forumtranslation_cache', ['postid' => $postid]);
    }

    /**
     * Whether the per-forum setting row exists.
     *
     * @return bool True if it exists.
     */
    private function forum_setting_exists(): bool {
        global $DB;
        return $DB->record_exists('local_forumtranslation_forum', ['forumid' => $this->forum->id]);
    }

    public function test_post_deleted_removes_its_translations(): void {
        global $DB;
        $cm = get_coursemodule_from_instance('forum', $this->forum->id);
        $post = $DB->get_record('forum_posts', ['id' => $this->reply->id]);

        forum_delete_post($post, true, $this->course, $cm, $this->forum);

        $this->assertSame(0, $this->count_translations((int) $this->reply->id));
        $this->assertSame(1, $this->count_translations((int) $this->discussion->firstpost));
    }

    public function test_discussion_deleted_removes_translations_of_all_posts(): void {
        global $DB;
        $cm = get_coursemodule_from_instance('forum', $this->forum->id);
        $discussion = $DB->get_record('forum_discussions', ['id' => $this->discussion->id]);

        forum_delete_discussion($discussion, false, $this->course, $cm, $this->forum);

        $this->assertSame(0, $this->count_translations((int) $this->discussion->firstpost));
        $this->assertSame(0, $this->count_translations((int) $this->reply->id));
    }

    public function test_course_module_deleted_removes_forum_setting_and_translations(): void {
        if (method_exists(\core_courseformat\local\cmactions::class, 'delete')) {
            // Moodle 5.2 deprecated course_delete_module() in favour of cmactions::delete().
            (new \core_courseformat\local\cmactions($this->course))->delete((int) $this->forum->cmid);
        } else {
            course_delete_module((int) $this->forum->cmid);
        }

        $this->assertFalse($this->forum_setting_exists());
        $this->assertSame(0, $this->count_translations((int) $this->discussion->firstpost));
        $this->assertSame(0, $this->count_translations((int) $this->reply->id));
    }

    public function test_course_reset_removes_translations(): void {
        reset_course_userdata((object) [
            'id' => $this->course->id,
            'reset_forum_all' => 1,
        ]);

        $this->assertSame(0, $this->count_translations((int) $this->discussion->firstpost));
        $this->assertSame(0, $this->count_translations((int) $this->reply->id));
        // The forum itself survives the reset, so does its setting.
        $this->assertTrue($this->forum_setting_exists());
    }

    public function test_course_deletion_removes_forum_setting_and_translations(): void {
        delete_course($this->course, false);

        $this->assertFalse($this->forum_setting_exists());
        $this->assertSame(0, $this->count_translations((int) $this->discussion->firstpost));
        $this->assertSame(0, $this->count_translations((int) $this->reply->id));
    }
}
