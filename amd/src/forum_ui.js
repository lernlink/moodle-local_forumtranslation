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
import {getString, getStrings} from 'core/str';
import ModalSaveCancel from 'core/modal_save_cancel';
import ModalEvents from 'core/modal_events';
import Poller, {fetchTranslations} from 'local_forumtranslation/translation_poller';

/** @var {Number} Cache status: queued and waiting. */
const STATUS_PENDING = 0;
/** @var {Number} Cache status: translation completed. */
const STATUS_DONE = 1;
/** @var {Number} Cache status: translation failed. */
const STATUS_FAILED = 2;
/** @var {Number} Cache status: source equals target, nothing to translate. */
const STATUS_NOTNEEDED = 3;

/** @var {String} Component name for getString(). */
const COMPONENT = 'local_forumtranslation';

/**
 * Call a single external function and return its promise.
 *
 * @param {String} methodname Web service method name.
 * @param {Object} args Method arguments.
 * @returns {Promise} Promise resolving with the response.
 */
const callWs = (methodname, args) => Ajax.call([{methodname, args}])[0];

/**
 * Forum post article element for a post id.
 *
 * @param {Number} postid Forum post id.
 * @returns {HTMLElement|null} The post article.
 */
const postArticle = (postid) => document.querySelector(`article[data-post-id="${postid}"]`);

/**
 * Original message container element for a post id.
 *
 * @param {Number} postid Forum post id.
 * @returns {HTMLElement|null} The original post content element.
 */
const postContent = (postid) => document.getElementById(`post-content-${postid}`);

/**
 * Visible forum post ids on the current page.
 *
 * @returns {Number[]} Post ids in document order.
 */
const collectPostIds = () =>
    Array.from(document.querySelectorAll('article[data-post-id]'))
        .map((el) => Number(el.dataset.postId))
        .filter((id) => id > 0);

/**
 * Announce a message to assistive technology via the live status region.
 *
 * @param {Promise<String>|String} message The message, or a promise of it.
 * @returns {Promise<void>}
 */
const announce = async(message) => {
    const region = document.querySelector('[data-region="local-forumtranslation-status"]');
    if (!region) {
        return;
    }
    const text = await message;
    region.textContent = '';
    window.setTimeout(() => {
        region.textContent = text;
    }, 50);
};

/** @var {Number|null} Timer collapsing several resolved posts into one announcement. */
let updatedTimer = null;

/**
 * Announce "translations updated" once, even if several posts resolve at the same time.
 */
const announceUpdated = () => {
    window.clearTimeout(updatedTimer);
    updatedTimer = window.setTimeout(() => announce(getString('status_updated', COMPONENT)), 500);
};

/**
 * Frame the block while it shows the translation; reduce it to its caption line while the original is shown.
 *
 * @param {HTMLElement} block The translation block.
 * @param {Boolean} framed Whether the translation is shown.
 */
const setBlockStyle = (block, framed) => {
    ['border', 'rounded', 'p-2'].forEach((cls) => block.classList.toggle(cls, framed));
    const captionTranslation = block.querySelector('[data-region="caption-translation"]');
    const captionOriginal = block.querySelector('[data-region="caption-original"]');
    if (captionTranslation) {
        captionTranslation.hidden = !framed;
    }
    if (captionOriginal) {
        captionOriginal.hidden = framed;
    }
};

/**
 * Initialise the translation UI on a forum page.
 *
 * @param {Object} config Page config from hook_callbacks.
 * @param {Number} config.forumid Forum instance id.
 * @param {Number} config.cmid Course module id.
 * @param {String} config.targetlang Current user target language ('' = none).
 * @param {Boolean} config.dialogseen Whether the info dialog was dismissed.
 * @param {Boolean} config.showhint Whether to render the hint (US-011).
 * @param {Array} config.languages Allowed languages [{code, name}].
 */
export const init = async(config) => {
    if (document.querySelector('[data-region="local-forumtranslation-selector"]')) {
        // Guard against double initialisation (e.g. AJAX page reloads).
        return;
    }

    const langName = (code) => {
        const match = (config.languages || []).find((l) => l.code === code);
        return match ? match.name : (code || '').toUpperCase();
    };

    const strings = {
        showoriginal: await getString('showoriginal', COMPONENT),
        showtranslation: await getString('showtranslation', COMPONENT),
    };

    const poller = new Poller(config.cmid, async(item) => {
        await renderBlock(item, config, langName);
        if (item.status !== STATUS_PENDING) {
            announceUpdated();
        }
    });

    await renderSelector(config, poller, langName);
    bindGlobalHandlers(config, poller, langName, strings);

    if (!config.dialogseen) {
        showInfoDialog(config);
    }

    if (config.targetlang) {
        await loadTranslations(config, poller, langName);
    }
};

/**
 * Render the target language dropdown and the optional hint, then wire
 * the change handler (US-006c, US-011).
 *
 * @param {Object} config Page config.
 * @param {Poller} poller Translation poller.
 * @param {Function} langName Language code to display name resolver.
 * @returns {Promise<void>}
 */
const renderSelector = async(config, poller, langName) => {
    const main = document.querySelector('[role="main"]');
    if (!main) {
        return;
    }

    let hint = '';
    if (config.showhint) {
        hint = config.targetlang
            ? await getString('hintwithlang', COMPONENT, langName(config.targetlang))
            : await getString('hintnolang', COMPONENT);
    }

    const context = {
        selectid: `local-forumtranslation-lang-${config.cmid}`,
        languages: (config.languages || []).map((l) => ({
            code: l.code,
            name: l.name,
            selected: l.code === config.targetlang,
        })),
        hint: hint,
        nolangselected: config.targetlang === '',
    };

    const {html, js} = await Templates.renderForPromise('local_forumtranslation/language_selector', context);
    const wrapper = document.createElement('div');
    main.insertBefore(wrapper, main.firstChild);
    Templates.replaceNode(wrapper, html, js);

    const select = main.querySelector('[data-action="local-forumtranslation-setlang"]');
    if (select) {
        select.addEventListener('change', () => onLanguageChange(select, config, poller, langName));
    }
};

/**
 * Persist the chosen language and refresh the translation blocks.
 *
 * @param {HTMLSelectElement} select The language dropdown.
 * @param {Object} config Page config.
 * @param {Poller} poller Translation poller.
 * @param {Function} langName Language code to display name resolver.
 * @returns {Promise<void>}
 */
const onLanguageChange = async(select, config, poller, langName) => {
    const targetlang = select.value;
    select.disabled = true;
    try {
        await callWs('local_forumtranslation_set_target_language', {cmid: config.cmid, targetlang});
    } catch (e) {
        window.console.debug('local_forumtranslation setlang error', e);
        select.disabled = false;
        return;
    }
    config.targetlang = targetlang;
    poller.stop();
    resetBlocks();
    await updateHint(config, langName);
    announce(targetlang
        ? getString('status_targetlang', COMPONENT, langName(targetlang))
        : getString('status_notranslation', COMPONENT));
    if (targetlang) {
        await loadTranslations(config, poller, langName);
    }
    select.disabled = false;
};

/**
 * Refresh the info banner text so it matches the current target language.
 *
 * @param {Object} config Page config.
 * @param {Function} langName Language code to display name resolver.
 * @returns {Promise<void>}
 */
const updateHint = async(config, langName) => {
    if (!config.showhint) {
        return;
    }
    const hint = document.querySelector('[data-region="local-forumtranslation-hint"]');
    if (!hint) {
        return;
    }
    hint.textContent = config.targetlang
        ? await getString('hintwithlang', COMPONENT, langName(config.targetlang))
        : await getString('hintnolang', COMPONENT);
};

/**
 * Fetch cached translations for all visible posts and render the blocks,
 * starting the poller for entries that are not resolved yet.
 *
 * @param {Object} config Page config.
 * @param {Poller} poller Translation poller.
 * @param {Function} langName Language code to display name resolver.
 * @returns {Promise<void>}
 */
const loadTranslations = async(config, poller, langName) => {
    const postids = collectPostIds();
    if (!postids.length) {
        return;
    }

    let results = [];
    try {
        results = await fetchTranslations(config.cmid, postids);
    } catch (e) {
        window.console.debug('local_forumtranslation get_translations error', e);
    }

    const byId = {};
    results.forEach((item) => {
        byId[Number(item.postid)] = item;
    });

    const stillPending = [];
    for (const postid of postids) {
        const item = byId[postid] || {postid, status: STATUS_PENDING, targetlang: config.targetlang};
        await renderBlock(item, config, langName);
        if (item.status === STATUS_PENDING) {
            stillPending.push(postid);
        }
    }
    poller.start(stillPending);
};

/**
 * Render or update a single post translation block.
 *
 * @param {Object} item Translation item {postid, status, sourcelang, targetlang, translation}.
 * @param {Object} config Page config.
 * @param {Function} langName Language code to display name resolver.
 * @returns {Promise<void>}
 */
const renderBlock = async(item, config, langName) => {
    const postid = Number(item.postid);

    if (item.status === STATUS_NOTNEEDED) {
        // Original is already in the target language: drop any block, keep original.
        removeBlock(postid);
        showOriginal(postid);
        return;
    }

    const context = {
        postid: postid,
        status: ['pending', 'done', 'failed', 'notneeded'][item.status] || 'pending',
        done: item.status === STATUS_DONE,
        pending: item.status === STATUS_PENDING,
        failed: item.status === STATUS_FAILED,
        translation: item.translation || '',
        targetlang: item.targetlang || config.targetlang,
        fromto: item.status === STATUS_DONE
            ? await getString('translatedfromto', COMPONENT, {
                source: langName(item.sourcelang || ''),
                target: langName(item.targetlang || config.targetlang),
            })
            : '',
    };

    const wrap = ensureWrap(postid);
    const {html, js} = await Templates.renderForPromise('local_forumtranslation/translation_block', context);
    Templates.replaceNodeContents(wrap, html, js);

    if (item.status === STATUS_DONE) {
        // Show the translation in place of the original (AK-008.6).
        const content = postContent(postid);
        if (content) {
            content.hidden = true;
        }
        const block = wrap.querySelector('[data-region="local-forumtranslation-block"]');
        if (block) {
            block.dataset.showing = 'translation';
        }
    } else {
        showOriginal(postid);
    }
};

/**
 * Ensure a wrapper element exists directly after the post content.
 *
 * @param {Number} postid Forum post id.
 * @returns {HTMLElement} The wrapper element.
 */
const ensureWrap = (postid) => {
    let wrap = document.querySelector(`.local-forumtranslation-wrap[data-postid="${postid}"]`);
    if (!wrap) {
        wrap = document.createElement('div');
        wrap.className = 'local-forumtranslation-wrap';
        wrap.dataset.postid = postid;
        const content = postContent(postid);
        if (content) {
            content.insertAdjacentElement('afterend', wrap);
        } else {
            const article = postArticle(postid);
            if (article) {
                article.appendChild(wrap);
            }
        }
    }
    return wrap;
};

/**
 * Remove the translation block of a post, if present.
 *
 * @param {Number} postid Forum post id.
 */
const removeBlock = (postid) => {
    const wrap = document.querySelector(`.local-forumtranslation-wrap[data-postid="${postid}"]`);
    if (wrap) {
        wrap.remove();
    }
};

/**
 * Make the original post content visible again.
 *
 * @param {Number} postid Forum post id.
 */
const showOriginal = (postid) => {
    const content = postContent(postid);
    if (content) {
        content.hidden = false;
    }
};

/**
 * Remove all translation blocks and restore all original contents.
 */
const resetBlocks = () => {
    document.querySelectorAll('.local-forumtranslation-wrap').forEach((wrap) => {
        showOriginal(Number(wrap.dataset.postid));
        wrap.remove();
    });
};

/**
 * Bind delegated click handlers for the toggle and retry actions.
 *
 * @param {Object} config Page config.
 * @param {Poller} poller Translation poller.
 * @param {Function} langName Language code to display name resolver.
 * @param {Object} strings Preloaded toggle strings.
 */
const bindGlobalHandlers = (config, poller, langName, strings) => {
    document.addEventListener('click', (e) => {
        const toggle = e.target.closest('[data-action="local-forumtranslation-toggle"]');
        if (toggle) {
            e.preventDefault();
            onToggle(toggle, strings);
            return;
        }
        const retry = e.target.closest('[data-action="local-forumtranslation-retry"]');
        if (retry) {
            e.preventDefault();
            onRetry(retry, config, poller, langName);
        }
    });
};

/**
 * Toggle between the original post content and its translation (AK-008.6).
 *
 * @param {HTMLElement} link The toggle link that was clicked.
 * @param {Object} strings Preloaded toggle strings.
 */
const onToggle = (link, strings) => {
    const block = link.closest('[data-region="local-forumtranslation-block"]');
    if (!block) {
        return;
    }
    const postid = Number(block.dataset.postid);
    const content = postContent(postid);
    const text = block.querySelector('[data-region="translation-text"]');
    const showingTranslation = block.dataset.showing !== 'original';

    const showOriginalNow = showingTranslation;
    if (content) {
        content.hidden = !showOriginalNow;
    }
    if (text) {
        text.hidden = showOriginalNow;
    }
    link.textContent = showOriginalNow ? strings.showtranslation : strings.showoriginal;
    block.dataset.showing = showOriginalNow ? 'original' : 'translation';
    setBlockStyle(block, !showOriginalNow);
};

/**
 * Re-queue a failed translation and switch the block to pending (AK-014.2).
 *
 * @param {HTMLElement} link The retry link that was clicked.
 * @param {Object} config Page config.
 * @param {Poller} poller Translation poller.
 * @param {Function} langName Language code to display name resolver.
 * @returns {Promise<void>}
 */
const onRetry = async(link, config, poller, langName) => {
    const block = link.closest('[data-region="local-forumtranslation-block"]');
    if (!block) {
        return;
    }
    const postid = Number(block.dataset.postid);
    try {
        const response = await callWs('local_forumtranslation_retry_translation', {cmid: config.cmid, postid});
        if (!response.success) {
            return;
        }
    } catch (e) {
        window.console.debug('local_forumtranslation retry error', e);
        return;
    }
    await renderBlock({postid, status: STATUS_PENDING, targetlang: config.targetlang}, config, langName);
    poller.start([postid]);
};

/**
 * Show the one-time info dialog and persist its dismissal (US-006b).
 *
 * @param {Object} config Page config.
 * @returns {Promise<void>}
 */
const showInfoDialog = async(config) => {
    const [title, body, confirm] = await getStrings([
        {key: 'dialogtitle', component: COMPONENT},
        {key: 'dialogbody', component: COMPONENT},
        {key: 'dialogconfirm', component: COMPONENT},
    ]);

    const modal = await ModalSaveCancel.create({title, body, removeOnClose: true});
    modal.setSaveButtonText(confirm);
    modal.getRoot().find('[data-action="cancel"]').hide();
    modal.getRoot().on(ModalEvents.save, () => modal.hide());
    modal.getRoot().on(ModalEvents.hidden, () => {
        callWs('local_forumtranslation_dismiss_dialog', {cmid: config.cmid}).catch(() => {
            // Best effort: a failed dismissal just shows the dialog again next time.
        });
    });
    modal.show();
};
