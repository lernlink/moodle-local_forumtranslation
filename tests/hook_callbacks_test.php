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

#[\PHPUnit\Framework\Attributes\CoversClass(\local_forumtranslation\hook_callbacks::class)]
/**
 * Tests on which pages the translation UI is injected.
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_forumtranslation\hook_callbacks
 */
final class hook_callbacks_test extends \advanced_testcase {
    /**
     * Run the footer hook on a fresh page of an enabled forum and report whether the UI was added.
     *
     * @param string $pagetype Page type to simulate.
     * @return bool True if the forum_ui AMD module was requested.
     */
    private function ui_injected_on(string $pagetype): bool {
        return str_contains($this->amd_code_on($pagetype), 'local_forumtranslation/forum_ui');
    }

    /**
     * Run the footer hook on a fresh page of an enabled forum and return the requested AMD calls.
     *
     * @param string $pagetype Page type to simulate.
     * @return string The JavaScript the page would run.
     */
    private function amd_code_on(string $pagetype): string {
        global $PAGE;
        $course = $this->getDataGenerator()->create_course();
        $forum = $this->getDataGenerator()->create_module('forum', ['course' => $course->id]);
        $this->setUser($this->getDataGenerator()->create_and_enrol($course, 'student'));
        manager::set_forum_enabled((int) $forum->id, true);

        $PAGE = new \moodle_page();
        $PAGE->set_cm(get_fast_modinfo($course)->get_cm($forum->cmid), $course);
        $PAGE->set_pagetype($pagetype);

        hook_callbacks::before_footer_html_generation(
            new \core\hook\output\before_footer_html_generation($PAGE->get_renderer('core'))
        );

        $amdcode = (new \ReflectionProperty($PAGE->requires, 'amdjscode'))->getValue($PAGE->requires);
        return implode("\n", $amdcode);
    }

    public function test_languages_are_sorted_by_name_and_flag_right_to_left_scripts(): void {
        $this->resetAfterTest();
        set_config('languages', 'fr,ar,de,en', 'local_forumtranslation');

        $code = $this->amd_code_on('mod-forum-view');

        $positions = array_map(fn(string $lang): int|false => strpos($code, '"code":"' . $lang . '"'), ['ar', 'en', 'fr', 'de']);
        $this->assertNotContains(false, $positions);
        $sorted = $positions;
        sort($sorted);
        // English interface: Arabic, English, French, German.
        $this->assertSame($sorted, $positions);
        $this->assertStringContainsString('"code":"ar","name":"Arabic","rtl":true', $code);
        $this->assertStringContainsString('"code":"de","name":"German","rtl":false', $code);
    }

    public function test_ui_is_injected_on_discussion_pages(): void {
        $this->resetAfterTest();
        $this->assertTrue($this->ui_injected_on('mod-forum-view'));
        $this->assertTrue($this->ui_injected_on('mod-forum-discuss'));
    }

    public function test_ui_is_not_injected_on_the_forum_settings_form(): void {
        $this->resetAfterTest();
        // The info dialog would cover the form (found by Behat).
        $this->assertFalse($this->ui_injected_on('course-modedit'));
    }
}
