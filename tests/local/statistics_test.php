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

namespace local_forumtranslation\local;

use local_forumtranslation\manager;

#[\PHPUnit\Framework\Attributes\CoversClass(\local_forumtranslation\local\statistics::class)]
/**
 * Tests for the translation report figures.
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_forumtranslation\local\statistics
 */
final class statistics_test extends \advanced_testcase {
    /** @var \stdClass Forum activity instance. */
    private \stdClass $forum;

    /** @var int[] Three post ids. */
    private array $posts;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $this->forum = $this->getDataGenerator()->create_module('forum', ['course' => $course->id]);
        $author = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_forum');
        foreach (['Erster Beitrag', 'Zweiter Beitrag', 'Dritter Beitrag'] as $name) {
            $this->posts[] = (int) $generator->create_discussion((object) [
                'course' => $course->id, 'forum' => $this->forum->id, 'userid' => $author->id, 'name' => $name,
            ])->firstpost;
        }
    }

    /**
     * Insert a cache row.
     *
     * @param int    $postid       Forum post id.
     * @param string $targetlang   Target language.
     * @param int    $status       Status constant.
     * @param int    $chars        Characters sent.
     * @param int    $timemodified Time of the row.
     * @return void
     */
    private function row(int $postid, string $targetlang, int $status, int $chars, int $timemodified): void {
        global $DB;
        $DB->insert_record('local_forumtranslation_cache', (object) [
            'postid' => $postid, 'targetlang' => $targetlang, 'status' => $status, 'chars' => $chars,
            'translation' => $status === manager::STATUS_DONE ? '<p>x</p>' : null,
            'timecreated' => $timemodified, 'timemodified' => $timemodified,
        ]);
    }

    public function test_summary_counts_statuses_and_billed_characters_per_period(): void {
        $now = time();
        $this->row($this->posts[0], 'en', manager::STATUS_DONE, 100, $now);
        $this->row($this->posts[1], 'en', manager::STATUS_NOTNEEDED, 50, $now);
        $this->row($this->posts[2], 'en', manager::STATUS_FAILED, 0, $now);
        $this->row($this->posts[0], 'fr', manager::STATUS_DONE, 30, $now - 40 * DAYSECS);

        $this->assertSame(['done' => 2, 'failed' => 1, 'notneeded' => 1, 'chars' => 180], statistics::get_summary(0));
        $last30days = statistics::get_summary($now - 30 * DAYSECS);
        $this->assertSame(['done' => 1, 'failed' => 1, 'notneeded' => 1, 'chars' => 150], $last30days);
        $this->assertSame(['done' => 0, 'failed' => 0, 'notneeded' => 0, 'chars' => 0], statistics::get_summary($now + 1));
    }

    public function test_by_language(): void {
        $now = time();
        $this->row($this->posts[0], 'en', manager::STATUS_DONE, 100, $now);
        $this->row($this->posts[1], 'en', manager::STATUS_FAILED, 0, $now);
        $this->row($this->posts[0], 'fr', manager::STATUS_NOTNEEDED, 40, $now);

        $this->assertSame([
            'en' => ['done' => 1, 'failed' => 1, 'chars' => 100],
            'fr' => ['done' => 0, 'failed' => 0, 'chars' => 40],
        ], statistics::get_by_language());
    }

    public function test_recent_failures_link_data_newest_first(): void {
        $now = time();
        $this->row($this->posts[0], 'en', manager::STATUS_FAILED, 0, $now - 100);
        $this->row($this->posts[1], 'en', manager::STATUS_FAILED, 0, $now);
        $this->row($this->posts[2], 'en', manager::STATUS_DONE, 10, $now);

        $failures = array_values(statistics::get_recent_failures(10));

        $this->assertCount(2, $failures);
        $this->assertSame('Zweiter Beitrag', $failures[0]->subject);
        $this->assertSame($this->posts[1], (int) $failures[0]->postid);
        $this->assertSame($this->forum->name, $failures[0]->forumname);
        $this->assertSame('Erster Beitrag', $failures[1]->subject);
        $this->assertCount(1, statistics::get_recent_failures(1));
    }

    public function test_count_queued_tasks(): void {
        $this->assertSame(0, statistics::count_queued_tasks());
        manager::queue_forum_backlog((int) $this->forum->id, 'en');
        $this->assertSame(1, statistics::count_queued_tasks());
    }

    public function test_deepl_usage_is_only_fetched_for_the_deepl_service(): void {
        set_config('service', 'coreai', 'local_forumtranslation');
        $this->assertNull(statistics::get_deepl_usage());

        // DeepL without a key: unavailable, and the result is cached as such.
        set_config('service', 'deepl', 'local_forumtranslation');
        set_config('deeplapikey', '', 'local_forumtranslation');
        $this->assertNull(statistics::get_deepl_usage());
        $this->assertSame(['unavailable' => true], \cache::make('local_forumtranslation', 'deeplusage')->get('usage'));
    }
}
