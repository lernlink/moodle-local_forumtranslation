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
 * Ad-hoc task translating a single post into one target language (US-007).
 *
 * Custom data: postid, forumid, targetlang.
 * Pipeline: mask (anonymizer) -> translate (backend) -> unmask -> cache.
 * Transient backend errors are retried via Moodle's standard ad-hoc retry
 * (AK-007.8). Configuration errors (missing or invalid credentials,
 * exhausted quota, no AI provider) are not retried: the translation stays
 * failed until a user retries it manually.
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class translate_post extends \core\task\adhoc_task {
    /**
     * Execute the translation pipeline for one post and language.
     *
     * @return void
     */
    public function execute(): void {
        $data = $this->get_custom_data();
        $forumid = (int) $data->forumid;

        // The forum may have been disabled after the task was queued.
        if (!\local_forumtranslation\manager::is_forum_enabled($forumid)) {
            return;
        }

        try {
            \local_forumtranslation\manager::process_translation(
                (int) $data->postid,
                $forumid,
                (string) $data->targetlang
            );
        } catch (\local_forumtranslation\translator\config_exception $e) {
            \local_forumtranslation\manager::log('not retried, configuration error: ' . $e->getMessage());
        }
    }
}
