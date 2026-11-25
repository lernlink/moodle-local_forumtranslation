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

namespace local_forumtranslation\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use local_forumtranslation\manager;

/**
 * Privacy API implementation for local_forumtranslation (US-017).
 *
 * Stores two kinds of user preferences (target language, dialog dismissed
 * per forum), sends pseudonymised forum content to an external translation
 * service and caches the translations. A translation is derived from a
 * forum post and is treated as data of the post author, in the forum
 * module context.
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider,
    \core_privacy\local\request\user_preference_provider {
    /** @var string Post ids of a forum, used in subqueries (expects :forumid). */
    private const FORUM_POSTS_SQL = "SELECT p.id
                                       FROM {forum_posts} p
                                       JOIN {forum_discussions} d ON d.id = p.discussion
                                      WHERE d.forum = :forumid";

    /**
     * Describe the data the plugin stores and transmits.
     *
     * @param collection $collection The metadata collection.
     * @return collection The amended collection.
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('local_forumtranslation_cache', [
            'postid' => 'privacy:metadata:cache:postid',
            'sourcelang' => 'privacy:metadata:cache:sourcelang',
            'targetlang' => 'privacy:metadata:cache:targetlang',
            'translation' => 'privacy:metadata:cache:translation',
            'service' => 'privacy:metadata:cache:service',
            'sourcehash' => 'privacy:metadata:cache:sourcehash',
            'subject' => 'privacy:metadata:cache:subject',
            'subjecthash' => 'privacy:metadata:cache:subjecthash',
            'timecreated' => 'privacy:metadata:cache:timecreated',
            'timemodified' => 'privacy:metadata:cache:timemodified',
        ], 'privacy:metadata:cache');
        $collection->add_user_preference(
            manager::PREF_TARGETLANG,
            'privacy:metadata:preference:targetlang'
        );
        $collection->add_user_preference(
            manager::PREF_DIALOGSEEN,
            'privacy:metadata:preference:dialogseen'
        );
        $collection->add_external_location_link(
            'translationservice',
            ['content' => 'privacy:metadata:external'],
            'privacy:metadata:external'
        );
        return $collection;
    }

    /**
     * Forum contexts in which the user authored posts that have translations.
     *
     * @param int $userid The user id.
     * @return contextlist The contexts.
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $sql = "SELECT ctx.id
                  FROM {local_forumtranslation_cache} c
                  JOIN {forum_posts} p ON p.id = c.postid
                  JOIN {forum_discussions} d ON d.id = p.discussion
                  JOIN {course_modules} cm ON cm.instance = d.forum
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                  JOIN {context} ctx ON ctx.instanceid = cm.id AND ctx.contextlevel = :contextlevel
                 WHERE p.userid = :userid";
        $contextlist = new contextlist();
        $contextlist->add_from_sql($sql, [
            'modname' => 'forum',
            'contextlevel' => CONTEXT_MODULE,
            'userid' => $userid,
        ]);
        return $contextlist;
    }

    /**
     * Authors of translated posts in a forum context.
     *
     * @param userlist $userlist The userlist to fill.
     * @return void
     */
    public static function get_users_in_context(userlist $userlist): void {
        $forumid = self::get_forumid($userlist->get_context());
        if ($forumid === null) {
            return;
        }
        $sql = "SELECT p.userid
                  FROM {local_forumtranslation_cache} c
                  JOIN {forum_posts} p ON p.id = c.postid
                  JOIN {forum_discussions} d ON d.id = p.discussion
                 WHERE d.forum = :forumid";
        $userlist->add_from_sql('userid', $sql, ['forumid' => $forumid]);
    }

    /**
     * Export the translations of the user's posts, grouped by post.
     *
     * @param approved_contextlist $contextlist The approved contexts.
     * @return void
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;
        $userid = (int) $contextlist->get_user()->id;

        foreach ($contextlist->get_contexts() as $context) {
            $forumid = self::get_forumid($context);
            if ($forumid === null) {
                continue;
            }
            $rows = $DB->get_records_sql(
                "SELECT c.id, c.postid, c.sourcelang, c.targetlang, c.translation, c.subject, c.service, c.timemodified
                   FROM {local_forumtranslation_cache} c
                   JOIN {forum_posts} p ON p.id = c.postid
                   JOIN {forum_discussions} d ON d.id = p.discussion
                  WHERE d.forum = :forumid AND p.userid = :userid
               ORDER BY c.postid, c.targetlang",
                ['forumid' => $forumid, 'userid' => $userid]
            );

            $bypost = [];
            foreach ($rows as $row) {
                $bypost[(int) $row->postid][] = $row;
            }
            foreach ($bypost as $postid => $postrows) {
                $subcontext = [get_string('privacy:translations', 'local_forumtranslation'), $postid];
                $translations = [];
                foreach ($postrows as $row) {
                    $translations[] = (object) [
                        'sourcelang' => $row->sourcelang,
                        'targetlang' => $row->targetlang,
                        'service' => $row->service,
                        'subject' => (string) ($row->subject ?? ''),
                        'translation' => writer::with_context($context)->rewrite_pluginfile_urls(
                            $subcontext,
                            'mod_forum',
                            'post',
                            $postid,
                            (string) ($row->translation ?? '')
                        ),
                        'timemodified' => transform::datetime($row->timemodified),
                    ];
                }
                writer::with_context($context)->export_data($subcontext, (object) ['translations' => $translations]);
            }
        }
    }

    /**
     * Delete all translations in a forum context.
     *
     * mod_forum may already have deleted the posts of the context, so
     * translations without an existing post are removed as well.
     *
     * @param \context $context The context.
     * @return void
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;
        $forumid = self::get_forumid($context);
        if ($forumid === null) {
            return;
        }
        $DB->delete_records_select(
            'local_forumtranslation_cache',
            'postid IN (' . self::FORUM_POSTS_SQL . ')',
            ['forumid' => $forumid]
        );
        manager::delete_orphaned_data();
    }

    /**
     * Delete the translations of the user's posts in the approved contexts.
     *
     * @param approved_contextlist $contextlist The approved contexts.
     * @return void
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        global $DB;
        $userid = (int) $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            $forumid = self::get_forumid($context);
            if ($forumid === null) {
                continue;
            }
            $DB->delete_records_select(
                'local_forumtranslation_cache',
                'postid IN (' . self::FORUM_POSTS_SQL . ' AND p.userid = :userid)',
                ['forumid' => $forumid, 'userid' => $userid]
            );
        }
    }

    /**
     * Delete the translations of posts by the given users in one context.
     *
     * @param approved_userlist $userlist The approved users.
     * @return void
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        global $DB;
        $forumid = self::get_forumid($userlist->get_context());
        $userids = $userlist->get_userids();
        if ($forumid === null || empty($userids)) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        $params['forumid'] = $forumid;
        $DB->delete_records_select(
            'local_forumtranslation_cache',
            'postid IN (' . self::FORUM_POSTS_SQL . " AND p.userid {$insql})",
            $params
        );
    }

    /**
     * Export user preferences: target language and dismissed info dialogs.
     *
     * @param int $userid The user id.
     * @return void
     */
    public static function export_user_preferences(int $userid): void {
        global $DB;

        $targetlang = get_user_preferences(manager::PREF_TARGETLANG, null, $userid);
        if ($targetlang !== null) {
            writer::export_user_preference(
                'local_forumtranslation',
                manager::PREF_TARGETLANG,
                $targetlang,
                get_string('privacy:metadata:preference:targetlang', 'local_forumtranslation')
            );
        }

        $dialogprefs = $DB->get_records_select(
            'user_preferences',
            'userid = :userid AND ' . $DB->sql_like('name', ':prefix'),
            ['userid' => $userid, 'prefix' => $DB->sql_like_escape(manager::PREF_DIALOGSEEN) . '%']
        );
        foreach ($dialogprefs as $pref) {
            writer::export_user_preference(
                'local_forumtranslation',
                $pref->name,
                transform::yesno($pref->value),
                get_string('privacy:metadata:preference:dialogseen', 'local_forumtranslation')
            );
        }
    }

    /**
     * Forum instance id of a forum module context.
     *
     * @param \context $context The context.
     * @return int|null Forum id, or null if the context is not a forum.
     */
    private static function get_forumid(\context $context): ?int {
        if (!$context instanceof \context_module) {
            return null;
        }
        $cm = get_coursemodule_from_id('forum', $context->instanceid);
        return $cm ? (int) $cm->instance : null;
    }
}
