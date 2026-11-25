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
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use local_forumtranslation\local\post_access;
use local_forumtranslation\manager;
use mod_forum\local\entities\post as post_entity;

/**
 * Batch fetch cached translations for forum posts (US-008, AK-016.2).
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_translations extends external_api {
    /** @var int Maximum number of post and discussion ids per call; the JS client sends larger pages in chunks. */
    const MAX_POSTIDS = 200;

    /**
     * Parameter definition.
     *
     * @return external_function_parameters Parameters.
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'Course module id of the forum'),
            'postids' => new external_multiple_structure(
                new external_value(PARAM_INT, 'Forum post id'),
                'Post ids, at most ' . self::MAX_POSTIDS . ' together with the discussion ids'
            ),
            'discussionids' => new external_multiple_structure(
                new external_value(PARAM_INT, 'Forum discussion id'),
                'Discussions whose translated title is needed (discussion list); the message is left out for them',
                VALUE_DEFAULT,
                []
            ),
        ]);
    }

    /**
     * Return cached translations in the user target language for the
     * given posts, including pending/failed status per post.
     *
     * Only posts of this forum that the user may see are returned, and
     * every translation is cleaned with format_text() before it leaves
     * the server: it is produced by an external service and must never
     * be trusted as HTML. Translated subjects are plain text.
     *
     * A discussion title is the subject of the discussion's first post.
     * For the discussion list the client sends discussion ids; they are
     * resolved to first posts and go through the same access checks.
     *
     * @param int   $cmid          Course module id.
     * @param array $postids       Post ids visible on the current page.
     * @param array $discussionids Discussion ids visible in the discussion list.
     * @return array List of translation states per post.
     */
    public static function execute(int $cmid, array $postids, array $discussionids = []): array {
        global $DB, $USER;

        [
            'cmid' => $cmid,
            'postids' => $postids,
            'discussionids' => $discussionids,
        ] = self::validate_parameters(self::execute_parameters(), [
            'cmid' => $cmid,
            'postids' => $postids,
            'discussionids' => $discussionids,
        ]);
        if (count($postids) + count($discussionids) > self::MAX_POSTIDS) {
            throw new \invalid_parameter_exception('At most ' . self::MAX_POSTIDS . ' post and discussion ids per call');
        }

        $cm = get_coursemodule_from_id('forum', $cmid, 0, false, MUST_EXIST);
        $context = \context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('local/forumtranslation:viewtranslation', $context);

        $targetlang = get_user_preferences(manager::PREF_TARGETLANG, '', $USER->id);
        if ($targetlang === '' || (empty($postids) && empty($discussionids))) {
            return [];
        }
        $forumid = (int) $cm->instance;
        $withsubjects = manager::translates_subjects();

        // Discussion list: only the title is needed, i.e. the subject of the first post.
        $titleonly = [];
        if ($withsubjects && !empty($discussionids)) {
            $requested = $DB->get_records_list('forum_discussions', 'id', $discussionids, '', 'id, forum, firstpost');
            foreach ($requested as $discussion) {
                $firstpost = (int) $discussion->firstpost;
                if ((int) $discussion->forum !== $forumid || in_array($firstpost, $postids)) {
                    continue;
                }
                $titleonly[$firstpost] = true;
                $postids[] = $firstpost;
            }
        }

        $posts = post_access::get_visible_posts($forumid, $postids, $USER);
        if (empty($posts)) {
            return [];
        }

        [$insql, $params] = $DB->get_in_or_equal(array_keys($posts), SQL_PARAMS_NAMED);
        $params['targetlang'] = $targetlang;
        $rows = $DB->get_records_select(
            'local_forumtranslation_cache',
            "postid {$insql} AND targetlang = :targetlang",
            $params,
            '',
            'postid, status, sourcelang, targetlang, translation, subject'
        );
        // First posts carry the discussion title.
        $firstposts = $DB->get_records_list('forum_discussions', 'firstpost', array_keys($posts), '', 'firstpost, id, name');

        // Posts without a cache entry, e.g. older than the backlog limit, and finished
        // translations that still lack the subject are translated on demand: the viewer
        // is reading them right now.
        $queued = array_flip(manager::queue_viewed_posts($forumid, $targetlang, array_keys($posts)));

        $result = [];
        foreach ($posts as $postid => $post) {
            $row = $rows[$postid] ?? null;
            if ($row === null && !isset($queued[$postid])) {
                continue;
            }
            $translation = (string) ($row->translation ?? '');
            $item = [
                'postid' => $postid,
                'status' => $row ? (int) $row->status : manager::STATUS_PENDING,
                'sourcelang' => $row->sourcelang ?? '',
                'targetlang' => $targetlang,
                'translation' => $translation === '' || isset($titleonly[$postid])
                    ? ''
                    : self::format_translation($translation, $post, $context),
            ];
            $discussion = $firstposts[$postid] ?? null;
            if ($discussion) {
                $item['discussionid'] = (int) $discussion->id;
            }
            $finished = $row && in_array((int) $row->status, [manager::STATUS_DONE, manager::STATUS_NOTNEEDED], true);
            if ($withsubjects && $finished) {
                $item['subjectpending'] = isset($queued[$postid]);
                if ((string) $row->subject !== '') {
                    [$prefix] = manager::split_subject($post->get_subject());
                    $item['subject'] = $prefix . $row->subject;
                    // A split discussion has its own name: only translate titles that are the first post's subject.
                    if ($discussion && trim($discussion->name) === trim($post->get_subject())) {
                        $item['discussionname'] = $item['subject'];
                    }
                }
            }
            $result[] = $item;
        }
        return $result;
    }

    /**
     * Prepare a cached translation for output, like mod_forum does for the original post.
     *
     * Rewrites @@PLUGINFILE@@ links to the post's files and cleans the HTML.
     * The translation is never treated as trusted text, even if the original
     * post was, because it was produced by an external service.
     *
     * @param string         $translation Cached translation.
     * @param post_entity    $post        The original post.
     * @param \context       $context     Forum module context.
     * @return string Safe HTML.
     */
    private static function format_translation(string $translation, post_entity $post, \context $context): string {
        $text = file_rewrite_pluginfile_urls(
            $translation,
            'pluginfile.php',
            $context->id,
            'mod_forum',
            'post',
            $post->get_id()
        );
        return format_text($text, $post->get_message_format(), ['context' => $context]);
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
                'sourcelang' => new external_value(PARAM_ALPHANUMEXT, 'Detected source language', VALUE_OPTIONAL),
                'targetlang' => new external_value(PARAM_ALPHANUMEXT, 'Target language (e.g. de, en-us)'),
                'translation' => new external_value(PARAM_RAW, 'Translated HTML, cleaned with format_text()', VALUE_OPTIONAL),
                'subject' => new external_value(PARAM_TEXT, 'Translated post subject (plain text)', VALUE_OPTIONAL),
                'subjectpending' => new external_value(PARAM_BOOL, 'The subject translation is still queued', VALUE_OPTIONAL),
                'discussionid' => new external_value(PARAM_INT, 'Discussion id, if this is its first post', VALUE_OPTIONAL),
                'discussionname' => new external_value(PARAM_TEXT, 'Translated discussion title (plain text)', VALUE_OPTIONAL),
            ])
        );
    }
}
