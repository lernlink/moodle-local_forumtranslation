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
 * Ad-hoc task translating a single post into one target language (US-007).
 *
 * Custom data: postid, forumid, targetlang.
 * Pipeline: mask (anonymizer) -> translate (backend) -> unmask -> cache.
 * Retries up to 3 times via Moodle's standard ad-hoc retry (AK-007.8).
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
        // TODO (Stage 4):
        // 1. Load post; skip if deleted or forum disabled meanwhile.
        // 2. anonymizer::mask() if enabled (in-memory map only).
        // 3. factory::create()->translate() with auto language detection.
        // 4. Skip + STATUS_NOTNEEDED if sourcelang === targetlang (AK-007.4)
        //    or sourcelang unsupported (AK-009.3).
        // 5. anonymizer::unmask() with token validation (discard on loss).
        // 6. Store result in local_forumtranslation_cache (AK-015.1).
        // 7. Log request if enablelogging is on (AK-017.2).
        // 8. On failure: increment failcount, set STATUS_FAILED, rethrow
        //    for Moodle retry handling (AK-007.7, AK-014).
    }
}
