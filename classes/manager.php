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

namespace local_forumtranslation;

/**
 * Central business logic: per-forum settings, translation queueing,
 * cache access and invalidation.
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class manager {

    /** @var int Cache entry is queued and waiting for the task. */
    const STATUS_PENDING = 0;

    /** @var int Translation completed successfully. */
    const STATUS_DONE = 1;

    /** @var int Translation failed (see failcount). */
    const STATUS_FAILED = 2;

    /** @var int Source language equals target language, nothing to do (AK-007.4). */
    const STATUS_NOTNEEDED = 3;

    /** @var string User preference holding the chosen target language (AK-006c.3). */
    const PREF_TARGETLANG = 'local_forumtranslation_targetlang';

    /** @var string User preference prefix for the dismissed info dialog (AK-006b.4). */
    const PREF_DIALOGSEEN = 'local_forumtranslation_dialogseen_';

    /**
     * Whether automatic translation is enabled for a forum.
     *
     * Falls back to the global default for forums without an explicit
     * setting (AK-002.4), cached via MUC.
     *
     * @param int $forumid Forum instance id.
     * @return bool True if translation is enabled.
     */
    public static function is_forum_enabled(int $forumid): bool {
        global $DB;
        $cache = \cache::make('local_forumtranslation', 'forumenabled');
        $cached = $cache->get($forumid);
        if ($cached !== false) {
            return (bool) $cached;
        }
        $record = $DB->get_record('local_forumtranslation_forum', ['forumid' => $forumid]);
        if ($record === false) {
            $enabled = (bool) get_config('local_forumtranslation', 'defaultenabled');
        } else {
            $enabled = (bool) $record->enabled;
        }
        $cache->set($forumid, (int) $enabled);
        return $enabled;
    }

    /**
     * Default value for the forum form checkbox (AK-005.3).
     *
     * @param int $forumid Forum instance id, 0 for a new forum.
     * @return int 1 if enabled, 0 otherwise.
     */
    public static function get_forum_enabled_default(int $forumid): int {
        global $DB;
        if ($forumid > 0) {
            $record = $DB->get_record('local_forumtranslation_forum', ['forumid' => $forumid]);
            if ($record !== false) {
                return (int) $record->enabled;
            }
        }
        return (int) (bool) get_config('local_forumtranslation', 'defaultenabled');
    }

    /**
     * Persist the per-forum enabled flag (US-005).
     *
     * @param int  $forumid Forum instance id.
     * @param bool $enabled Whether automatic translation is enabled.
     * @return void
     */
    public static function set_forum_enabled(int $forumid, bool $enabled): void {
        global $DB;
        $record = $DB->get_record('local_forumtranslation_forum', ['forumid' => $forumid]);
        if ($record === false) {
            $DB->insert_record('local_forumtranslation_forum', (object) [
                'forumid' => $forumid,
                'enabled' => (int) $enabled,
                'timemodified' => time(),
            ]);
        } else {
            $record->enabled = (int) $enabled;
            $record->timemodified = time();
            $DB->update_record('local_forumtranslation_forum', $record);
        }
        \cache::make('local_forumtranslation', 'forumenabled')->delete($forumid);
    }

    /**
     * Queue translation tasks for one post into all active target
     * languages of the forum (AK-007.1, AK-007.9).
     *
     * @param int $postid  Forum post id.
     * @param int $forumid Forum instance id.
     * @return void
     */
    public static function queue_post_translations(int $postid, int $forumid): void {
        // TODO (Stage 4): resolve active target languages from user
        // preferences of users with viewtranslation capability (MUC
        // cached), create pending cache rows (dedupe via unique index)
        // and queue one translate_post ad-hoc task per language.
    }

    /**
     * Queue backlog translation when a user picks a target language
     * (US-006c / US-010).
     *
     * @param int    $forumid    Forum instance id.
     * @param string $targetlang Chosen target language code.
     * @return void
     */
    public static function queue_forum_backlog(int $forumid, string $targetlang): void {
        // TODO (Stage 4): queue a translate_forum_backlog ad-hoc task that
        // processes missing translations in batches (batchsize setting).
    }

    /**
     * Invalidate all cached translations of a post after editing
     * (AK-015.3) and re-queue translations.
     *
     * @param int $postid  Forum post id.
     * @param int $forumid Forum instance id.
     * @return void
     */
    public static function invalidate_post(int $postid, int $forumid): void {
        global $DB;
        $DB->delete_records('local_forumtranslation_cache', ['postid' => $postid]);
        self::queue_post_translations($postid, $forumid);
    }

    /**
     * Purge the whole translation cache (AK-015.4, AK-017.4).
     *
     * @return void
     */
    public static function purge_cache(): void {
        global $DB;
        $DB->delete_records('local_forumtranslation_cache');
    }
}
