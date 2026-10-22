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

/**
 * Library callbacks for local_forumtranslation.
 *
 * Adds the "Automatic translation" section to the forum module settings
 * form (US-005) and persists the per-forum setting.
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Extend the course module form with the automatic translation section.
 *
 * Only applies to mod_forum instances and users holding the
 * local/forumtranslation:configureforum capability (AK-005.6).
 *
 * @param moodleform_mod $formwrapper The module form wrapper.
 * @param MoodleQuickForm $mform      The form being built.
 * @return void
 */
function local_forumtranslation_coursemodule_standard_elements($formwrapper, $mform): void {
    if ($formwrapper->get_current()->modulename !== 'forum') {
        return;
    }
    $context = $formwrapper->get_context();
    if (!has_capability('local/forumtranslation:configureforum', $context)) {
        return;
    }

    $mform->addElement(
        'header',
        'local_forumtranslation_header',
        get_string('formsection', 'local_forumtranslation')
    );
    $mform->addElement(
        'advcheckbox',
        'local_forumtranslation_enabled',
        get_string('formenable', 'local_forumtranslation')
    );
    $mform->addHelpButton('local_forumtranslation_enabled', 'formenable', 'local_forumtranslation');

    // AK-005.3: default mirrors the global plugin setting for new forums.
    $instanceid = (int) ($formwrapper->get_current()->instance ?? 0);
    $default = \local_forumtranslation\manager::get_forum_enabled_default($instanceid);
    $mform->setDefault('local_forumtranslation_enabled', $default);
}

/**
 * Persist the per-forum translation setting after the module form is saved.
 *
 * @param stdClass $moduleinfo The saved module info.
 * @param stdClass $course     The course record.
 * @return stdClass The (unmodified) module info.
 */
function local_forumtranslation_coursemodule_edit_post_actions($moduleinfo, $course): stdClass {
    if ($moduleinfo->modulename !== 'forum') {
        return $moduleinfo;
    }
    if (!isset($moduleinfo->local_forumtranslation_enabled)) {
        return $moduleinfo;
    }
    \local_forumtranslation\manager::set_forum_enabled(
        (int) $moduleinfo->instance,
        (bool) $moduleinfo->local_forumtranslation_enabled
    );
    return $moduleinfo;
}
