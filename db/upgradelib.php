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
 * Upgrade helper functions for local_forumtranslation.
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Rename the legacy 'openai' service identifier to 'coreai'.
 *
 * The backend always used the Moodle AI subsystem (core_ai) and therefore
 * whichever AI provider the site has configured, not OpenAI specifically.
 * Migrates both the admin setting and the service column of cached translations.
 *
 * @return void
 */
function local_forumtranslation_rename_openai_service(): void {
    global $DB;

    if (get_config('local_forumtranslation', 'service') === 'openai') {
        set_config('service', 'coreai', 'local_forumtranslation');
    }

    $DB->set_field('local_forumtranslation_cache', 'service', 'coreai', ['service' => 'openai']);
}

/**
 * Delete translations of deleted posts and settings of deleted forums.
 *
 * Earlier versions did not react to post, forum or course deletion, so
 * existing sites may hold translations of posts that no longer exist.
 * They are personal data of the post author and must be removed.
 * Kept separate from manager::delete_orphaned_data() so this upgrade step
 * does not change if the runtime API changes later.
 *
 * @return void
 */
function local_forumtranslation_delete_orphaned_data(): void {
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

    $settingids = $DB->get_fieldset_sql(
        "SELECT s.id
           FROM {local_forumtranslation_forum} s
      LEFT JOIN {forum} f ON f.id = s.forumid
          WHERE f.id IS NULL"
    );
    foreach (array_chunk($settingids, 1000) as $chunk) {
        $DB->delete_records_list('local_forumtranslation_forum', 'id', $chunk);
    }
}
