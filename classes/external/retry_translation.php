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

namespace local_forumtranslation\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;

/**
 * Re-queue a failed translation for a single post (US-014, AK-014.2).
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class retry_translation extends external_api {

    /**
     * Parameter definition.
     *
     * @return external_function_parameters Parameters.
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'Course module id of the forum'),
            'postid' => new external_value(PARAM_INT, 'Forum post id'),
        ]);
    }

    /**
     * Reset the failed cache entry and queue a new translation task.
     *
     * @param int $cmid   Course module id.
     * @param int $postid Forum post id.
     * @return array Operation status.
     */
    public static function execute(int $cmid, int $postid): array {
        // TODO (Stage 6): validate context + capability, reset failcount
        // and status to pending, queue translate_post task.
        return ['success' => true];
    }

    /**
     * Return definition.
     *
     * @return external_single_structure Return structure.
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'Whether the retry was queued'),
        ]);
    }
}
