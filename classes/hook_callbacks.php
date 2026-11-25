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

use local_forumtranslation\local\languages;

/**
 * Hook callbacks injecting the translation UI on forum pages.
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {
    /** @var string[] Forum pages that show posts: discussion list and single discussion. */
    const FORUM_PAGETYPES = ['mod-forum-view', 'mod-forum-discuss'];

    /**
     * Inject the AMD module on forum view/discussion pages when the
     * forum has automatic translation enabled and the user holds the
     * viewtranslation capability (US-006b, US-006c, US-008, US-011).
     *
     * Other pages of the forum module (settings form, post form, reports)
     * get no UI: the info dialog would otherwise cover the settings form.
     *
     * @param \core\hook\output\before_footer_html_generation $hook The hook.
     * @return void
     */
    public static function before_footer_html_generation(
        \core\hook\output\before_footer_html_generation $hook
    ): void {
        global $PAGE, $USER;

        if (!$PAGE->cm || $PAGE->cm->modname !== 'forum' || !in_array($PAGE->pagetype, self::FORUM_PAGETYPES, true)) {
            return;
        }
        $forumid = (int) $PAGE->cm->instance;
        if (!manager::is_forum_enabled($forumid)) {
            return;
        }
        if (!has_capability('local/forumtranslation:viewtranslation', $PAGE->cm->context)) {
            return;
        }

        $targetlang = get_user_preferences(manager::PREF_TARGETLANG, '');
        $dialogseen = (bool) get_user_preferences(manager::PREF_DIALOGSEEN . $forumid, false);

        // Alphabetical in the language of the interface, like Moodle's own language menu.
        $names = [];
        foreach (manager::get_allowed_languages() as $code) {
            $names[$code] = languages::get_name($code);
        }
        \core_collator::asort($names);
        $languages = [];
        foreach ($names as $code => $name) {
            $languages[] = ['code' => (string) $code, 'name' => $name, 'rtl' => languages::is_rtl((string) $code)];
        }

        $PAGE->requires->js_call_amd('local_forumtranslation/forum_ui', 'init', [[
            'forumid' => $forumid,
            'cmid' => $PAGE->cm->id,
            'targetlang' => $targetlang,
            'dialogseen' => $dialogseen,
            'showhint' => (bool) get_config('local_forumtranslation', 'showhint'),
            'canconfigure' => has_capability('local/forumtranslation:configureforum', $PAGE->cm->context),
            'languages' => $languages,
            'subjects' => manager::translates_subjects(),
        ]]);
    }
}
