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
 * Forum translation UI: info dialog, target language dropdown,
 * per-post translation blocks with original/translation toggle.
 *
 * @module     local_forumtranslation/forum_ui
 * @copyright  2026 lern.link GmbH
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Templates from 'core/templates';
import Ajax from 'core/ajax';
import {getString} from 'core/str';
import ModalSaveCancel from 'core/modal_save_cancel';
import Poller from 'local_forumtranslation/translation_poller';

/**
 * Initialise the translation UI on a forum page.
 *
 * @param {Object} config Page config from hook_callbacks.
 * @param {Number} config.forumid Forum instance id.
 * @param {Number} config.cmid Course module id.
 * @param {String} config.targetlang Current user target language ('' = none).
 * @param {Boolean} config.dialogseen Whether the info dialog was dismissed.
 * @param {Boolean} config.showhint Whether to render the hint (US-011).
 */
export const init = (config) => {
    // TODO (Stage 5):
    // 1. Render the target language dropdown above the discussion list
    //    (templates/language_selector.mustache, AK-006c.1).
    // 2. Show the info dialog once per forum (AK-006b, focus management,
    //    aria-modal, Escape) and persist dismissal via dismiss_dialog WS.
    // 3. If a target language is set: collect visible post ids, call
    //    get_translations in one batch, render translation blocks
    //    (templates/translation_block.mustache) below each post.
    // 4. Start the poller for pending translations (AK-008.8/9).
    // 5. Wire up the original/translation toggle (client-side, AK-008.6)
    //    and the retry link (AK-014.2).
    window.console.debug('local_forumtranslation init', config, Templates, Ajax, getString, ModalSaveCancel, Poller);
};
