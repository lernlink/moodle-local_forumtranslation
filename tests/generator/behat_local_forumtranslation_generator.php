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
 * Behat data generator for local_forumtranslation.
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_local_forumtranslation_generator extends behat_generator_base {
    /**
     * Entities that can be created by the "the following ... exist" step.
     *
     * @return array
     */
    protected function get_creatable_entities(): array {
        return [
            'forum settings' => [
                'singular' => 'forum setting',
                'datagenerator' => 'forum_setting',
                'required' => ['forum'],
                'switchids' => ['forum' => 'forumid'],
            ],
            'translations' => [
                'singular' => 'translation',
                'datagenerator' => 'translation',
                'required' => ['post', 'targetlang', 'translation'],
                'switchids' => ['post' => 'postid'],
            ],
        ];
    }

    /**
     * Forum instance id from an activity idnumber or name.
     *
     * @param string $idnumberorname Forum idnumber or name.
     * @return int Forum id.
     */
    protected function get_forum_id(string $idnumberorname): int {
        return $this->get_cm_by_activity_name('forum', $idnumberorname)->instance;
    }

    /**
     * Forum post id from its subject.
     *
     * @param string $subject Post subject (the discussion name for the first post).
     * @return int Post id.
     */
    protected function get_post_id(string $subject): int {
        global $DB;
        $ids = $DB->get_fieldset_select('forum_posts', 'id', 'subject = ?', [$subject]);
        if (count($ids) !== 1) {
            throw new Exception('Expected exactly one forum post with the subject "' . $subject . '", found ' . count($ids));
        }
        return (int) reset($ids);
    }
}
