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

/**
 * Polls pending translations with exponential backoff (AK-008.9, AK-016.4).
 *
 * @module     local_forumtranslation/translation_poller
 * @copyright  2026 lern.link GmbH
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Poller for pending post translations.
 */
export default class Poller {
    /**
     * @param {Number} cmid Course module id.
     * @param {Function} onUpdate Callback invoked with resolved translations.
     */
    constructor(cmid, onUpdate) {
        this.cmid = cmid;
        this.onUpdate = onUpdate;
        this.pending = new Set();
    }

    /**
     * Start polling for the given post ids.
     *
     * @param {Number[]} postids Post ids still pending.
     */
    start(postids) {
        postids.forEach((id) => this.pending.add(id));
        // TODO (Stage 5): poll get_translations with backoff 2s/4s/8s,
        // stop after ~60s, remove resolved posts from this.pending and
        // invoke this.onUpdate per batch.
    }

    /**
     * Stop all polling.
     */
    stop() {
        this.pending.clear();
    }
}
