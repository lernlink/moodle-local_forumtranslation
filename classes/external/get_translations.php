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
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use local_forumtranslation\manager;

/**
 * Batch fetch cached translations for forum posts (US-008, AK-016.2).
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_translations extends external_api {

    /**
     * Parameter definition.
     *
     * @return external_function_parameters Parameters.
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'Course module id of the forum'),
            'postids' => new external_multiple_structure(
                new external_value(PARAM_INT, 'Forum post id')
            ),
        ]);
    }

    /**
     * Return cached translations in the user target language for the
     * given posts, including pending/failed status per post.
     *
     * @param int   $cmid    Course module id.
     * @param array $postids Post ids visible on the current page.
     * @return array List of translation states per post.
     */
    public static function execute(int $cmid, array $postids): array {
        global $DB, $USER;

        [
            'cmid' => $cmid,
            'postids' => $postids,
        ] = self::validate_parameters(self::execute_parameters(), [
            'cmid' => $cmid,
            'postids' => $postids,
        ]);

        $cm = get_coursemodule_from_id('forum', $cmid, 0, false, MUST_EXIST);
        $context = \context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('local/forumtranslation:viewtranslation', $context);

        $targetlang = get_user_preferences(manager::PREF_TARGETLANG, '', $USER->id);
        if ($targetlang === '' || empty($postids)) {
            return [];
        }

        [$insql, $params] = $DB->get_in_or_equal($postids, SQL_PARAMS_NAMED);
        $params['targetlang'] = $targetlang;
        $rows = $DB->get_records_select(
            'local_forumtranslation_cache',
            "postid {$insql} AND targetlang = :targetlang",
            $params,
            '',
            'postid, status, sourcelang, targetlang, translation'
        );

        $result = [];
        foreach ($rows as $row) {
            $result[] = [
                'postid' => (int) $row->postid,
                'status' => (int) $row->status,
                'sourcelang' => $row->sourcelang ?? '',
                'targetlang' => $row->targetlang,
                'translation' => $row->translation ?? '',
            ];
        }
        return $result;
    }

    /**
     * Return definition.
     *
     * @return external_multiple_structure Return structure.
     */
    public static function execute_returns(): external_multiple_structure {
        return new external_multiple_structure(
            new external_single_structure([
                'postid' => new external_value(PARAM_INT, 'Forum post id'),
                'status' => new external_value(PARAM_INT, '0 pending, 1 done, 2 failed, 3 not needed'),
                'sourcelang' => new external_value(PARAM_ALPHA, 'Detected source language', VALUE_OPTIONAL),
                'targetlang' => new external_value(PARAM_ALPHA, 'Target language'),
                'translation' => new external_value(PARAM_RAW, 'Translated HTML', VALUE_OPTIONAL),
            ])
        );
    }
}
