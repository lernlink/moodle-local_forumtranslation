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

use local_forumtranslation\task\translate_post;
use local_forumtranslation\tests\fixtures\fake_translator;
use local_forumtranslation\translator\factory;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixtures/fake_translator.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\local_forumtranslation\manager::class)]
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
        // Subjects have their own tests; the others look at the message pipeline only.
        set_config('translatesubjects', 0, 'local_forumtranslation');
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

    /**
     * Create a private reply to a post.
     *
     * @param int $parentid Parent post id.
     * @return int The private reply post id.
     */
    private function create_private_reply(int $parentid): int {
        global $DB;
        $parent = $DB->get_record('forum_posts', ['id' => $parentid]);
        $teacher = $this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher');
        $reply = $this->forumgenerator->create_post((object) [
            'discussion' => $parent->discussion,
            'parent' => $parent->id,
            'userid' => $teacher->id,
            'privatereplyto' => $parent->userid,
        ]);
        return (int) $reply->id;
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
            'timecreated' => time(),
            'timemodified' => time(),
        ]);
        $this->assertSame([$post2], manager::get_untranslated_posts($this->forum->id, 'fr', 10));

        // A cache row for a different language does not exclude the post.
        $this->assertEqualsCanonicalizing([$post1, $post2], manager::get_untranslated_posts($this->forum->id, 'es', 10));
    }

    public function test_get_untranslated_posts_skips_deleted_posts_only(): void {
        global $DB;
        $firstpost = $this->create_post('Erster Beitrag');
        $deleted = $this->create_post('Gelöscht');
        $DB->set_field('forum_posts', 'deleted', 1, ['id' => $deleted]);
        $privatereply = $this->create_private_reply($firstpost);

        // Private replies are part of the backlog like any other post.
        $this->assertEqualsCanonicalizing([$firstpost, $privatereply], manager::get_untranslated_posts($this->forum->id, 'es', 10));
    }

    public function test_get_untranslated_posts_honours_the_backlog_limit_newest_first(): void {
        global $DB;
        $posts = [];
        foreach (['eins', 'zwei', 'drei', 'vier'] as $i => $message) {
            $posts[] = $postid = $this->create_post($message);
            // Distinct creation times, oldest first.
            $DB->set_field('forum_posts', 'created', 1000000 + $i * 60, ['id' => $postid]);
        }

        set_config('backlogmaxposts', 2, 'local_forumtranslation');
        $this->assertSame([$posts[3], $posts[2]], manager::get_untranslated_posts($this->forum->id, 'fr', 10));
        // The batch limit applies within the window.
        $this->assertSame([$posts[3]], manager::get_untranslated_posts($this->forum->id, 'fr', 1));

        set_config('backlogmaxposts', 0, 'local_forumtranslation');
        $all = manager::get_untranslated_posts($this->forum->id, 'fr', 10);
        $this->assertSame([$posts[3], $posts[2], $posts[1], $posts[0]], $all);
    }

    public function test_process_translation_records_sent_characters(): void {
        global $DB;
        $postid = $this->create_post('<p>Guten Morgen zusammen</p>');
        factory::phpunit_set_translator(new fake_translator('de'));

        manager::process_translation($postid, $this->forum->id, 'fr');

        $row = $DB->get_record('local_forumtranslation_cache', ['postid' => $postid, 'targetlang' => 'fr']);
        $this->assertSame(\core_text::strlen('<p>Guten Morgen zusammen</p>'), (int) $row->chars);
    }

    public function test_private_replies_are_queued_for_all_active_languages(): void {
        $firstpost = $this->create_post();
        $privatereply = $this->create_private_reply($firstpost);
        foreach (['fr', 'es'] as $lang) {
            $reader = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
            set_user_preference(manager::PREF_TARGETLANG, $lang, $reader->id);
        }
        manager::purge_active_languages($this->forum->id);

        manager::queue_post_translations($privatereply, $this->forum->id);

        $langs = array_map(
            fn($task) => $task->get_custom_data()->targetlang,
            \core\task\manager::get_adhoc_tasks(translate_post::class)
        );
        $this->assertEqualsCanonicalizing(['fr', 'es'], array_values($langs));
    }

    public function test_process_translation_translates_private_replies(): void {
        global $DB;
        $privatereply = $this->create_private_reply($this->create_post());
        $fake = new fake_translator('de');
        factory::phpunit_set_translator($fake);

        manager::process_translation($privatereply, $this->forum->id, 'es');

        $this->assertCount(1, $fake->calls);
        $status = $DB->get_field('local_forumtranslation_cache', 'status', ['postid' => $privatereply, 'targetlang' => 'es']);
        $this->assertSame(manager::STATUS_DONE, (int) $status);
    }

    public function test_delete_orphaned_data(): void {
        global $DB;
        $kept = $this->create_post();
        $deleted = $this->create_post();
        $DB->set_field('forum_posts', 'deleted', 1, ['id' => $deleted]);
        foreach ([$kept, $deleted, 999999] as $postid) {
            $DB->insert_record('local_forumtranslation_cache', (object) [
                'postid' => $postid,
                'targetlang' => 'fr',
                'status' => manager::STATUS_DONE,
                'timecreated' => time(),
                'timemodified' => time(),
            ]);
        }
        manager::set_forum_enabled($this->forum->id, true);
        manager::set_forum_enabled(999999, true);

        manager::delete_orphaned_data();

        $remaining = $DB->get_fieldset_select('local_forumtranslation_cache', 'postid', '1 = 1');
        $this->assertSame([$kept], array_map('intval', $remaining));
        $this->assertTrue($DB->record_exists('local_forumtranslation_forum', ['forumid' => $this->forum->id]));
        $this->assertFalse($DB->record_exists('local_forumtranslation_forum', ['forumid' => 999999]));
    }

    public function test_retry_translation_only_for_failed_rows(): void {
        global $DB;
        $postid = $this->create_post();
        $cacheid = $DB->insert_record('local_forumtranslation_cache', (object) [
            'postid' => $postid,
            'targetlang' => 'fr',
            'status' => manager::STATUS_FAILED,
            'timecreated' => time(),
            'timemodified' => time(),
        ]);

        $this->assertTrue(manager::retry_translation($postid, $this->forum->id, 'fr'));
        $row = $DB->get_record('local_forumtranslation_cache', ['id' => $cacheid]);
        $this->assertSame(manager::STATUS_PENDING, (int) $row->status);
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
            'timecreated' => time(),
            'timemodified' => time(),
        ]);

        manager::invalidate_post($postid, $this->forum->id);

        // Old DONE row is gone and a task for the active language is queued; the task writes the new row.
        $this->assertFalse($DB->record_exists('local_forumtranslation_cache', ['postid' => $postid]));
        $tasks = \core\task\manager::get_adhoc_tasks(translate_post::class);
        $this->assertCount(1, $tasks);
        $this->assertSame('fr', reset($tasks)->get_custom_data()->targetlang);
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

    public function test_process_translation_marks_notneeded_for_regional_variant_of_source(): void {
        global $DB;
        $postid = $this->create_post('Hello there');
        // DeepL reports the detected source language without a region ('en'); the target is 'en-us'.
        $fake = new fake_translator('en');
        factory::phpunit_set_translator($fake);

        manager::process_translation($postid, $this->forum->id, 'en-us');

        $row = $DB->get_record('local_forumtranslation_cache', ['postid' => $postid, 'targetlang' => 'en-us']);
        $this->assertSame(manager::STATUS_NOTNEEDED, (int) $row->status);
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
    }

    public function test_process_translation_skips_unchanged_content(): void {
        global $DB;
        $postid = $this->create_post('Guten Morgen');
        $fake = new fake_translator('de');
        factory::phpunit_set_translator($fake);

        manager::process_translation($postid, $this->forum->id, 'fr');
        manager::process_translation($postid, $this->forum->id, 'fr');
        $this->assertCount(1, $fake->calls, 'Unchanged content must not be sent to the backend again');

        $DB->set_field('forum_posts', 'message', 'Guten Abend', ['id' => $postid]);
        manager::process_translation($postid, $this->forum->id, 'fr');

        $this->assertCount(2, $fake->calls);
        $translation = $DB->get_field('local_forumtranslation_cache', 'translation', ['postid' => $postid, 'targetlang' => 'fr']);
        $this->assertStringContainsString('Guten Abend', $translation);
    }

    public function test_duplicate_tasks_after_edit_call_the_backend_once(): void {
        global $DB;
        $postid = $this->create_post('Erste Fassung');
        manager::set_forum_enabled($this->forum->id, true);
        $student = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        set_user_preference(manager::PREF_TARGETLANG, 'fr', $student->id);
        manager::purge_active_languages($this->forum->id);
        $fake = new fake_translator('de');
        factory::phpunit_set_translator($fake);

        // A task queued for the first version is still waiting when the post is edited.
        manager::queue_post_translations($postid, $this->forum->id);
        $DB->set_field('forum_posts', 'message', 'Zweite Fassung', ['id' => $postid]);
        manager::invalidate_post($postid, $this->forum->id);
        $this->assertCount(2, \core\task\manager::get_adhoc_tasks(translate_post::class));

        $this->runAdhocTasks(translate_post::class);

        $this->assertCount(1, $fake->calls);
        $this->assertStringContainsString('Zweite Fassung', $fake->calls[0]['html']);
    }

    public function test_retry_failed_translations_requeues_every_failed_row(): void {
        global $DB;
        $post1 = $this->create_post();
        $post2 = $this->create_post();
        $now = time();
        $rows = [
            [$post1, 'en', manager::STATUS_FAILED, ''],
            [$post1, 'fr', manager::STATUS_FAILED, ''],
            [$post2, 'en', manager::STATUS_DONE, '<p>Hello</p>'],
        ];
        foreach ($rows as [$postid, $lang, $status, $translation]) {
            $DB->insert_record('local_forumtranslation_cache', (object) [
                'postid' => $postid,
                'sourcelang' => 'de',
                'targetlang' => $lang,
                'translation' => $translation,
                'service' => 'deepl',
                'status' => $status,
                'timecreated' => $now,
                'timemodified' => $now,
            ]);
        }

        $this->assertSame(2, manager::retry_failed_translations());

        $this->assertSame(0, $DB->count_records('local_forumtranslation_cache', ['status' => manager::STATUS_FAILED]));
        $this->assertSame(2, $DB->count_records('local_forumtranslation_cache', ['status' => manager::STATUS_PENDING]));
        $this->assertSame(
            manager::STATUS_DONE,
            (int) $DB->get_field('local_forumtranslation_cache', 'status', ['postid' => $post2, 'targetlang' => 'en'])
        );
        $this->assertCount(2, \core\task\manager::get_adhoc_tasks(translate_post::class));
        // Nothing left to retry.
        $this->assertSame(0, manager::retry_failed_translations());
    }

    public function test_queue_post_translations_inside_a_transaction(): void {
        global $DB;
        $postid = $this->create_post();
        $student = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        set_user_preference(manager::PREF_TARGETLANG, 'fr', $student->id);
        manager::purge_active_languages($this->forum->id);

        // Observers run inside mod_forum's request, possibly within its transaction.
        $transaction = $DB->start_delegated_transaction();
        manager::queue_post_translations($postid, $this->forum->id);
        $transaction->allow_commit();

        // Only the task is queued; no cache row is written that could conflict with another request.
        $this->assertFalse($DB->record_exists('local_forumtranslation_cache', ['postid' => $postid]));
        $this->assertCount(1, \core\task\manager::get_adhoc_tasks(translate_post::class));
    }

    public function test_post_translated_event_only_when_logging_is_enabled(): void {
        global $DB;
        $postid = $this->create_post('Guten Morgen');
        factory::phpunit_set_translator(new fake_translator('de'));

        $sink = $this->redirectEvents();
        manager::process_translation($postid, $this->forum->id, 'fr');
        $this->assertEmpty(array_filter($sink->get_events(), fn($e) => $e instanceof event\post_translated));

        set_config('enablelogging', 1, 'local_forumtranslation');
        $DB->set_field('forum_posts', 'message', 'Guten Abend', ['id' => $postid]);
        $sink->clear();
        manager::process_translation($postid, $this->forum->id, 'fr');

        $events = array_values(array_filter($sink->get_events(), fn($e) => $e instanceof event\post_translated));
        $this->assertCount(1, $events);
        $this->assertSame($postid, (int) $events[0]->objectid);
        $this->assertSame((int) $DB->get_field('forum_posts', 'userid', ['id' => $postid]), (int) $events[0]->relateduserid);
        $this->assertSame(['de', 'fr', 'fake'], [
            $events[0]->other['sourcelang'], $events[0]->other['targetlang'], $events[0]->other['service'],
        ]);
    }

    public function test_translation_failed_event(): void {
        $postid = $this->create_post();
        set_config('enablelogging', 1, 'local_forumtranslation');
        factory::phpunit_set_translator(
            new fake_translator('de', new \moodle_exception('errordeeplhttp', 'local_forumtranslation', '', 503))
        );

        $sink = $this->redirectEvents();
        try {
            manager::process_translation($postid, $this->forum->id, 'fr');
            $this->fail('The backend error must be rethrown');
        } catch (\moodle_exception $e) {
            // Expected, the task would retry.
            $this->assertSame('errordeeplhttp', $e->errorcode);
        }

        $events = array_values(array_filter($sink->get_events(), fn($e) => $e instanceof event\translation_failed));
        $this->assertCount(1, $events);
        $this->assertSame('errordeeplhttp', $events[0]->other['errorcode']);
    }

    public function test_split_subject(): void {
        $cases = [
            'Water strategy' => ['', 'Water strategy'],
            'Re: Water strategy' => ['Re: ', 'Water strategy'],
            'Re: RE: Water strategy' => ['Re: RE: ', 'Water strategy'],
            'AW: Wasserstrategie' => ['AW: ', 'Wasserstrategie'],
            // A prefix without a title and words that merely start with "re" stay whole.
            'Re:' => ['', 'Re:'],
            'Recursos útiles' => ['', 'Recursos útiles'],
        ];
        foreach ($cases as $subject => $expected) {
            $this->assertSame($expected, manager::split_subject($subject), $subject);
        }
    }

    /**
     * Cache row of a post in a target language.
     *
     * @param int    $postid     Forum post id.
     * @param string $targetlang Target language code.
     * @return \stdClass The row.
     */
    private function cache_row(int $postid, string $targetlang): \stdClass {
        global $DB;
        return $DB->get_record('local_forumtranslation_cache', ['postid' => $postid, 'targetlang' => $targetlang], '*', MUST_EXIST);
    }

    public function test_process_translation_translates_the_subject_of_a_first_post(): void {
        global $DB;
        set_config('translatesubjects', 1, 'local_forumtranslation');
        $postid = $this->create_post('Guten Morgen');
        $DB->set_field('forum_posts', 'subject', 'Fragen & Antworten', ['id' => $postid]);
        $fake = new fake_translator('de');
        factory::phpunit_set_translator($fake);

        manager::process_translation($postid, $this->forum->id, 'fr');

        $row = $this->cache_row($postid, 'fr');
        $this->assertSame(manager::STATUS_DONE, (int) $row->status);
        // The subject goes to the backend as HTML and comes back as plain text.
        $this->assertCount(2, $fake->calls);
        $this->assertSame('Fragen &amp; Antworten', $fake->calls[1]['html']);
        $this->assertSame('[fr] Fragen & Antworten', $row->subject);
        $this->assertSame(sha1('Fragen & Antworten'), $row->subjecthash);
        $this->assertSame(
            \core_text::strlen($fake->calls[0]['html']) + \core_text::strlen($fake->calls[1]['html']),
            (int) $row->chars
        );

        // Nothing changed: neither message nor subject is sent again.
        manager::process_translation($postid, $this->forum->id, 'fr');
        $this->assertCount(2, $fake->calls);
    }

    public function test_replies_reuse_the_translated_title_of_their_discussion(): void {
        global $DB;
        set_config('translatesubjects', 1, 'local_forumtranslation');
        $postid = $this->create_post('Guten Morgen');
        $post = $DB->get_record('forum_posts', ['id' => $postid]);
        $reply = $this->forumgenerator->create_post((object) [
            'discussion' => $post->discussion,
            'parent' => $post->id,
            'userid' => $post->userid,
            'subject' => 'Re: ' . $post->subject,
        ]);
        $fake = new fake_translator('de');
        factory::phpunit_set_translator($fake);

        manager::process_translation($postid, $this->forum->id, 'fr');
        manager::process_translation((int) $reply->id, $this->forum->id, 'fr');

        // Message and subject of the first post, but only the message of the reply.
        $this->assertCount(3, $fake->calls);
        $this->assertSame($this->cache_row($postid, 'fr')->subject, $this->cache_row((int) $reply->id, 'fr')->subject);
        $this->assertSame(sha1($post->subject), $this->cache_row((int) $reply->id, 'fr')->subjecthash);
    }

    public function test_subject_is_handled_even_if_the_message_needs_no_translation(): void {
        global $DB;
        set_config('translatesubjects', 1, 'local_forumtranslation');
        $postid = $this->create_post('Good morning');
        $post = $DB->get_record('forum_posts', ['id' => $postid]);
        $reply = $this->forumgenerator->create_post((object) [
            'discussion' => $post->discussion,
            'parent' => $post->id,
            'userid' => $post->userid,
            'subject' => 'Re: ' . $post->subject,
        ]);
        // The backend reports the target language as source: neither message nor subject changes.
        $fake = new fake_translator('en');
        factory::phpunit_set_translator($fake);

        manager::process_translation($postid, $this->forum->id, 'en');
        manager::process_translation((int) $reply->id, $this->forum->id, 'en');

        $row = $this->cache_row($postid, 'en');
        $this->assertSame(manager::STATUS_NOTNEEDED, (int) $row->status);
        $this->assertNull($row->subject);
        $this->assertSame(sha1($post->subject), $row->subjecthash);
        // Message and subject of the first post; the reply reuses the subject decision.
        $this->assertCount(3, $fake->calls);
        $this->assertSame(sha1($post->subject), $this->cache_row((int) $reply->id, 'en')->subjecthash);
    }

    public function test_failing_subject_translation_keeps_the_translated_message(): void {
        set_config('translatesubjects', 1, 'local_forumtranslation');
        $postid = $this->create_post('Guten Morgen');
        $fake = new fake_translator('de', new \RuntimeException('service unreachable'), 2);
        factory::phpunit_set_translator($fake);

        $this->expectOutputRegex('/subject of post \d+ -> fr failed: service unreachable/');
        manager::process_translation($postid, $this->forum->id, 'fr');

        $row = $this->cache_row($postid, 'fr');
        $this->assertSame(manager::STATUS_DONE, (int) $row->status);
        $this->assertStringContainsString('[fr]', $row->translation);
        $this->assertNull($row->subject);
        $this->assertSame(manager::SUBJECT_FAILED, $row->subjecthash);

        // A failed subject is not tried again when the post is viewed, only after "retry all failed".
        $this->assertSame([], manager::queue_viewed_posts((int) $this->forum->id, 'fr', [$postid]));
        manager::retry_failed_translations();
        $this->assertNull($this->cache_row($postid, 'fr')->subjecthash);
    }

    public function test_translations_made_before_subjects_get_their_subject_on_demand(): void {
        global $DB;
        $postid = $this->create_post('Guten Morgen');
        manager::set_forum_enabled((int) $this->forum->id, true);
        $fake = new fake_translator('de');
        factory::phpunit_set_translator($fake);
        // Translated while subjects were switched off, as before the upgrade.
        manager::process_translation($postid, $this->forum->id, 'fr');
        $this->assertNull($this->cache_row($postid, 'fr')->subjecthash);
        $translation = $this->cache_row($postid, 'fr')->translation;
        $this->assertSame([], manager::queue_viewed_posts((int) $this->forum->id, 'fr', [$postid]));

        set_config('translatesubjects', 1, 'local_forumtranslation');
        $this->assertSame([$postid], manager::queue_viewed_posts((int) $this->forum->id, 'fr', [$postid]));
        $this->assertCount(1, \core\task\manager::get_adhoc_tasks(translate_post::class));
        manager::process_translation($postid, $this->forum->id, 'fr');

        // Only the subject was sent; the message translation is untouched.
        $this->assertCount(2, $fake->calls);
        $subject = $DB->get_field('forum_posts', 'subject', ['id' => $postid]);
        $this->assertSame(s($subject), $fake->calls[1]['html']);
        $row = $this->cache_row($postid, 'fr');
        $this->assertSame('[fr] ' . $subject, $row->subject);
        $this->assertSame($translation, $row->translation);
        $this->assertSame([], manager::queue_viewed_posts((int) $this->forum->id, 'fr', [$postid]));
    }
}
