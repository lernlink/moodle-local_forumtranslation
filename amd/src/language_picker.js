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
 * Admin setting for the active target languages: add a language from the
 * dropdown, remove it with the × on its chip. The hidden input carries the
 * comma-separated codes that are saved with the settings form.
 *
 * @module     local_forumtranslation/language_picker
 * @copyright  2026 lern.link GmbH
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Templates from 'core/templates';
import {getString} from 'core/str';

/** @var {String} Component name for getString(). */
const COMPONENT = 'local_forumtranslation';

/**
 * Initialise the picker.
 *
 * @param {String} selectId Id of the "add language" dropdown.
 */
export const init = (selectId) => {
    const select = document.getElementById(selectId);
    const root = select?.closest('[data-region="local-forumtranslation-languages"]');
    if (!root) {
        return;
    }
    const list = root.querySelector('[data-region="active"]');
    const input = root.querySelector('[data-region="value"]');
    const warning = root.querySelector('[data-region="warning"]');
    const minimum = Number(root.dataset.minimum) || 0;

    const sync = () => {
        const codes = Array.from(list.querySelectorAll('[data-region="chip"]')).map((chip) => chip.dataset.code);
        input.value = codes.join(',');
        warning.hidden = codes.length >= minimum;
    };

    select.addEventListener('change', async() => {
        const option = select.selectedOptions[0];
        if (!option || !option.value) {
            return;
        }
        const code = option.value;
        const name = option.textContent.trim();
        const removelabel = await getString('settings_languages_remove', COMPONENT, name);
        const {html, js} = await Templates.renderForPromise('local_forumtranslation/admin_language_chip', {
            code, name, removelabel,
        });
        Templates.appendNodeContents(list, html, js);
        option.remove();
        select.value = '';
        sync();
    });

    list.addEventListener('click', (e) => {
        const button = e.target.closest('[data-action="remove"]');
        if (!button) {
            return;
        }
        const chip = button.closest('[data-region="chip"]');
        addOption(select, chip.dataset.code, chip.querySelector('[data-region="name"]').textContent.trim());
        chip.remove();
        sync();
        select.focus();
    });
};

/**
 * Put a language back into the dropdown, keeping the options sorted by name.
 *
 * @param {HTMLSelectElement} select The dropdown.
 * @param {String} code Language code.
 * @param {String} name Language name.
 */
const addOption = (select, code, name) => {
    const option = document.createElement('option');
    option.value = code;
    option.textContent = name;
    // The first option is the placeholder.
    const after = Array.from(select.options).slice(1).find((o) => o.textContent.localeCompare(name) > 0);
    select.insertBefore(option, after || null);
};
