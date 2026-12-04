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
 * Admin report: service usage, translation statistics and recent failures.
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_forumtranslation\local\languages;
use local_forumtranslation\local\statistics;

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

admin_externalpage_setup('local_forumtranslation_report');

$PAGE->set_url(new moodle_url('/local/forumtranslation/report.php'));
$PAGE->set_title(get_string('report', 'local_forumtranslation'));

$service = get_config('local_forumtranslation', 'service') ?: 'coreai';
$now = time();
// Thousands separators as in the DeepL dashboard, localised like the rest of Moodle.
$fmt = fn(int $n): string => number_format($n, 0, get_string('decsep', 'langconfig'), get_string('thousandssep', 'langconfig'));

$periodstarts = [
    'report_period_24h' => $now - DAYSECS,
    'report_period_7d' => $now - 7 * DAYSECS,
    'report_period_30d' => $now - 30 * DAYSECS,
    'report_period_all' => 0,
];
$periods = [];
foreach ($periodstarts as $label => $since) {
    $periods[] = ['label' => get_string($label, 'local_forumtranslation')] + array_map($fmt, statistics::get_summary($since));
}

$languages = [];
foreach (statistics::get_by_language() as $code => $figures) {
    $languages[] = ['code' => $code, 'name' => languages::get_name($code)] + array_map($fmt, $figures);
}

$failedcount = $DB->count_records('local_forumtranslation_cache', ['status' => \local_forumtranslation\manager::STATUS_FAILED]);

$failures = [];
foreach (statistics::get_recent_failures() as $failure) {
    $failures[] = [
        'subject' => format_string($failure->subject),
        'forumname' => format_string($failure->forumname),
        'url' => (new moodle_url('/mod/forum/discuss.php', ['d' => $failure->discussion], 'p' . $failure->postid))->out(false),
        'language' => languages::get_name($failure->targetlang),
        'time' => userdate($failure->timemodified),
    ];
}

$context = [
    'servicename' => get_string('service_' . $service, 'local_forumtranslation'),
    'isdeepl' => $service === 'deepl',
    'iscoreai' => $service !== 'deepl',
    'periods' => $periods,
    'languages' => $languages,
    'haslanguages' => !empty($languages),
    'queuedtasks' => statistics::count_queued_tasks(),
    'failures' => $failures,
    'hasfailures' => !empty($failures),
    'purgeurl' => (new moodle_url('/local/forumtranslation/purgecache.php'))->out(false),
    'failedcount' => $failedcount,
    'hasfailedcount' => $failedcount > 0,
    'retryfailedurl' => (new moodle_url('/local/forumtranslation/retryfailed.php'))->out(false),
    'settingsurl' => (new moodle_url('/admin/settings.php', ['section' => 'local_forumtranslation']))->out(false),
];

if ($service === 'deepl') {
    $usage = statistics::get_deepl_usage();
    $context['deeplusage'] = $usage === null ? null : [
        'count' => $fmt($usage['count']),
        'limit' => $fmt($usage['limit']),
        'percent' => $usage['limit'] > 0 ? (int) round($usage['count'] / $usage['limit'] * 100) : 0,
        'hasperiod' => $usage['periodstart'] !== null && $usage['periodend'] !== null,
        'periodstart' => $usage['periodstart'] ? userdate($usage['periodstart'], get_string('strftimedate', 'langconfig')) : '',
        'periodend' => $usage['periodend'] ? userdate($usage['periodend'], get_string('strftimedate', 'langconfig')) : '',
    ];
} else {
    // Link to Moodle's own AI usage report (Reports > AI reports > AI usage).
    $aiusage = admin_get_root()->locate('aiusagereport');
    $context['aiusageurl'] = $aiusage instanceof admin_externalpage ? $aiusage->url->out(false) : null;
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('report', 'local_forumtranslation'));
echo $OUTPUT->render_from_template('local_forumtranslation/report', $context);
echo $OUTPUT->footer();
