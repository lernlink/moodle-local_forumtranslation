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

use local_forumtranslation\anonymizer\anonymizer;
use local_forumtranslation\anonymizer\masked_content;
use local_forumtranslation\event\post_translated;
use local_forumtranslation\event\translation_failed;
use local_forumtranslation\local\languages;
use local_forumtranslation\task\translate_post;
use local_forumtranslation\task\translate_forum_backlog;
use local_forumtranslation\translator\factory;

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

    /** @var int Translation failed; can be retried manually (US-014). */
    const STATUS_FAILED = 2;

    /** @var int Source language equals target language, nothing to do (AK-007.4). */
    const STATUS_NOTNEEDED = 3;

    /** @var string Marker in the subjecthash column: translating the subject failed, do not try again on every view. */
    const SUBJECT_FAILED = 'failed';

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
     * Deleted posts are never translated. Private replies are translated
     * like any other post; get_translations only returns them to users who
     * may see the reply itself.
     *
     * @param int $postid  Forum post id.
     * @param int $forumid Forum instance id.
     * @return void
     */
    public static function queue_post_translations(int $postid, int $forumid): void {
        global $DB;
        if (!$DB->record_exists('forum_posts', ['id' => $postid, 'deleted' => 0])) {
            return;
        }
        foreach (self::get_active_languages($forumid) as $targetlang) {
            self::queue_single_translation($postid, $forumid, $targetlang);
        }
    }

    /**
     * Queue backlog translation when a user picks a target language
     * (US-006c / US-010).
     *
     * @param int    $forumid          Forum instance id.
     * @param string $targetlang       Chosen target language code.
     * @param bool   $checkforexisting Skip queueing if the same backlog task is already queued.
     *                                 Several users switching to the same language need one task,
     *                                 but a running backlog task must pass false to queue its
     *                                 next batch, as Moodle also finds the running task itself.
     * @return void
     */
    public static function queue_forum_backlog(int $forumid, string $targetlang, bool $checkforexisting = true): void {
        if (!in_array($targetlang, self::get_allowed_languages(), true)) {
            return;
        }
        $task = new translate_forum_backlog();
        $task->set_custom_data(['forumid' => $forumid, 'targetlang' => $targetlang]);
        \core\task\manager::queue_adhoc_task($task, $checkforexisting);
    }

    /**
     * Reset a failed cache entry and queue a fresh translation task for a
     * single post and language (US-014, AK-014.2).
     *
     * @param int    $postid     Forum post id.
     * @param int    $forumid    Forum instance id.
     * @param string $targetlang Target language code.
     * @return bool True if a retry was queued, false if there was nothing to retry.
     */
    public static function retry_translation(int $postid, int $forumid, string $targetlang): bool {
        global $DB;
        $record = $DB->get_record(
            'local_forumtranslation_cache',
            ['postid' => $postid, 'targetlang' => $targetlang]
        );
        if ($record === false || (int) $record->status !== self::STATUS_FAILED) {
            return false;
        }
        $record->status = self::STATUS_PENDING;
        $record->timemodified = time();
        $DB->update_record('local_forumtranslation_cache', $record);

        $task = new translate_post();
        $task->set_custom_data(['postid' => $postid, 'forumid' => $forumid, 'targetlang' => $targetlang]);
        $task->set_next_run_time(time());
        // A failed task may still be waiting for Moodle's automatic retry with a long
        // back-off: run that one now instead of queueing a duplicate.
        \core\task\manager::reschedule_or_queue_adhoc_task($task);
        return true;
    }

    /**
     * Queue every failed translation again, e.g. after an administrator has
     * fixed the service configuration (API key, endpoint, model).
     *
     * @return int Number of translations queued again.
     */
    public static function retry_failed_translations(): int {
        global $DB;
        $rs = $DB->get_recordset_sql(
            "SELECT c.id, c.postid, c.targetlang, d.forum
               FROM {local_forumtranslation_cache} c
               JOIN {forum_posts} p ON p.id = c.postid
               JOIN {forum_discussions} d ON d.id = p.discussion
              WHERE c.status = :failed",
            ['failed' => self::STATUS_FAILED]
        );
        $count = 0;
        foreach ($rs as $row) {
            if (self::retry_translation((int) $row->postid, (int) $row->forum, $row->targetlang)) {
                $count++;
            }
        }
        $rs->close();
        // Subjects that could not be translated are tried again when the post is viewed next.
        $DB->set_field('local_forumtranslation_cache', 'subjecthash', null, ['subjecthash' => self::SUBJECT_FAILED]);
        return $count;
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

    /**
     * Delete all cached translations of a post (post deleted).
     *
     * @param int $postid Forum post id.
     * @return void
     */
    public static function delete_post_translations(int $postid): void {
        global $DB;
        $DB->delete_records('local_forumtranslation_cache', ['postid' => $postid]);
    }

    /**
     * Delete the per-forum setting of a forum that no longer exists.
     *
     * @param int $forumid Forum instance id.
     * @return void
     */
    public static function delete_forum_settings(int $forumid): void {
        global $DB;
        $DB->delete_records('local_forumtranslation_forum', ['forumid' => $forumid]);
        \cache::make('local_forumtranslation', 'forumenabled')->delete($forumid);
        self::purge_active_languages($forumid);
    }

    /**
     * Delete translations and forum settings whose post or forum is gone.
     *
     * mod_forum removes posts without events on course reset and on
     * privacy deletion of a whole forum, and blanks posts (deleted = 1)
     * on privacy deletion of a user. Translations of such posts are
     * personal data of the author and must not outlive the post.
     *
     * @return void
     */
    public static function delete_orphaned_data(): void {
        global $DB;
        $cacheids = $DB->get_fieldset_sql(
            "SELECT c.id
               FROM {local_forumtranslation_cache} c
          LEFT JOIN {forum_posts} p ON p.id = c.postid
              WHERE p.id IS NULL OR p.deleted = 1"
        );
        foreach (array_chunk($cacheids, 1000) as $chunk) {
            $DB->delete_records_list('local_forumtranslation_cache', 'id', $chunk);
        }

        $forumids = $DB->get_fieldset_sql(
            "SELECT s.forumid
               FROM {local_forumtranslation_forum} s
          LEFT JOIN {forum} f ON f.id = s.forumid
              WHERE f.id IS NULL"
        );
        foreach ($forumids as $forumid) {
            self::delete_forum_settings((int) $forumid);
        }
    }

    /**
     * Run the full translation pipeline for one post and language and
     * store the result in the cache (US-007, US-015).
     *
     * Pipeline: load -> mask -> translate -> unmask -> store.
     *
     * The backend is called in the forum context and for the post author.
     *
     * @param int    $postid     Forum post id.
     * @param int    $forumid    Forum instance id.
     * @param string $targetlang Target language code.
     * @return void
     * @throws \local_forumtranslation\translator\config_exception On configuration errors (the caller must not retry).
     * @throws \moodle_exception Re-thrown on other backend failures to trigger Moodle's ad-hoc retry.
     */
    public static function process_translation(int $postid, int $forumid, string $targetlang): void {
        global $DB;

        // Forum and course are taken from the post itself, never from the task data,
        // so participant names are masked against the post's real course.
        $post = $DB->get_record_sql(
            "SELECT p.id, p.discussion, p.userid, p.subject, p.message, p.deleted, d.forum, d.course
               FROM {forum_posts} p
               JOIN {forum_discussions} d ON d.id = p.discussion
              WHERE p.id = :postid",
            ['postid' => $postid]
        );
        $translatable = $post !== false && (int) $post->forum === $forumid && !$post->deleted;
        $cm = $translatable ? get_coursemodule_from_instance('forum', $forumid, (int) $post->course, false, IGNORE_MISSING) : false;
        if (!$cm) {
            // Post was deleted in the meantime or does not belong to this forum; drop any pending cache row.
            $DB->delete_records('local_forumtranslation_cache', ['postid' => $postid, 'targetlang' => $targetlang]);
            return;
        }

        // Several tasks may cover the same post (post edited, backlog, duplicate events):
        // only call the paid backend if this exact content is not translated yet.
        $sourcehash = sha1($post->message);
        $withsubject = self::translates_subjects();
        [, $subjectcore] = self::split_subject((string) $post->subject);
        $subjecthash = sha1($subjectcore);
        $existing = $DB->get_record(
            'local_forumtranslation_cache',
            ['postid' => $postid, 'targetlang' => $targetlang],
            'id, status, sourcehash, subjecthash'
        );
        $finished = [self::STATUS_DONE, self::STATUS_NOTNEEDED];
        $bodydone = $existing && in_array((int) $existing->status, $finished, true) && $existing->sourcehash === $sourcehash;
        $subjectdone = !$withsubject || ($existing && $existing->subjecthash === $subjecthash);
        if ($bodydone && $subjectdone) {
            return;
        }

        $context = \context_module::instance($cm->id);
        if ($bodydone) {
            // The message is handled already (e.g. before subjects were translated): only the subject is missing.
            self::translate_subject($post, $subjectcore, $subjecthash, $targetlang, $context, true);
            return;
        }

        $anonymise = anonymizer::is_enabled();
        $anonymizer = new anonymizer();
        $masked = $anonymise
            ? $anonymizer->mask($post->message, (int) $post->course)
            : new masked_content($post->message, []);

        // Characters sent to the service (DeepL bills per character), for the translation report.
        $chars = \core_text::strlen($masked->text);
        $translator = factory::create();

        try {
            $result = $translator->translate($masked->text, $targetlang, $context, (int) $post->userid);
        } catch (\Throwable $e) {
            // Record the failure; the task decides whether Moodle retries (AK-007.7).
            self::set_cache_status($postid, $targetlang, self::STATUS_FAILED);
            self::trigger_event(translation_failed::class, $post, $context, [
                'targetlang' => $targetlang,
                'service' => $translator->get_name(),
                'errorcode' => $e instanceof \moodle_exception ? $e->errorcode : get_class($e),
            ]);
            throw $e;
        }

        // Source equals target (ignoring regional variants): nothing to translate (AK-007.4).
        if (languages::base($result->sourcelang) === languages::base($targetlang)) {
            self::set_cache_status($postid, $targetlang, self::STATUS_NOTNEEDED, [
                'sourcehash' => $sourcehash,
                'chars' => $chars,
                'subject' => null,
                'subjecthash' => null,
            ]);
            if ($withsubject) {
                // A reply in the reader's language may still answer under a foreign title ("Re: ...").
                self::translate_subject($post, $subjectcore, $subjecthash, $targetlang, $context, false);
            }
            return;
        }

        try {
            $text = $anonymise ? $anonymizer->unmask($result->text, $masked) : $result->text;
        } catch (\moodle_exception $e) {
            // Deterministic failure (token lost): discard, do not retry.
            self::set_cache_status($postid, $targetlang, self::STATUS_FAILED);
            self::trigger_event(translation_failed::class, $post, $context, [
                'targetlang' => $targetlang,
                'service' => $translator->get_name(),
                'errorcode' => $e->errorcode,
            ]);
            self::log("post {$postid} -> {$targetlang} discarded: " . $e->getMessage());
            return;
        }

        self::set_cache_status($postid, $targetlang, self::STATUS_DONE, [
            'sourcelang' => $result->sourcelang,
            'translation' => $text,
            'service' => $translator->get_name(),
            'sourcehash' => $sourcehash,
            'chars' => $chars,
            'subject' => null,
            'subjecthash' => null,
        ]);
        self::trigger_event(post_translated::class, $post, $context, [
            'sourcelang' => $result->sourcelang,
            'targetlang' => $targetlang,
            'service' => $translator->get_name(),
        ]);

        if ($withsubject) {
            // After the message is stored: a problem with the subject must not cost the translated message.
            self::translate_subject($post, $subjectcore, $subjecthash, $targetlang, $context, false);
        }
    }

    /**
     * Translate the subject of a post whose message is already handled and store it.
     *
     * The subject is translated independently of the message: a reply written in
     * the reader's language can still carry the foreign title of its discussion.
     *
     * Replies usually repeat the discussion title behind "Re:"; their subject is
     * copied from a post of the same discussion instead of calling the backend again.
     * A failure never affects the translated message: the subject is marked as
     * failed and the original subject stays visible.
     *
     * @param \stdClass       $post        Post record (id, discussion, userid, course).
     * @param string          $subjectcore Subject without its reply prefix.
     * @param string          $subjecthash SHA-1 of $subjectcore.
     * @param string          $targetlang  Target language code.
     * @param \context_module $context     Forum module context.
     * @param bool            $logevent    Trigger the post_translated event for this request.
     * @return void
     * @throws \local_forumtranslation\translator\config_exception On configuration errors (the caller must not retry).
     */
    private static function translate_subject(
        \stdClass $post,
        string $subjectcore,
        string $subjecthash,
        string $targetlang,
        \context_module $context,
        bool $logevent
    ): void {
        global $DB;
        $postid = (int) $post->id;

        $siblings = $DB->get_records_sql(
            "SELECT c.id, c.subject
               FROM {local_forumtranslation_cache} c
               JOIN {forum_posts} p ON p.id = c.postid
              WHERE p.discussion = :discussion AND c.targetlang = :targetlang
                    AND c.subjecthash = :subjecthash AND c.postid <> :postid",
            [
                'discussion' => (int) $post->discussion,
                'targetlang' => $targetlang,
                'subjecthash' => $subjecthash,
                'postid' => $postid,
            ],
            0,
            1
        );
        if ($siblings) {
            self::set_subject($postid, $targetlang, reset($siblings)->subject, $subjecthash);
            return;
        }
        if ($subjectcore === '') {
            self::set_subject($postid, $targetlang, null, $subjecthash);
            return;
        }

        // Subjects are plain text; the backends and the anonymiser work on HTML.
        $html = s($subjectcore);
        $anonymise = anonymizer::is_enabled();
        $anonymizer = new anonymizer();
        $masked = $anonymise ? $anonymizer->mask($html, (int) $post->course) : new masked_content($html, []);
        $translator = factory::create();
        try {
            $result = $translator->translate($masked->text, $targetlang, $context, (int) $post->userid);
            $text = $anonymise ? $anonymizer->unmask($result->text, $masked) : $result->text;
        } catch (\Throwable $e) {
            self::set_subject($postid, $targetlang, null, self::SUBJECT_FAILED);
            if ($e instanceof \local_forumtranslation\translator\config_exception) {
                throw $e;
            }
            self::log("subject of post {$postid} -> {$targetlang} failed: " . $e->getMessage());
            return;
        }

        $plain = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $plain = \core_text::substr(trim(preg_replace('/\s+/u', ' ', $plain)), 0, 255);
        $unchanged = $plain === '' || $plain === $subjectcore
            || languages::base($result->sourcelang) === languages::base($targetlang);
        self::set_subject($postid, $targetlang, $unchanged ? null : $plain, $subjecthash, \core_text::strlen($masked->text));
        if ($logevent) {
            self::trigger_event(post_translated::class, $post, $context, [
                'sourcelang' => $result->sourcelang,
                'targetlang' => $targetlang,
                'service' => $translator->get_name(),
            ]);
        }
    }

    /**
     * Store the translated subject of a post in its cache row.
     *
     * @param int         $postid      Forum post id.
     * @param string      $targetlang  Target language code.
     * @param string|null $subject     Translated subject without reply prefix; null if the original is shown.
     * @param string      $subjecthash SHA-1 of the source subject, or SUBJECT_FAILED.
     * @param int         $chars       Characters sent to the service for the subject.
     * @return void
     */
    private static function set_subject(
        int $postid,
        string $targetlang,
        ?string $subject,
        string $subjecthash,
        int $chars = 0
    ): void {
        global $DB;
        $record = $DB->get_record(
            'local_forumtranslation_cache',
            ['postid' => $postid, 'targetlang' => $targetlang],
            'id, chars'
        );
        if ($record === false) {
            return;
        }
        $record->subject = $subject;
        $record->subjecthash = $subjecthash;
        $record->chars = (int) $record->chars + $chars;
        $DB->update_record('local_forumtranslation_cache', $record);
    }

    /**
     * Trigger a translation event for auditing, if logging is enabled (AK-017.3).
     *
     * The events contain ids, language codes and the service name only, never post content.
     *
     * @param string          $eventclass post_translated or translation_failed.
     * @param \stdClass       $post       Post record (id, discussion, userid).
     * @param \context_module $context    Forum module context.
     * @param array           $other      Event-specific data besides the discussion id.
     * @return void
     */
    private static function trigger_event(string $eventclass, \stdClass $post, \context_module $context, array $other): void {
        if (!get_config('local_forumtranslation', 'enablelogging')) {
            return;
        }
        $eventclass::create([
            'objectid' => (int) $post->id,
            'context' => $context,
            'relateduserid' => (int) $post->userid,
            'other' => ['discussionid' => (int) $post->discussion] + $other,
        ])->trigger();
    }

    /**
     * Write a line to the output of the running task (task log), AK-017.3.
     *
     * Translations only run in ad-hoc tasks, so the messages end up in the
     * task logs (Site administration > Server > Tasks > Task logs).
     *
     * @param string $message Message without personal data.
     * @return void
     */
    public static function log(string $message): void {
        mtrace('local_forumtranslation: ' . $message);
    }

    /**
     * Posts of a forum that have no cache entry for a target language yet
     * (AK-010.2: existing translations are reused), newest first.
     *
     * Deleted posts are skipped. The backlogmaxposts setting limits the
     * retroactive translation to the newest N posts of the forum (0 = all);
     * new posts are always translated when they are written.
     *
     * @param int    $forumid    Forum instance id.
     * @param string $targetlang Target language code.
     * @param int    $limit      Maximum number of post ids to return.
     * @return int[] Post ids without a translation, newest first.
     */
    public static function get_untranslated_posts(int $forumid, string $targetlang, int $limit): array {
        global $DB;
        $params = ['targetlang' => $targetlang, 'forumid' => $forumid];
        $scope = '';

        $maxposts = (int) get_config('local_forumtranslation', 'backlogmaxposts');
        if ($maxposts > 0) {
            $newest = array_keys($DB->get_records_sql(
                "SELECT p.id
                   FROM {forum_posts} p
                   JOIN {forum_discussions} d ON d.id = p.discussion
                  WHERE d.forum = :forumid AND p.deleted = 0
               ORDER BY p.created DESC, p.id DESC",
                ['forumid' => $forumid],
                0,
                $maxposts
            ));
            if (empty($newest)) {
                return [];
            }
            [$insql, $inparams] = $DB->get_in_or_equal($newest, SQL_PARAMS_NAMED, 'newest');
            $scope = " AND p.id {$insql}";
            $params += $inparams;
        }

        $sql = "SELECT p.id
                  FROM {forum_posts} p
                  JOIN {forum_discussions} d ON d.id = p.discussion
             LEFT JOIN {local_forumtranslation_cache} c ON c.postid = p.id AND c.targetlang = :targetlang
                 WHERE d.forum = :forumid AND c.id IS NULL AND p.deleted = 0{$scope}
              ORDER BY p.created DESC, p.id DESC";
        $records = $DB->get_records_sql($sql, $params, 0, $limit);
        return array_keys($records);
    }

    /**
     * Active target languages of a forum, derived from the target-language
     * preferences of users who may see translations (AK-007.9), MUC-cached.
     *
     * @param int $forumid Forum instance id.
     * @return string[] Distinct, allowed target language codes.
     */
    public static function get_active_languages(int $forumid): array {
        $cache = \cache::make('local_forumtranslation', 'activelanguages');
        $cached = $cache->get($forumid);
        if ($cached !== false) {
            return $cached;
        }
        $cm = get_coursemodule_from_instance('forum', $forumid, 0, false, IGNORE_MISSING);
        if (!$cm) {
            return [];
        }
        $langs = self::resolve_active_languages(\context_module::instance($cm->id));
        $cache->set($forumid, $langs);
        return $langs;
    }

    /**
     * Invalidate the cached set of active languages for a forum.
     *
     * @param int $forumid Forum instance id.
     * @return void
     */
    public static function purge_active_languages(int $forumid): void {
        \cache::make('local_forumtranslation', 'activelanguages')->delete($forumid);
    }

    /**
     * The target language codes allowed by the admin setting (AK-003.4).
     *
     * @return string[] Allowed language codes.
     */
    public static function get_allowed_languages(): array {
        $codes = languages::parse_list((string) get_config('local_forumtranslation', 'languages'));
        return $codes ?: languages::DEFAULT_CODES;
    }

    /**
     * Resolve the distinct target languages chosen by users with the
     * viewtranslation capability in a forum context.
     *
     * @param \context $context Forum module context.
     * @return string[] Distinct, allowed target language codes.
     */
    private static function resolve_active_languages(\context $context): array {
        global $DB;
        $users = get_enrolled_users($context, 'local/forumtranslation:viewtranslation', 0, 'u.id');
        if (empty($users)) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal(array_keys($users), SQL_PARAMS_NAMED);
        $params['pref'] = self::PREF_TARGETLANG;
        $values = $DB->get_fieldset_select(
            'user_preferences',
            'DISTINCT value',
            "name = :pref AND userid {$insql}",
            $params
        );
        return array_values(array_intersect($values, self::get_allowed_languages()));
    }

    /**
     * Queue a translate_post task for a post and language without a cache row yet (AK-007.1).
     *
     * No cache row is written here; the task creates it. This runs inside
     * mod_forum's request, possibly within its database transaction, where
     * a unique-index conflict must not occur. A duplicate task is harmless:
     * process_translation() skips content that is already translated.
     *
     * @param int    $postid           Forum post id.
     * @param int    $forumid          Forum instance id.
     * @param string $targetlang       Target language code.
     * @param bool   $checkforexisting Skip queueing if an identical task is already queued.
     * @return void
     */
    private static function queue_single_translation(
        int $postid,
        int $forumid,
        string $targetlang,
        bool $checkforexisting = false
    ): void {
        global $DB;
        if ($DB->record_exists('local_forumtranslation_cache', ['postid' => $postid, 'targetlang' => $targetlang])) {
            return;
        }
        $task = new translate_post();
        $task->set_custom_data(['postid' => $postid, 'forumid' => $forumid, 'targetlang' => $targetlang]);
        \core\task\manager::queue_adhoc_task($task, $checkforexisting);
    }

    /**
     * Queue translations for posts a participant is viewing that have no cache
     * entry for their target language yet.
     *
     * Posts outside the backlog limit (settings_backlogmaxposts) are never
     * translated in advance; they are translated on demand when someone with a
     * target language opens them. Finished translations that only lack the
     * subject are queued as well. Nothing is queued for forums without
     * automatic translation or for languages that are not allowed.
     *
     * @param int    $forumid    Forum instance id.
     * @param string $targetlang Target language of the viewer.
     * @param int[]  $postids    Post ids the viewer may see.
     * @return int[] Post ids that were queued for translation.
     */
    public static function queue_viewed_posts(int $forumid, string $targetlang, array $postids): array {
        global $DB;
        $postids = array_values(array_unique(array_map('intval', $postids)));
        if (empty($postids) || !self::is_forum_enabled($forumid)) {
            return [];
        }
        if (!in_array($targetlang, self::get_allowed_languages(), true)) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal($postids, SQL_PARAMS_NAMED);
        $params['targetlang'] = $targetlang;
        $rows = $DB->get_records_select(
            'local_forumtranslation_cache',
            "postid {$insql} AND targetlang = :targetlang",
            $params,
            '',
            'postid, status, subjecthash'
        );
        $withsubjects = self::translates_subjects();
        $queued = [];
        foreach ($postids as $postid) {
            $row = $rows[$postid] ?? null;
            // Translations made before subjects were translated only lack the subject.
            $finished = $row && in_array((int) $row->status, [self::STATUS_DONE, self::STATUS_NOTNEEDED], true);
            $subjectmissing = $withsubjects && $finished && $row->subjecthash === null;
            if ($row && !$subjectmissing) {
                continue;
            }
            $task = new translate_post();
            $task->set_custom_data(['postid' => $postid, 'forumid' => $forumid, 'targetlang' => $targetlang]);
            \core\task\manager::queue_adhoc_task($task, true);
            $queued[] = $postid;
        }
        return $queued;
    }

    /**
     * Whether post subjects (and with them the discussion titles) are translated too.
     *
     * @return bool True unless an administrator switched it off.
     */
    public static function translates_subjects(): bool {
        $setting = get_config('local_forumtranslation', 'translatesubjects');
        return $setting === false || (bool) $setting;
    }

    /**
     * Split a post subject into its reply prefix ("Re: ", possibly repeated) and the rest.
     *
     * Replies repeat the discussion title behind the prefix; only the rest is
     * translated, so all posts of a discussion share one translated title.
     *
     * @param string $subject Post subject.
     * @return string[] Prefix (may be empty) and the subject without it.
     */
    public static function split_subject(string $subject): array {
        if (preg_match('/^\s*((?:(?:re|aw|antw|sv|vs)\s*:\s*)+)(\S.*)$/isu', $subject, $matches)) {
            return [$matches[1], trim($matches[2])];
        }
        return ['', trim($subject)];
    }

    /**
     * Insert or update a cache row with the given status and fields.
     *
     * @param int    $postid     Forum post id.
     * @param string $targetlang Target language code.
     * @param int    $status     One of the STATUS_* constants.
     * @param array  $extra      Additional column => value pairs to set.
     * @return void
     */
    private static function set_cache_status(int $postid, string $targetlang, int $status, array $extra = []): void {
        global $DB;
        $now = time();
        $record = $DB->get_record('local_forumtranslation_cache', ['postid' => $postid, 'targetlang' => $targetlang]);
        if ($record === false) {
            $record = (object) [
                'postid' => $postid,
                'targetlang' => $targetlang,
                'timecreated' => $now,
            ];
        }
        foreach ($extra as $column => $value) {
            $record->{$column} = $value;
        }
        $record->status = $status;
        $record->timemodified = $now;
        if (empty($record->id)) {
            $DB->insert_record('local_forumtranslation_cache', $record);
        } else {
            $DB->update_record('local_forumtranslation_cache', $record);
        }
    }
}
