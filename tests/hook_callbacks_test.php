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

/**
 * Tests on which pages the translation UI is injected.
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_forumtranslation\hook_callbacks
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_forumtranslation\hook_callbacks::class)]
final class hook_callbacks_test extends \advanced_testcase {
    /**
     * Run the footer hook on a fresh page of an enabled forum and report whether the UI was added.
     *
     * @param string $pagetype Page type to simulate.
     * @return bool True if the forum_ui AMD module was requested.
     */
    private function ui_injected_on(string $pagetype): bool {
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
        return str_contains(implode("\n", $amdcode), 'local_forumtranslation/forum_ui');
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
