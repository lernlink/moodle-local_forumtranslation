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
 * Machine translation of a forum post failed (US-017, AK-017.3).
 *
 * Triggered only if request logging (enablelogging) is enabled. Contains
 * no post content: objectid is the post, relateduserid its author.
 *
 * @property-read array $other {
 *     Extra information about the event.
 *
 *     - int discussionid: Discussion of the post.
 *     - string targetlang: Target language.
 *     - string service: Translation backend (coreai or deepl).
 *     - string errorcode: Error code of the failure (e.g. errordeeplquota).
 * }
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class translation_failed extends \core\event\base {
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
        return get_string('eventtranslationfailed', 'local_forumtranslation');
    }

    /**
     * Non-localised event description.
     *
     * @return string
     */
    public function get_description() {
        return "The translation of the forum post with id '{$this->objectid}' into '{$this->other['targetlang']}' "
            . "via '{$this->other['service']}' failed with '{$this->other['errorcode']}'.";
    }

    /**
     * Link to the post.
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
        foreach (['discussionid', 'targetlang', 'service', 'errorcode'] as $key) {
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
