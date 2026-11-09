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
 * Admin page to queue all failed translations again after a configuration fix.
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_forumtranslation\manager;

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

admin_externalpage_setup('local_forumtranslation_retryfailed');

$confirm = optional_param('confirm', 0, PARAM_BOOL);

$PAGE->set_url(new moodle_url('/local/forumtranslation/retryfailed.php'));
$PAGE->set_title(get_string('retryfailed', 'local_forumtranslation'));

$reporturl = new moodle_url('/local/forumtranslation/report.php');

if ($confirm) {
    require_sesskey();
    $count = manager::retry_failed_translations();
    redirect(
        $reporturl,
        get_string('retryfaileddone', 'local_forumtranslation', $count),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

$failedcount = $DB->count_records('local_forumtranslation_cache', ['status' => manager::STATUS_FAILED]);

echo $OUTPUT->header();
echo $OUTPUT->confirm(
    get_string('retryfailedconfirm', 'local_forumtranslation', $failedcount),
    new moodle_url('/local/forumtranslation/retryfailed.php', ['confirm' => 1, 'sesskey' => sesskey()]),
    $reporturl
);
echo $OUTPUT->footer();
