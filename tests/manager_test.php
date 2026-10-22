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

use local_forumtranslation\task\translate_post;
use local_forumtranslation\tests\fixtures\fake_translator;
use local_forumtranslation\translator\factory;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixtures/fake_translator.php');

/**
 * Unit tests for the central manager business logic.
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_forumtranslation\manager
 */
final class manager_test extends \advanced_testcase {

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
        set_config('enablelogging', 0, 'local_forumtranslation');
        factory::phpunit_set_translator(null);
    }

    protected function tearDown(): void {
        factory::phpunit_set_translator(null);
        parent::tearDown();
    }

    /**
     * Create a discussion with a first post in the test forum.
     *
     * @param string $message Post body.
     * @return int The first post id.
     */
    private function create_post(string $message = 'Hallo Welt'): int {
        $user = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $discussion = $this->forumgenerator->create_discussion((object) [
            'course' => $this->course->id,
            'forum' => $this->forum->id,
            'userid' => $user->id,
            'message' => $message,
        ]);
        return (int) $discussion->firstpost;
    }

    public function test_set_and_get_forum_enabled(): void {
        $this->assertFalse(manager::is_forum_enabled($this->forum->id));

        manager::set_forum_enabled($this->forum->id, true);
        $this->assertTrue(manager::is_forum_enabled($this->forum->id));
        $this->assertSame(1, manager::get_forum_enabled_default($this->forum->id));

        manager::set_forum_enabled($this->forum->id, false);
        $this->assertFalse(manager::is_forum_enabled($this->forum->id));
        $this->assertSame(0, manager::get_forum_enabled_default($this->forum->id));
    }

    public function test_is_forum_enabled_falls_back_to_global_default(): void {
        set_config('defaultenabled', 1, 'local_forumtranslation');
        $this->assertTrue(manager::is_forum_enabled($this->forum->id));
        $this->assertSame(1, manager::get_forum_enabled_default(0));

        set_config('defaultenabled', 0, 'local_forumtranslation');
        manager::purge_active_languages($this->forum->id);
        \cache::make('local_forumtranslation', 'forumenabled')->delete($this->forum->id);
        $this->assertFalse(manager::is_forum_enabled($this->forum->id));
    }

    public function test_get_allowed_languages(): void {
        $this->assertSame(['de', 'en', 'es', 'it', 'fr'], manager::get_allowed_languages());

        set_config('languages', 'de,fr', 'local_forumtranslation');
        $this->assertSame(['de', 'fr'], manager::get_allowed_languages());
    }

    public function test_get_untranslated_posts(): void {
        global $DB;
        $post1 = $this->create_post('Erster Beitrag');
        $post2 = $this->create_post('Zweiter Beitrag');

        $untranslated = manager::get_untranslated_posts($this->forum->id, 'fr', 10);
        $this->assertEqualsCanonicalizing([$post1, $post2], $untranslated);

        // Once a cache row exists for fr, that post is excluded.
        $DB->insert_record('local_forumtranslation_cache', (object) [
            'postid' => $post1,
            'targetlang' => 'fr',
            'status' => manager::STATUS_DONE,
            'failcount' => 0,
            'timecreated' => time(),
            'timemodified' => time(),
        ]);
        $this->assertSame([$post2], manager::get_untranslated_posts($this->forum->id, 'fr', 10));

        // A cache row for a different language does not exclude the post.
        $this->assertEqualsCanonicalizing([$post1, $post2], manager::get_untranslated_posts($this->forum->id, 'es', 10));
    }

    public function test_retry_translation_only_for_failed_rows(): void {
        global $DB;
        $postid = $this->create_post();
        $cacheid = $DB->insert_record('local_forumtranslation_cache', (object) [
            'postid' => $postid,
            'targetlang' => 'fr',
            'status' => manager::STATUS_FAILED,
            'failcount' => 3,
            'timecreated' => time(),
            'timemodified' => time(),
        ]);

        $this->assertTrue(manager::retry_translation($postid, $this->forum->id, 'fr'));
        $row = $DB->get_record('local_forumtranslation_cache', ['id' => $cacheid]);
        $this->assertSame(manager::STATUS_PENDING, (int) $row->status);
        $this->assertSame(0, (int) $row->failcount);
        $this->assertCount(1, \core\task\manager::get_adhoc_tasks(translate_post::class));

        // A non-failed row cannot be retried.
        $this->assertFalse(manager::retry_translation($postid, $this->forum->id, 'fr'));
        // A missing row cannot be retried.
        $this->assertFalse(manager::retry_translation($postid, $this->forum->id, 'es'));
    }

    public function test_get_active_languages_from_user_preferences(): void {
        $context = \context_module::instance(
            get_coursemodule_from_instance('forum', $this->forum->id)->id
        );

        $student1 = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $student2 = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        set_user_preference(manager::PREF_TARGETLANG, 'fr', $student1->id);
        set_user_preference(manager::PREF_TARGETLANG, 'es', $student2->id);

        // A language not in the allowed list is filtered out.
        $student3 = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        set_user_preference(manager::PREF_TARGETLANG, 'zz', $student3->id);

        manager::purge_active_languages($this->forum->id);
        $langs = manager::get_active_languages($this->forum->id);
        $this->assertEqualsCanonicalizing(['fr', 'es'], $langs);
    }

    public function test_invalidate_post_clears_cache_and_requeues(): void {
        global $DB;
        $postid = $this->create_post();
        manager::set_forum_enabled($this->forum->id, true);

        $student = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        set_user_preference(manager::PREF_TARGETLANG, 'fr', $student->id);
        manager::purge_active_languages($this->forum->id);

        $DB->insert_record('local_forumtranslation_cache', (object) [
            'postid' => $postid,
            'targetlang' => 'fr',
            'status' => manager::STATUS_DONE,
            'translation' => 'old',
            'failcount' => 0,
            'timecreated' => time(),
            'timemodified' => time(),
        ]);

        manager::invalidate_post($postid, $this->forum->id);

        // Old DONE row is gone, a fresh PENDING row was queued for the active language.
        $rows = $DB->get_records('local_forumtranslation_cache', ['postid' => $postid]);
        $this->assertCount(1, $rows);
        $row = reset($rows);
        $this->assertSame(manager::STATUS_PENDING, (int) $row->status);
        $this->assertSame('fr', $row->targetlang);
        $this->assertCount(1, \core\task\manager::get_adhoc_tasks(translate_post::class));
    }

    public function test_process_translation_stores_done_result(): void {
        global $DB;
        $postid = $this->create_post('Guten Morgen');
        $fake = new fake_translator('de');
        factory::phpunit_set_translator($fake);

        manager::process_translation($postid, $this->forum->id, 'fr');

        $row = $DB->get_record('local_forumtranslation_cache', ['postid' => $postid, 'targetlang' => 'fr']);
        $this->assertNotFalse($row);
        $this->assertSame(manager::STATUS_DONE, (int) $row->status);
        $this->assertSame('de', $row->sourcelang);
        $this->assertSame('fake', $row->service);
        $this->assertStringContainsString('[fr]', $row->translation);
        $this->assertCount(1, $fake->calls);
    }

    public function test_process_translation_ignores_post_of_other_forum(): void {
        global $DB;
        $postid = $this->create_post('Guten Morgen');
        $otherforum = $this->getDataGenerator()->create_module('forum', ['course' => $this->course->id]);
        $fake = new fake_translator('de');
        factory::phpunit_set_translator($fake);

        manager::process_translation($postid, $otherforum->id, 'fr');

        $this->assertCount(0, $fake->calls);
        $this->assertFalse($DB->record_exists('local_forumtranslation_cache', ['postid' => $postid]));
    }

    public function test_process_translation_marks_notneeded_when_source_equals_target(): void {
        global $DB;
        $postid = $this->create_post('Bonjour');
        factory::phpunit_set_translator(new fake_translator('fr'));

        manager::process_translation($postid, $this->forum->id, 'fr');

        $row = $DB->get_record('local_forumtranslation_cache', ['postid' => $postid, 'targetlang' => 'fr']);
        $this->assertSame(manager::STATUS_NOTNEEDED, (int) $row->status);
    }

    public function test_process_translation_marks_failed_and_rethrows(): void {
        global $DB;
        $postid = $this->create_post();
        factory::phpunit_set_translator(
            new fake_translator('de', new \moodle_exception('errorapi', 'local_forumtranslation'))
        );

        try {
            manager::process_translation($postid, $this->forum->id, 'fr');
            $this->fail('Expected exception was not thrown');
        } catch (\moodle_exception $e) {
            $this->assertStringContainsString('errorapi', $e->errorcode);
        }

        $row = $DB->get_record('local_forumtranslation_cache', ['postid' => $postid, 'targetlang' => 'fr']);
        $this->assertSame(manager::STATUS_FAILED, (int) $row->status);
        $this->assertSame(1, (int) $row->failcount);
    }
}
