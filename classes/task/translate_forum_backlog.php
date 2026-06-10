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

namespace local_forumtranslation\task;

/**
 * Ad-hoc task translating the existing posts of a forum into one
 * target language in batches (US-010, AK-016.5).
 *
 * Custom data: forumid, targetlang.
 * Processes at most the configured batch size per run and re-queues
 * itself while untranslated posts remain (AK-010.3).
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
        // TODO (Stage 4):
        // 1. Select up to batchsize posts of the forum without a cache
        //    entry for targetlang (AK-010.2: reuse existing translations).
        // 2. Run the same pipeline as translate_post per post.
        // 3. If more posts remain, queue a new instance of this task.
    }
}
