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

namespace local_forumtranslation\task;

/**
 * Ad-hoc task translating the existing posts of a forum into one
 * target language in batches (US-010, AK-016.5).
 *
 * Custom data: forumid, targetlang.
 * Processes at most the configured batch size per run and re-queues
 * itself while untranslated posts remain (AK-010.3). A configuration
 * error stops the batch without a retry: every further request would
 * fail the same way.
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class translate_forum_backlog extends \core\task\adhoc_task {
    /**
     * Process one batch of untranslated posts.
     *
     * @return void
     */
    public function execute(): void {
        $data = $this->get_custom_data();
        $forumid = (int) $data->forumid;
        $targetlang = (string) $data->targetlang;

        if (!\local_forumtranslation\manager::is_forum_enabled($forumid)) {
            return;
        }

        $batchsize = (int) get_config('local_forumtranslation', 'batchsize');
        if ($batchsize <= 0) {
            $batchsize = 50;
        }

        $postids = \local_forumtranslation\manager::get_untranslated_posts($forumid, $targetlang, $batchsize);
        foreach ($postids as $postid) {
            try {
                \local_forumtranslation\manager::process_translation($postid, $forumid, $targetlang);
            } catch (\local_forumtranslation\translator\config_exception $e) {
                \local_forumtranslation\manager::log('backlog stopped, configuration error: ' . $e->getMessage());
                return;
            } catch (\Throwable $e) {
                // The post is marked as failed; carry on with the rest of the batch. Users can
                // retry the post, administrators all failed translations from the report.
                \local_forumtranslation\manager::log("post {$postid} ({$targetlang}) failed: " . $e->getMessage());
            }
        }

        // Re-queue while untranslated posts remain (AK-010.3).
        $batchwasfull = count($postids) >= $batchsize;
        if ($batchwasfull && \local_forumtranslation\manager::get_untranslated_posts($forumid, $targetlang, 1)) {
            \local_forumtranslation\manager::queue_forum_backlog($forumid, $targetlang, false);
        }
    }
}
