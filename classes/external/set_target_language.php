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
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use local_forumtranslation\manager;

/**
 * Store the user target language and queue backlog translations
 * (US-006c, US-010).
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class set_target_language extends external_api {
    /**
     * Parameter definition.
     *
     * @return external_function_parameters Parameters.
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'Course module id of the forum'),
            'targetlang' => new external_value(PARAM_ALPHANUMEXT, 'Target language code (e.g. de, en-us), empty to disable'),
        ]);
    }

    /**
     * Save the global user preference (AK-006c.3) and queue backlog
     * translation tasks for the forum (AK-006c.8).
     *
     * @param int    $cmid       Course module id.
     * @param string $targetlang Target language code or empty string.
     * @return array Operation status.
     */
    public static function execute(int $cmid, string $targetlang): array {
        global $USER;

        [
            'cmid' => $cmid,
            'targetlang' => $targetlang,
        ] = self::validate_parameters(self::execute_parameters(), [
            'cmid' => $cmid,
            'targetlang' => $targetlang,
        ]);

        $cm = get_coursemodule_from_id('forum', $cmid, 0, false, MUST_EXIST);
        $context = \context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('local/forumtranslation:viewtranslation', $context);

        // An empty value disables translation for the user (AK-006c.6).
        if ($targetlang !== '' && !in_array($targetlang, manager::get_allowed_languages(), true)) {
            return ['success' => false];
        }

        set_user_preference(manager::PREF_TARGETLANG, $targetlang, $USER->id);
        manager::purge_active_languages($cm->instance);

        if ($targetlang !== '') {
            manager::queue_forum_backlog($cm->instance, $targetlang);
        }

        return ['success' => true];
    }

    /**
     * Return definition.
     *
     * @return external_single_structure Return structure.
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'Whether the preference was saved'),
        ]);
    }
}
