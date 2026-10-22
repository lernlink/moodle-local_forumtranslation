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
 * Admin page to purge the translation cache (AK-015.4, AK-017.4).
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

admin_externalpage_setup('local_forumtranslation_purgecache');

$confirm = optional_param('confirm', 0, PARAM_BOOL);

$PAGE->set_url(new moodle_url('/local/forumtranslation/purgecache.php'));
$PAGE->set_title(get_string('purgecache', 'local_forumtranslation'));

if ($confirm) {
    require_sesskey();
    \local_forumtranslation\manager::purge_cache();
    redirect(
        new moodle_url('/admin/settings.php', ['section' => 'local_forumtranslation']),
        get_string('purgecachedone', 'local_forumtranslation'),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

echo $OUTPUT->header();
echo $OUTPUT->confirm(
    get_string('purgecacheconfirm', 'local_forumtranslation'),
    new moodle_url('/local/forumtranslation/purgecache.php', ['confirm' => 1, 'sesskey' => sesskey()]),
    new moodle_url('/admin/settings.php', ['section' => 'local_forumtranslation'])
);
echo $OUTPUT->footer();
