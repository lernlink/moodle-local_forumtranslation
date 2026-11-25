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

#[\PHPUnit\Framework\Attributes\CoversClass(\local_forumtranslation\external\get_translations::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_forumtranslation\local\post_access::class)]
/**
 * Tests for the get_translations web service: output cleaning and post access.
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_forumtranslation\external\get_translations
 * @covers     \local_forumtranslation\local\post_access
 */
final class get_translations_test extends \advanced_testcase {
    /** @var \stdClass Test course. */
    private \stdClass $course;

    /** @var \stdClass Forum activity instance. */
    private \stdClass $forum;

    /** @var \mod_forum_generator Forum data generator. */
    private $forumgenerator;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->course = $this->getDataGenerator()->create_course();
        $this->forum = $this->getDataGenerator()->create_module('forum', ['course' => $this->course->id]);
        $this->forumgenerator = $this->getDataGenerator()->get_plugin_generator('mod_forum');
    }

    /**
     * Create a discussion and return its first post id.
     *
     * @param \stdClass $forum  Forum instance.
     * @param \stdClass $author Post author.
     * @param array     $extra  Additional discussion fields (e.g. groupid).
     * @return int First post id.
     */
    private function create_discussion(\stdClass $forum, \stdClass $author, array $extra = []): int {
        $discussion = $this->forumgenerator->create_discussion((object) array_merge([
            'course' => $forum->course,
            'forum' => $forum->id,
            'userid' => $author->id,
        ], $extra));
        return (int) $discussion->firstpost;
    }

    /**
     * Store a finished English translation for a post.
     *
     * @param int         $postid      Forum post id.
     * @param string      $translation Translated HTML.
     * @param string|null $subject     Translated subject without reply prefix, if any.
     * @return void
     */
    private function cache_translation(int $postid, string $translation, ?string $subject = null): void {
        global $DB;
        $original = $DB->get_field('forum_posts', 'subject', ['id' => $postid], MUST_EXIST);
        $DB->insert_record('local_forumtranslation_cache', (object) [
            'postid' => $postid,
            'sourcelang' => 'de',
            'targetlang' => 'en',
            'translation' => $translation,
            'subject' => $subject,
            'subjecthash' => sha1(manager::split_subject($original)[1]),
            'service' => 'deepl',
            'status' => manager::STATUS_DONE,
            'timecreated' => time(),
            'timemodified' => time(),
        ]);
    }

    /**
     * Enrol a student who reads translations in English.
     *
     * @param \stdClass $course Course to enrol into.
     * @return \stdClass The user.
     */
    private function create_reader(\stdClass $course): \stdClass {
        $user = $this->getDataGenerator()->create_and_enrol($course, 'student');
        set_user_preference(manager::PREF_TARGETLANG, 'en', $user->id);
        return $user;
    }

    /**
     * Call the web service as the current user and clean the result.
     *
     * @param \stdClass $forum         Forum instance whose cmid is passed.
     * @param int[]     $postids       Requested post ids.
     * @param int[]     $discussionids Requested discussion ids (titles only).
     * @return array Cleaned web service result.
     */
    private function get_translations(\stdClass $forum, array $postids, array $discussionids = []): array {
        $result = get_translations::execute((int) $forum->cmid, $postids, $discussionids);
        return external_api::clean_returnvalue(get_translations::execute_returns(), $result);
    }

    public function test_translation_is_cleaned_of_scripts(): void {
        $author = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $reader = $this->create_reader($this->course);
        $postid = $this->create_discussion($this->forum, $author);
        $this->cache_translation(
            $postid,
            '<p>Hello world</p><img src="x" onerror="alert(1)"><script>alert(2)</script>'
        );

        $this->setUser($reader);
        $result = $this->get_translations($this->forum, [$postid]);

        $this->assertCount(1, $result);
        $this->assertStringContainsString('Hello world', $result[0]['translation']);
        $this->assertStringNotContainsString('onerror', $result[0]['translation']);
        $this->assertStringNotContainsString('<script', $result[0]['translation']);
    }

    public function test_pluginfile_urls_are_rewritten(): void {
        $author = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $reader = $this->create_reader($this->course);
        $postid = $this->create_discussion($this->forum, $author);
        $this->cache_translation($postid, '<p><img src="@@PLUGINFILE@@/pic.png" alt="Picture"></p>');

        $this->setUser($reader);
        $result = $this->get_translations($this->forum, [$postid]);

        $contextid = \context_module::instance($this->forum->cmid)->id;
        $expectedurl = "/pluginfile.php/{$contextid}/mod_forum/post/{$postid}/pic.png";
        $this->assertStringContainsString($expectedurl, $result[0]['translation']);
        $this->assertStringNotContainsString('@@PLUGINFILE@@', $result[0]['translation']);
    }

    public function test_posts_of_other_forums_are_not_returned(): void {
        $author = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $reader = $this->create_reader($this->course);
        $ownpost = $this->create_discussion($this->forum, $author);

        // Another forum in the same course and a forum in a course the reader is not enrolled in.
        $sameforum = $this->getDataGenerator()->create_module('forum', ['course' => $this->course->id]);
        $samecoursepost = $this->create_discussion($sameforum, $author);
        $othercourse = $this->getDataGenerator()->create_course();
        $otherforum = $this->getDataGenerator()->create_module('forum', ['course' => $othercourse->id]);
        $otherauthor = $this->getDataGenerator()->create_and_enrol($othercourse, 'student');
        $othercoursepost = $this->create_discussion($otherforum, $otherauthor);

        foreach ([$ownpost, $samecoursepost, $othercoursepost] as $postid) {
            $this->cache_translation($postid, '<p>Secret ' . $postid . '</p>');
        }

        $this->setUser($reader);
        $result = $this->get_translations($this->forum, [$ownpost, $samecoursepost, $othercoursepost]);

        $this->assertSame([$ownpost], array_column($result, 'postid'));
    }

    public function test_private_reply_is_only_returned_to_its_participants(): void {
        global $DB;
        $author = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $teacher = $this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher');
        $reader = $this->create_reader($this->course);
        set_user_preference(manager::PREF_TARGETLANG, 'en', $author->id);

        $firstpost = $this->create_discussion($this->forum, $author);
        $reply = $this->forumgenerator->create_post((object) [
            'discussion' => (int) $DB->get_field('forum_posts', 'discussion', ['id' => $firstpost]),
            'parent' => $firstpost,
            'userid' => $teacher->id,
            'privatereplyto' => $author->id,
        ]);
        $this->cache_translation((int) $reply->id, '<p>Private feedback</p>');

        $this->setUser($reader);
        $this->assertSame([], $this->get_translations($this->forum, [(int) $reply->id]));

        $this->setUser($author);
        $this->assertSame([(int) $reply->id], array_column($this->get_translations($this->forum, [(int) $reply->id]), 'postid'));
    }

    public function test_posts_of_other_groups_are_hidden_in_separate_groups(): void {
        $forum = $this->getDataGenerator()->create_module('forum', [
            'course' => $this->course->id,
            'groupmode' => SEPARATEGROUPS,
        ]);
        $group1 = $this->getDataGenerator()->create_group(['courseid' => $this->course->id]);
        $group2 = $this->getDataGenerator()->create_group(['courseid' => $this->course->id]);
        $author = $this->create_reader($this->course);
        $reader = $this->create_reader($this->course);
        $this->getDataGenerator()->create_group_member(['groupid' => $group1->id, 'userid' => $author->id]);
        $this->getDataGenerator()->create_group_member(['groupid' => $group2->id, 'userid' => $reader->id]);

        $postid = $this->create_discussion($forum, $author, ['groupid' => $group1->id]);
        $this->cache_translation($postid, '<p>Group 1 only</p>');

        $this->setUser($reader);
        $this->assertSame([], $this->get_translations($forum, [$postid]));

        $this->setUser($author);
        $this->assertCount(1, $this->get_translations($forum, [$postid]));
    }

    public function test_too_many_post_ids_are_rejected(): void {
        $reader = $this->create_reader($this->course);
        $this->setUser($reader);

        // The limit itself is accepted.
        $this->assertSame([], $this->get_translations($this->forum, range(1, get_translations::MAX_POSTIDS)));

        $this->expectException(\invalid_parameter_exception::class);
        $this->get_translations($this->forum, range(1, get_translations::MAX_POSTIDS + 1));
    }

    public function test_regional_variant_codes_survive_return_value_cleaning(): void {
        global $DB;
        $author = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $reader = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        set_user_preference(manager::PREF_TARGETLANG, 'en-us', $reader->id);
        $postid = $this->create_discussion($this->forum, $author);
        $DB->insert_record('local_forumtranslation_cache', (object) [
            'postid' => $postid,
            'sourcelang' => 'de',
            'targetlang' => 'en-us',
            'translation' => '<p>Hello</p>',
            'service' => 'deepl',
            'status' => manager::STATUS_DONE,
            'timecreated' => time(),
            'timemodified' => time(),
        ]);

        $this->setUser($reader);
        $result = $this->get_translations($this->forum, [$postid]);

        $this->assertCount(1, $result);
        $this->assertSame('en-us', $result[0]['targetlang']);
    }

    public function test_deleted_posts_are_not_returned(): void {
        global $DB;
        $author = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $reader = $this->create_reader($this->course);
        $postid = $this->create_discussion($this->forum, $author);
        $this->cache_translation($postid, '<p>Removed later</p>');
        $DB->set_field('forum_posts', 'deleted', 1, ['id' => $postid]);

        $this->setUser($reader);
        $this->assertSame([], $this->get_translations($this->forum, [$postid]));
    }

    public function test_posts_without_cache_entry_are_queued_on_view(): void {
        $author = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $postid = $this->create_discussion($this->forum, $author);
        manager::set_forum_enabled($this->forum->id, true);
        $this->setUser($this->create_reader($this->course));

        $result = $this->get_translations($this->forum, [$postid]);

        $this->assertCount(1, $result);
        $this->assertSame(manager::STATUS_PENDING, $result[0]['status']);
        $this->assertSame('en', $result[0]['targetlang']);
        $tasks = \core\task\manager::get_adhoc_tasks(translate_post::class);
        $this->assertCount(1, $tasks);
        $data = reset($tasks)->get_custom_data();
        $this->assertSame($postid, (int) $data->postid);
        $this->assertSame('en', $data->targetlang);

        // Viewing the post again must not queue the same translation twice.
        $this->get_translations($this->forum, [$postid]);
        $this->assertCount(1, \core\task\manager::get_adhoc_tasks(translate_post::class));
    }

    public function test_posts_of_a_forum_without_translation_are_not_queued(): void {
        $author = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $postid = $this->create_discussion($this->forum, $author);
        $this->setUser($this->create_reader($this->course));

        $this->assertSame([], $this->get_translations($this->forum, [$postid]));
        $this->assertCount(0, \core\task\manager::get_adhoc_tasks(translate_post::class));
    }

    public function test_translated_subject_and_discussion_title_are_returned(): void {
        global $DB;
        $author = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $postid = $this->create_discussion($this->forum, $author, ['name' => 'Wasserstrategie']);
        $post = $DB->get_record('forum_posts', ['id' => $postid]);
        $reply = $this->forumgenerator->create_post((object) [
            'discussion' => $post->discussion,
            'parent' => $postid,
            'userid' => $author->id,
            'subject' => 'Re: Wasserstrategie',
        ]);
        $this->cache_translation($postid, '<p>Hello</p>', 'Water strategy');
        $this->cache_translation((int) $reply->id, '<p>Agreed</p>', 'Water strategy');
        $this->setUser($this->create_reader($this->course));

        $result = array_column($this->get_translations($this->forum, [$postid, (int) $reply->id]), null, 'postid');

        $this->assertSame('Water strategy', $result[$postid]['subject']);
        $this->assertSame('Water strategy', $result[$postid]['discussionname']);
        $this->assertSame((int) $post->discussion, $result[$postid]['discussionid']);
        $this->assertFalse($result[$postid]['subjectpending']);
        // The reply keeps its prefix and is no discussion title.
        $this->assertSame('Re: Water strategy', $result[$reply->id]['subject']);
        $this->assertArrayNotHasKey('discussionname', $result[$reply->id]);
        $this->assertArrayNotHasKey('discussionid', $result[$reply->id]);
    }

    public function test_discussion_ids_return_titles_without_the_message(): void {
        global $DB;
        $author = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $postid = $this->create_discussion($this->forum, $author, ['name' => 'Wasserstrategie']);
        $discussionid = (int) $DB->get_field('forum_posts', 'discussion', ['id' => $postid]);
        $this->cache_translation($postid, '<p>Hello</p>', 'Water strategy');
        // A discussion of another forum must not leak through its id.
        $otherforum = $this->getDataGenerator()->create_module('forum', ['course' => $this->course->id]);
        $otherpost = $this->create_discussion($otherforum, $author);
        $otherdiscussion = (int) $DB->get_field('forum_posts', 'discussion', ['id' => $otherpost]);
        $this->cache_translation($otherpost, '<p>Secret</p>', 'Secret title');
        $this->setUser($this->create_reader($this->course));

        $result = $this->get_translations($this->forum, [], [$discussionid, $otherdiscussion]);

        $this->assertCount(1, $result);
        $this->assertSame($postid, $result[0]['postid']);
        $this->assertSame($discussionid, $result[0]['discussionid']);
        $this->assertSame('Water strategy', $result[0]['discussionname']);
        $this->assertSame('', $result[0]['translation']);
    }

    public function test_split_discussion_keeps_its_own_title(): void {
        global $DB;
        $author = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $postid = $this->create_discussion($this->forum, $author, ['name' => 'Wasserstrategie']);
        // After splitting, the discussion has a new name while its first post keeps the old subject.
        $DB->set_field('forum_posts', 'subject', 'Re: Altes Thema', ['id' => $postid]);
        $this->cache_translation($postid, '<p>Hello</p>', 'Old topic');
        $this->setUser($this->create_reader($this->course));

        $result = $this->get_translations($this->forum, [$postid]);

        $this->assertSame('Re: Old topic', $result[0]['subject']);
        $this->assertArrayNotHasKey('discussionname', $result[0]);
    }

    public function test_finished_translation_without_subject_is_queued_for_its_subject(): void {
        global $DB;
        $author = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $postid = $this->create_discussion($this->forum, $author);
        manager::set_forum_enabled($this->forum->id, true);
        $this->cache_translation($postid, '<p>Hello</p>');
        $DB->set_field('local_forumtranslation_cache', 'subjecthash', null, ['postid' => $postid]);
        $this->setUser($this->create_reader($this->course));

        $result = $this->get_translations($this->forum, [$postid]);

        $this->assertSame(manager::STATUS_DONE, $result[0]['status']);
        $this->assertStringContainsString('Hello', $result[0]['translation']);
        $this->assertTrue($result[0]['subjectpending']);
        $this->assertCount(1, \core\task\manager::get_adhoc_tasks(translate_post::class));
    }

    public function test_subjects_can_be_switched_off(): void {
        global $DB;
        set_config('translatesubjects', 0, 'local_forumtranslation');
        $author = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $postid = $this->create_discussion($this->forum, $author, ['name' => 'Wasserstrategie']);
        $discussionid = (int) $DB->get_field('forum_posts', 'discussion', ['id' => $postid]);
        manager::set_forum_enabled($this->forum->id, true);
        $this->cache_translation($postid, '<p>Hello</p>', 'Water strategy');
        $DB->set_field('local_forumtranslation_cache', 'subjecthash', null, ['postid' => $postid]);
        $this->setUser($this->create_reader($this->course));

        $this->assertSame([], $this->get_translations($this->forum, [], [$discussionid]));
        $result = $this->get_translations($this->forum, [$postid]);
        $this->assertArrayNotHasKey('subject', $result[0]);
        $this->assertArrayNotHasKey('subjectpending', $result[0]);
        $this->assertCount(0, \core\task\manager::get_adhoc_tasks(translate_post::class));
    }

    public function test_reply_in_the_readers_language_still_gets_the_translated_title(): void {
        global $DB;
        $author = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $postid = $this->create_discussion($this->forum, $author, ['name' => 'Wasserstrategie']);
        $reply = $this->forumgenerator->create_post((object) [
            'discussion' => $DB->get_field('forum_posts', 'discussion', ['id' => $postid]),
            'parent' => $postid,
            'userid' => $author->id,
            'subject' => 'Re: Wasserstrategie',
            'message' => 'I agree',
        ]);
        $this->cache_translation((int) $reply->id, '', 'Water strategy');
        $DB->set_field('local_forumtranslation_cache', 'status', manager::STATUS_NOTNEEDED, ['postid' => $reply->id]);
        $this->setUser($this->create_reader($this->course));

        $result = $this->get_translations($this->forum, [(int) $reply->id]);

        $this->assertSame(manager::STATUS_NOTNEEDED, $result[0]['status']);
        $this->assertSame('Re: Water strategy', $result[0]['subject']);
    }
}
