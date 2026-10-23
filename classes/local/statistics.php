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

namespace local_forumtranslation\local;

use local_forumtranslation\manager;
use local_forumtranslation\translator\deepl_translator;

/**
 * Figures for the translation report: counts, characters sent, failures, DeepL usage.
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class statistics {
    /**
     * Translation counts and characters sent since a point in time.
     *
     * Characters are counted for successful requests and for requests that
     * found the post already in the target language: both are billed.
     *
     * @param int $since Unix timestamp, 0 for all time.
     * @return array{done: int, failed: int, notneeded: int, chars: int}
     */
    public static function get_summary(int $since = 0): array {
        global $DB;
        $rows = $DB->get_records_sql(
            "SELECT status, COUNT(*) AS n, COALESCE(SUM(chars), 0) AS chars
               FROM {local_forumtranslation_cache}
              WHERE timemodified >= :since
           GROUP BY status",
            ['since' => $since]
        );
        $summary = ['done' => 0, 'failed' => 0, 'notneeded' => 0, 'chars' => 0];
        foreach ($rows as $row) {
            switch ((int) $row->status) {
                case manager::STATUS_DONE:
                    $summary['done'] = (int) $row->n;
                    $summary['chars'] += (int) $row->chars;
                    break;
                case manager::STATUS_FAILED:
                    $summary['failed'] = (int) $row->n;
                    break;
                case manager::STATUS_NOTNEEDED:
                    $summary['notneeded'] = (int) $row->n;
                    $summary['chars'] += (int) $row->chars;
                    break;
            }
        }
        return $summary;
    }

    /**
     * All-time figures per target language.
     *
     * @return array<string, array{done: int, failed: int, chars: int}> Keyed by language code.
     */
    public static function get_by_language(): array {
        global $DB;
        // A recordset: (targetlang, status) pairs have no single unique column for get_records_sql().
        $rows = $DB->get_recordset_sql(
            "SELECT targetlang, status, COUNT(*) AS n, COALESCE(SUM(chars), 0) AS chars
               FROM {local_forumtranslation_cache}
           GROUP BY targetlang, status
           ORDER BY targetlang, status"
        );
        $result = [];
        foreach ($rows as $row) {
            $lang = $row->targetlang;
            $result[$lang] ??= ['done' => 0, 'failed' => 0, 'chars' => 0];
            if ((int) $row->status === manager::STATUS_DONE) {
                $result[$lang]['done'] = (int) $row->n;
            } else if ((int) $row->status === manager::STATUS_FAILED) {
                $result[$lang]['failed'] = (int) $row->n;
            }
            if (in_array((int) $row->status, [manager::STATUS_DONE, manager::STATUS_NOTNEEDED], true)) {
                $result[$lang]['chars'] += (int) $row->chars;
            }
        }
        $rows->close();
        return $result;
    }

    /**
     * The most recent failed translations with the data needed to link to the post.
     *
     * @param int $limit Maximum number of rows.
     * @return \stdClass[] postid, subject, discussion, forumname, targetlang, timemodified.
     */
    public static function get_recent_failures(int $limit = 20): array {
        global $DB;
        return $DB->get_records_sql(
            "SELECT c.id, c.postid, p.subject, p.discussion, f.name AS forumname, c.targetlang, c.timemodified
               FROM {local_forumtranslation_cache} c
               JOIN {forum_posts} p ON p.id = c.postid
               JOIN {forum_discussions} d ON d.id = p.discussion
               JOIN {forum} f ON f.id = d.forum
              WHERE c.status = :failed
           ORDER BY c.timemodified DESC, c.id DESC",
            ['failed' => manager::STATUS_FAILED],
            0,
            $limit
        );
    }

    /**
     * Number of queued translation tasks (single posts and backlog batches).
     *
     * @return int Queued tasks.
     */
    public static function count_queued_tasks(): int {
        global $DB;
        return $DB->count_records_select('task_adhoc', $DB->sql_like('classname', ':classname'), [
            'classname' => '%local_forumtranslation%',
        ]);
    }

    /**
     * DeepL account usage, cached for ten minutes so the report does not query DeepL on every view.
     *
     * @return array{count: int, limit: int}|null Null if the service is not DeepL or usage is unavailable.
     */
    public static function get_deepl_usage(): ?array {
        if (get_config('local_forumtranslation', 'service') !== 'deepl') {
            return null;
        }
        $cache = \cache::make('local_forumtranslation', 'deeplusage');
        $cached = $cache->get('usage');
        if ($cached !== false) {
            return $cached['unavailable'] ?? false ? null : $cached;
        }
        $usage = (new deepl_translator())->get_usage();
        $cache->set('usage', $usage ?? ['unavailable' => true]);
        return $usage;
    }
}
