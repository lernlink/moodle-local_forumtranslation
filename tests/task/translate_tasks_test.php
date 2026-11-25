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

namespace local_forumtranslation\task;

use local_forumtranslation\manager;
use local_forumtranslation\tests\fixtures\fake_translator;
use local_forumtranslation\translator\config_exception;
use local_forumtranslation\translator\factory;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/fake_translator.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\local_forumtranslation\task\translate_post::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_forumtranslation\task\translate_forum_backlog::class)]
/**
 * Tests for the translation ad-hoc tasks: retry policy and backlog batching.
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_forumtranslation\task\translate_post
 * @covers     \local_forumtranslation\task\translate_forum_backlog
 */
final class translate_tasks_test extends \advanced_testcase {
    /** @var \stdClass Test course. */
    private \stdClass $course;

    /** @var \stdClass Forum activity instance. */
    private \stdClass $forum;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        set_config('enablelogging', 0, 'local_forumtranslation');
        set_config('translatesubjects', 0, 'local_forumtranslation');
        $this->course = $this->getDataGenerator()->create_course();
        $this->forum = $this->getDataGenerator()->create_module('forum', ['course' => $this->course->id]);
        manager::set_forum_enabled((int) $this->forum->id, true);
    }

    protected function tearDown(): void {
        factory::phpunit_set_translator(null);
        parent::tearDown();
    }

    /**
     * Create a discussion and return its first post id.
     *
     * @return int First post id.
     */
    private function create_post(): int {
        $author = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $discussion = $this->getDataGenerator()->get_plugin_generator('mod_forum')->create_discussion((object) [
            'course' => $this->course->id,
            'forum' => $this->forum->id,
            'userid' => $author->id,
        ]);
        return (int) $discussion->firstpost;
    }

    /**
     * A translate_post task for a post into French.
     *
     * @param int $postid Forum post id.
     * @return translate_post The task.
     */
    private function post_task(int $postid): translate_post {
        $task = new translate_post();
        // Same types as the manager uses, so Moodle recognises identical tasks.
        $task->set_custom_data(['postid' => $postid, 'forumid' => (int) $this->forum->id, 'targetlang' => 'fr']);
        return $task;
    }

    /**
     * Cache status of a post's French translation.
     *
     * @param int $postid Forum post id.
     * @return int|null Status, null if there is no row.
     */
    private function translation_status(int $postid): ?int {
        global $DB;
        $status = $DB->get_field('local_forumtranslation_cache', 'status', ['postid' => $postid, 'targetlang' => 'fr']);
        return $status === false ? null : (int) $status;
    }

    public function test_translate_post_does_not_retry_configuration_errors(): void {
        $postid = $this->create_post();
        factory::phpunit_set_translator(
            new fake_translator('de', new config_exception('errordeeplauth', 'local_forumtranslation'))
        );

        $this->expectOutputRegex('/configuration error/');
        // No exception: Moodle must not retry the task.
        $this->post_task($postid)->execute();

        $this->assertSame(manager::STATUS_FAILED, $this->translation_status($postid));
    }

    public function test_translate_post_rethrows_transient_errors_for_retry(): void {
        $postid = $this->create_post();
        factory::phpunit_set_translator(
            new fake_translator('de', new \moodle_exception('errordeeplhttp', 'local_forumtranslation', '', 503))
        );

        try {
            $this->post_task($postid)->execute();
            $this->fail('Transient errors must be rethrown so Moodle retries the task');
        } catch (\moodle_exception $e) {
            $this->assertSame('errordeeplhttp', $e->errorcode);
        }
        $this->assertSame(manager::STATUS_FAILED, $this->translation_status($postid));
    }

    public function test_translate_post_passes_forum_context_and_post_author(): void {
        global $DB;
        $postid = $this->create_post();
        $fake = new fake_translator('de');
        factory::phpunit_set_translator($fake);

        $this->post_task($postid)->execute();

        $this->assertSame(\context_module::instance($this->forum->cmid)->id, $fake->calls[0]['contextid']);
        $this->assertSame((int) $DB->get_field('forum_posts', 'userid', ['id' => $postid]), $fake->calls[0]['userid']);
    }

    public function test_backlog_stops_on_configuration_error(): void {
        $this->create_post();
        $this->create_post();
        $fake = new fake_translator('de', new config_exception('errordeeplquota', 'local_forumtranslation'));
        factory::phpunit_set_translator($fake);

        $task = new translate_forum_backlog();
        $task->set_custom_data(['forumid' => $this->forum->id, 'targetlang' => 'fr']);
        $this->expectOutputRegex('/configuration error/');
        $task->execute();

        // The first failure stops the batch: no request for the second post, no follow-up task.
        $this->assertCount(1, $fake->calls);
        $this->assertCount(0, \core\task\manager::get_adhoc_tasks(translate_forum_backlog::class));
    }

    public function test_backlog_continues_after_a_transient_failure_of_one_post(): void {
        $post1 = $this->create_post();
        $post2 = $this->create_post();
        $fake = new fake_translator('de', new \RuntimeException('service unreachable'));
        factory::phpunit_set_translator($fake);

        $task = new translate_forum_backlog();
        $task->set_custom_data(['forumid' => $this->forum->id, 'targetlang' => 'fr']);
        $this->expectOutputRegex('/failed: service unreachable/');
        $task->execute();

        // Both posts were attempted and both are marked as failed, not only the first one.
        $this->assertCount(2, $fake->calls);
        $this->assertSame(manager::STATUS_FAILED, $this->translation_status($post1));
        $this->assertSame(manager::STATUS_FAILED, $this->translation_status($post2));
    }

    public function test_backlog_requeues_itself_until_all_posts_are_translated(): void {
        $postids = [$this->create_post(), $this->create_post(), $this->create_post()];
        set_config('batchsize', 1, 'local_forumtranslation');
        factory::phpunit_set_translator(new fake_translator('de'));

        manager::queue_forum_backlog((int) $this->forum->id, 'fr');
        $this->runAdhocTasks(translate_forum_backlog::class);

        // The running task is still in the queue table while it queues its next batch;
        // the follow-up must not be mistaken for a duplicate of it.
        $this->assertCount(1, \core\task\manager::get_adhoc_tasks(translate_forum_backlog::class));

        // Run the follow-up tasks as cron would, one batch per run.
        for ($run = 0; $run < 5 && \core\task\manager::get_adhoc_tasks(translate_forum_backlog::class); $run++) {
            $this->runAdhocTasks(translate_forum_backlog::class);
        }
        foreach ($postids as $postid) {
            $this->assertSame(manager::STATUS_DONE, $this->translation_status($postid));
        }
    }

    public function test_manual_retry_reschedules_a_waiting_task_instead_of_duplicating_it(): void {
        global $DB;
        $postid = $this->create_post();
        $DB->insert_record('local_forumtranslation_cache', (object) [
            'postid' => $postid,
            'targetlang' => 'fr',
            'status' => manager::STATUS_FAILED,
            'timecreated' => time(),
            'timemodified' => time(),
        ]);
        // The automatic retry of the failed task is waiting for its back-off.
        $waiting = $this->post_task($postid);
        $waiting->set_next_run_time(time() + HOURSECS);
        \core\task\manager::queue_adhoc_task($waiting);

        $this->assertTrue(manager::retry_translation($postid, (int) $this->forum->id, 'fr'));

        $tasks = \core\task\manager::get_adhoc_tasks(translate_post::class);
        $this->assertCount(1, $tasks);
        $this->assertLessThanOrEqual(time(), reset($tasks)->get_next_run_time());
    }
}
