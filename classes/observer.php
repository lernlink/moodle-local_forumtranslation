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
 * Event observers queueing translations on forum activity (US-007, US-015)
 * and deleting translations together with their posts (US-017, GDPR).
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class observer {
    /**
     * A forum post was created: queue translations (AK-007.1).
     *
     * @param \mod_forum\event\post_created $event The event.
     * @return void
     */
    public static function post_created(\mod_forum\event\post_created $event): void {
        $forumid = (int) $event->other['forumid'];
        if (!manager::is_forum_enabled($forumid)) {
            return;
        }
        manager::queue_post_translations((int) $event->objectid, $forumid);
    }

    /**
     * A discussion was created: queue translation of its first post.
     *
     * @param \mod_forum\event\discussion_created $event The event.
     * @return void
     */
    public static function discussion_created(\mod_forum\event\discussion_created $event): void {
        global $DB;
        $forumid = (int) $event->other['forumid'];
        if (!manager::is_forum_enabled($forumid)) {
            return;
        }
        $discussion = $DB->get_record('forum_discussions', ['id' => $event->objectid], 'id, firstpost');
        if ($discussion === false) {
            return;
        }
        manager::queue_post_translations((int) $discussion->firstpost, $forumid);
    }

    /**
     * A post was updated: invalidate cache and re-translate (AK-015.3).
     *
     * @param \mod_forum\event\post_updated $event The event.
     * @return void
     */
    public static function post_updated(\mod_forum\event\post_updated $event): void {
        $forumid = (int) $event->other['forumid'];
        if (!manager::is_forum_enabled($forumid)) {
            return;
        }
        manager::invalidate_post((int) $event->objectid, $forumid);
    }

    /**
     * A post was deleted: delete its translations (GDPR).
     *
     * Also covers deleted discussions, forums and courses: mod_forum
     * deletes their posts one by one with this event.
     *
     * @param \mod_forum\event\post_deleted $event The event.
     * @return void
     */
    public static function post_deleted(\mod_forum\event\post_deleted $event): void {
        manager::delete_post_translations((int) $event->objectid);
    }

    /**
     * A course module was deleted: drop the per-forum setting.
     *
     * @param \core\event\course_module_deleted $event The event.
     * @return void
     */
    public static function course_module_deleted(\core\event\course_module_deleted $event): void {
        if (($event->other['modulename'] ?? '') !== 'forum') {
            return;
        }
        manager::delete_forum_settings((int) $event->other['instanceid']);
    }

    /**
     * A course reset finished: remove translations of posts the reset deleted.
     *
     * forum_reset_userdata() deletes posts without triggering post_deleted.
     *
     * @param \core\event\course_reset_ended $event The event.
     * @return void
     */
    public static function course_reset_ended(\core\event\course_reset_ended $event): void {
        manager::delete_orphaned_data();
    }

    /**
     * The contents of a course were deleted: remove settings of deleted forums.
     *
     * Course deletion removes forums without triggering course_module_deleted.
     *
     * @param \core\event\course_content_deleted $event The event.
     * @return void
     */
    public static function course_content_deleted(\core\event\course_content_deleted $event): void {
        manager::delete_orphaned_data();
    }
}
