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

import Ajax from 'core/ajax';

/** @var {Number[]} Backoff delays in milliseconds. */
const BACKOFF = [2000, 4000, 8000, 15000];

/**
 * @var {Number} Stop polling after this many milliseconds. Translations run in
 * ad-hoc tasks, which on many sites only start with the next cron run.
 */
const MAX_DURATION = 300000;

/** @var {Number} Post ids per web service call (the server accepts at most 200). */
const CHUNK_SIZE = 100;

/**
 * Fetch translation states for any number of posts.
 *
 * Long discussions are split into chunks; core/ajax sends all chunks in
 * a single HTTP request.
 *
 * @param {Number} cmid Course module id.
 * @param {Number[]} postids Post ids.
 * @param {Number[]} discussionids Discussion ids whose translated title is needed (discussion list).
 * @returns {Promise<Object[]>} Translation states of all chunks.
 */
const fetchTranslations = async(cmid, postids, discussionids = []) => {
    const requests = [];
    for (let i = 0; i < postids.length; i += CHUNK_SIZE) {
        requests.push({
            methodname: 'local_forumtranslation_get_translations',
            args: {cmid: cmid, postids: postids.slice(i, i + CHUNK_SIZE), discussionids: []},
        });
    }
    for (let i = 0; i < discussionids.length; i += CHUNK_SIZE) {
        requests.push({
            methodname: 'local_forumtranslation_get_translations',
            args: {cmid: cmid, postids: [], discussionids: discussionids.slice(i, i + CHUNK_SIZE)},
        });
    }
    if (!requests.length) {
        return [];
    }
    const results = [];
    for (const response of Ajax.call(requests)) {
        results.push(...await response);
    }
    return results;
};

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
        this.timer = null;
        this.attempt = 0;
        this.startedAt = 0;
        this.generation = 0;
    }

    /**
     * Fetch translation states for posts and discussion titles.
     *
     * A static method instead of a named export: Moodle's AMD build returns
     * the default export as the module, which hides named exports from importers.
     *
     * @param {Number} cmid Course module id.
     * @param {Number[]} postids Post ids.
     * @param {Number[]} discussionids Discussion ids whose translated title is needed.
     * @returns {Promise<Object[]>} Translation states.
     */
    static fetchTranslations(cmid, postids, discussionids = []) {
        return fetchTranslations(cmid, postids, discussionids);
    }

    /**
     * Start polling for the given post ids.
     *
     * @param {Number[]} postids Post ids still pending.
     */
    start(postids) {
        if (!postids || !postids.length) {
            return;
        }
        postids.forEach((id) => this.pending.add(Number(id)));
        if (!this.startedAt) {
            this.startedAt = Date.now();
        }
        if (!this.timer) {
            this.schedule();
        }
    }

    /**
     * Schedule the next poll tick using the current backoff step.
     */
    schedule() {
        const delay = BACKOFF[Math.min(this.attempt, BACKOFF.length - 1)];
        this.timer = setTimeout(() => this.tick(), delay);
    }

    /**
     * Poll get_translations once and dispatch updates.
     *
     * @returns {Promise<void>}
     */
    async tick() {
        this.timer = null;
        if (!this.pending.size) {
            return;
        }
        if (Date.now() - this.startedAt > MAX_DURATION) {
            this.stop();
            return;
        }
        const postids = Array.from(this.pending);
        const generation = this.generation;
        try {
            const results = await fetchTranslations(this.cmid, postids);
            if (generation !== this.generation) {
                // Stopped while the request was running (e.g. language changed): drop stale results.
                return;
            }
            results.forEach((item) => {
                this.onUpdate(item);
                if (item.status !== 0 && !item.subjectpending) {
                    this.pending.delete(Number(item.postid));
                }
            });
        } catch (e) {
            // Transient error: keep the posts pending and retry on the next tick.
            window.console.debug('local_forumtranslation poller error', e);
        }
        if (generation !== this.generation || this.timer) {
            // Stopped or restarted meanwhile: the new run schedules itself.
            return;
        }
        this.attempt++;
        if (this.pending.size) {
            this.schedule();
        }
    }

    /**
     * Stop all polling and reset the backoff, so a later start() begins afresh.
     */
    stop() {
        if (this.timer) {
            clearTimeout(this.timer);
        }
        this.timer = null;
        this.pending.clear();
        this.attempt = 0;
        this.startedAt = 0;
        this.generation++;
    }
}
