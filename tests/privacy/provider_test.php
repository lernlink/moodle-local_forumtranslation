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

namespace local_forumtranslation\privacy;

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use local_forumtranslation\manager;

/**
 * Tests for the Privacy API implementation.
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_forumtranslation\privacy\provider
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_forumtranslation\privacy\provider::class)]
final class provider_test extends \core_privacy\tests\provider_testcase {
    /** @var \stdClass First forum. */
    private \stdClass $forum;

    /** @var \stdClass Second forum in the same course. */
    private \stdClass $forum2;

    /** @var \stdClass Author of post1 (forum) and post3 (forum2). */
    private \stdClass $author1;

    /** @var \stdClass Author of post2 (forum). */
    private \stdClass $author2;

    /** @var int Post by author1 in forum, translated into en and fr. */
    private int $post1;

    /** @var int Post by author2 in forum, translated into en. */
    private int $post2;

    /** @var int Post by author1 in forum2, translated into en. */
    private int $post3;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $this->forum = $this->getDataGenerator()->create_module('forum', ['course' => $course->id]);
        $this->forum2 = $this->getDataGenerator()->create_module('forum', ['course' => $course->id]);
        $this->author1 = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $this->author2 = $this->getDataGenerator()->create_and_enrol($course, 'student');

        $this->post1 = $this->create_discussion($this->forum, $this->author1);
        $this->post2 = $this->create_discussion($this->forum, $this->author2);
        $this->post3 = $this->create_discussion($this->forum2, $this->author1);
        $this->cache_translation($this->post1, 'en');
        $this->cache_translation($this->post1, 'fr');
        $this->cache_translation($this->post2, 'en');
        $this->cache_translation($this->post3, 'en');
    }

    /**
     * Create a discussion and return its first post id.
     *
     * @param \stdClass $forum  Forum instance.
     * @param \stdClass $author Post author.
     * @return int First post id.
     */
    private function create_discussion(\stdClass $forum, \stdClass $author): int {
        $discussion = $this->getDataGenerator()->get_plugin_generator('mod_forum')->create_discussion((object) [
            'course' => $forum->course,
            'forum' => $forum->id,
            'userid' => $author->id,
        ]);
        return (int) $discussion->firstpost;
    }

    /**
     * Store a finished translation for a post.
     *
     * @param int    $postid     Forum post id.
     * @param string $targetlang Target language.
     * @return void
     */
    private function cache_translation(int $postid, string $targetlang): void {
        global $DB;
        $DB->insert_record('local_forumtranslation_cache', (object) [
            'postid' => $postid,
            'sourcelang' => 'de',
            'targetlang' => $targetlang,
            'translation' => "<p>Translation of {$postid} into {$targetlang}</p>",
            'service' => 'deepl',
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
     * Module context of a forum.
     *
     * @param \stdClass $forum Forum instance.
     * @return \context_module The context.
     */
    private function context(\stdClass $forum): \context_module {
        return \context_module::instance($forum->cmid);
    }

    public function test_get_contexts_for_userid(): void {
        $contexts = provider::get_contexts_for_userid((int) $this->author1->id)->get_contextids();
        $this->assertEqualsCanonicalizing(
            [$this->context($this->forum)->id, $this->context($this->forum2)->id],
            array_map('intval', $contexts)
        );

        $nobody = $this->getDataGenerator()->create_user();
        $this->assertEmpty(provider::get_contexts_for_userid((int) $nobody->id)->get_contextids());
    }

    public function test_get_users_in_context(): void {
        $userlist = new userlist($this->context($this->forum), 'local_forumtranslation');
        provider::get_users_in_context($userlist);
        $this->assertEqualsCanonicalizing(
            [(int) $this->author1->id, (int) $this->author2->id],
            array_map('intval', $userlist->get_userids())
        );
    }

    public function test_export_user_data(): void {
        $context = $this->context($this->forum);
        $this->export_context_data_for_user((int) $this->author1->id, $context, 'local_forumtranslation');

        $writer = writer::with_context($context);
        $root = get_string('privacy:translations', 'local_forumtranslation');
        $data = $writer->get_data([$root, $this->post1]);
        $this->assertCount(2, $data->translations);
        $this->assertEqualsCanonicalizing(['en', 'fr'], array_column($data->translations, 'targetlang'));

        // Translations of other authors' posts are not exported.
        $this->assertEmpty($writer->get_data([$root, $this->post2]));
    }

    public function test_delete_data_for_user(): void {
        $contextlist = new approved_contextlist(
            $this->author1,
            'local_forumtranslation',
            [$this->context($this->forum)->id]
        );

        provider::delete_data_for_user($contextlist);

        $this->assertSame(0, $this->count_translations($this->post1));
        $this->assertSame(1, $this->count_translations($this->post2));
        // Not part of the approved contexts.
        $this->assertSame(1, $this->count_translations($this->post3));
    }

    public function test_delete_data_for_users(): void {
        $userlist = new approved_userlist(
            $this->context($this->forum),
            'local_forumtranslation',
            [(int) $this->author2->id]
        );

        provider::delete_data_for_users($userlist);

        $this->assertSame(2, $this->count_translations($this->post1));
        $this->assertSame(0, $this->count_translations($this->post2));
    }

    public function test_delete_data_for_all_users_in_context(): void {
        provider::delete_data_for_all_users_in_context($this->context($this->forum));

        $this->assertSame(0, $this->count_translations($this->post1));
        $this->assertSame(0, $this->count_translations($this->post2));
        $this->assertSame(1, $this->count_translations($this->post3));
    }

    public function test_delete_data_for_all_users_after_mod_forum_deleted_the_posts(): void {
        $context = $this->context($this->forum);
        // The mod_forum provider deletes the posts of the context with plain SQL; ours may run afterwards.
        \mod_forum\privacy\provider::delete_data_for_all_users_in_context($context);

        provider::delete_data_for_all_users_in_context($context);

        $this->assertSame(0, $this->count_translations($this->post1));
        $this->assertSame(0, $this->count_translations($this->post2));
        $this->assertSame(1, $this->count_translations($this->post3));
    }

    public function test_delete_data_for_user_after_mod_forum_blanked_the_posts(): void {
        $contextlist = new approved_contextlist(
            $this->author1,
            'local_forumtranslation',
            [$this->context($this->forum)->id]
        );
        // The mod_forum provider blanks the user's posts and marks them as deleted.
        \mod_forum\privacy\provider::delete_data_for_user(
            new approved_contextlist($this->author1, 'mod_forum', [$this->context($this->forum)->id])
        );

        provider::delete_data_for_user($contextlist);

        $this->assertSame(0, $this->count_translations($this->post1));
        $this->assertSame(1, $this->count_translations($this->post2));
    }

    public function test_export_user_preferences(): void {
        set_user_preference(manager::PREF_TARGETLANG, 'fr', $this->author1->id);
        set_user_preference(manager::PREF_DIALOGSEEN . $this->forum->id, 1, $this->author1->id);
        set_user_preference(manager::PREF_DIALOGSEEN . $this->forum2->id, 1, $this->author1->id);

        provider::export_user_preferences((int) $this->author1->id);

        $prefs = writer::with_context(\context_system::instance())->get_user_preferences('local_forumtranslation');
        $this->assertSame('fr', $prefs->{manager::PREF_TARGETLANG}->value);
        $this->assertObjectHasProperty(manager::PREF_DIALOGSEEN . $this->forum->id, $prefs);
        $this->assertObjectHasProperty(manager::PREF_DIALOGSEEN . $this->forum2->id, $prefs);
    }
}
