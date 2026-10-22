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
 * External function definitions for local_forumtranslation.
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    // US-008: batch fetch cached translations for posts on the current page.
    'local_forumtranslation_get_translations' => [
        'classname' => 'local_forumtranslation\external\get_translations',
        'description' => 'Get cached translations for a list of forum posts in the user target language.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'local/forumtranslation:viewtranslation',
    ],
    // US-006c: store the user target language preference and queue backlog translation.
    'local_forumtranslation_set_target_language' => [
        'classname' => 'local_forumtranslation\external\set_target_language',
        'description' => 'Set the user target language preference and queue translations for existing posts.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/forumtranslation:viewtranslation',
    ],
    // US-014 / AK-014.2: manual retry of a failed translation.
    'local_forumtranslation_retry_translation' => [
        'classname' => 'local_forumtranslation\external\retry_translation',
        'description' => 'Re-queue a failed translation task for a single post.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/forumtranslation:viewtranslation',
    ],
    // US-006b / AK-006b.4: remember that the info dialog was dismissed.
    'local_forumtranslation_dismiss_dialog' => [
        'classname' => 'local_forumtranslation\external\dismiss_dialog',
        'description' => 'Store the user preference that the info dialog was acknowledged for a forum.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/forumtranslation:viewtranslation',
    ],
];
