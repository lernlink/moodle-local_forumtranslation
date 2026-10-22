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

namespace local_forumtranslation\event;

/**
 * A forum post was machine-translated (US-017, AK-017.3).
 *
 * Triggered only if request logging (enablelogging) is enabled. Contains
 * no post content: objectid is the post, relateduserid its author.
 *
 * @property-read array $other {
 *     Extra information about the event.
 *
 *     - int discussionid: Discussion of the post.
 *     - string sourcelang: Detected source language.
 *     - string targetlang: Target language.
 *     - string service: Translation backend (coreai or deepl).
 * }
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class post_translated extends \core\event\base {
    /**
     * Initialise the event data.
     *
     * @return void
     */
    protected function init() {
        $this->data['crud'] = 'c';
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['objecttable'] = 'forum_posts';
    }

    /**
     * Localised event name.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('eventposttranslated', 'local_forumtranslation');
    }

    /**
     * Non-localised event description.
     *
     * @return string
     */
    public function get_description() {
        return "The forum post with id '{$this->objectid}' by the user with id '{$this->relateduserid}' was translated "
            . "from '{$this->other['sourcelang']}' into '{$this->other['targetlang']}' via '{$this->other['service']}'.";
    }

    /**
     * Link to the translated post.
     *
     * @return \moodle_url
     */
    public function get_url() {
        return new \moodle_url('/mod/forum/discuss.php', ['d' => $this->other['discussionid']], 'p' . $this->objectid);
    }

    /**
     * Validate the event data.
     *
     * @return void
     * @throws \coding_exception If required data is missing.
     */
    protected function validate_data() {
        parent::validate_data();
        foreach (['discussionid', 'sourcelang', 'targetlang', 'service'] as $key) {
            if (!isset($this->other[$key])) {
                throw new \coding_exception("The '{$key}' value must be set in other.");
            }
        }
    }

    /**
     * Restore mapping of the object id.
     *
     * @return array
     */
    public static function get_objectid_mapping() {
        return ['db' => 'forum_posts', 'restore' => 'forum_post'];
    }

    /**
     * Restore mapping of the other data.
     *
     * @return array
     */
    public static function get_other_mapping() {
        return ['discussionid' => ['db' => 'forum_discussions', 'restore' => 'forum_discussion']];
    }
}
