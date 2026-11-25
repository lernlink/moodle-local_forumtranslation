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
 * Data generator for local_forumtranslation (PHPUnit and Behat).
 *
 * Lets tests create forum settings and finished translations directly,
 * without calling an external translation service.
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class local_forumtranslation_generator extends component_generator_base {
    /**
     * Enable or disable automatic translation for a forum.
     *
     * @param array $record forumid (required), enabled (default 1).
     * @return stdClass The stored setting.
     */
    public function create_forum_setting(array $record): stdClass {
        global $DB;
        if (empty($record['forumid'])) {
            throw new coding_exception('forumid is required');
        }
        \local_forumtranslation\manager::set_forum_enabled((int) $record['forumid'], (bool) ($record['enabled'] ?? 1));
        return $DB->get_record('local_forumtranslation_forum', ['forumid' => $record['forumid']], '*', MUST_EXIST);
    }

    /**
     * Store a finished translation of a post, as a translation task would.
     *
     * @param array $record postid, targetlang, translation (required);
     *                      sourcelang (default de), service (default deepl), status (default done).
     * @return stdClass The cache row.
     */
    public function create_translation(array $record): stdClass {
        global $DB;
        foreach (['postid', 'targetlang', 'translation'] as $field) {
            if (!isset($record[$field])) {
                throw new coding_exception("{$field} is required");
            }
        }
        $post = $DB->get_record('forum_posts', ['id' => $record['postid']], 'id, subject, message', MUST_EXIST);
        $message = $post->message;
        $now = time();
        $row = (object) [
            'postid' => (int) $record['postid'],
            'sourcelang' => $record['sourcelang'] ?? 'de',
            'targetlang' => $record['targetlang'],
            'translation' => $record['translation'],
            'service' => $record['service'] ?? 'deepl',
            'sourcehash' => sha1($message),
            'subject' => $record['subject'] ?? null,
            // Without a translated subject the row looks like one from before subjects were translated.
            'subjecthash' => isset($record['subject'])
                ? sha1(\local_forumtranslation\manager::split_subject($post->subject)[1])
                : null,
            'status' => (int) ($record['status'] ?? \local_forumtranslation\manager::STATUS_DONE),
            'timecreated' => $now,
            'timemodified' => $now,
        ];
        $row->id = $DB->insert_record('local_forumtranslation_cache', $row);
        return $row;
    }
}
