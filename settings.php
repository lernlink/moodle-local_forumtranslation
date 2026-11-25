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
 * Admin settings for local_forumtranslation.
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_forumtranslation', get_string('pluginname', 'local_forumtranslation'));
    $ADMIN->add('localplugins', $settings);

    // Translation report: service usage, statistics and recent failures.
    $ADMIN->add('localplugins', new admin_externalpage(
        'local_forumtranslation_report',
        get_string('report', 'local_forumtranslation'),
        new moodle_url('/local/forumtranslation/report.php'),
        'moodle/site:config'
    ));

    // Hidden page behind the purge link below; admin_externalpage_setup() needs an external page.
    $ADMIN->add('localplugins', new admin_externalpage(
        'local_forumtranslation_purgecache',
        get_string('purgecache', 'local_forumtranslation'),
        new moodle_url('/local/forumtranslation/purgecache.php'),
        'moodle/site:config',
        true
    ));
    // Hidden page behind the "retry all failed translations" button of the report.
    $ADMIN->add('localplugins', new admin_externalpage(
        'local_forumtranslation_retryfailed',
        get_string('retryfailed', 'local_forumtranslation'),
        new moodle_url('/local/forumtranslation/retryfailed.php'),
        'moodle/site:config',
        true
    ));

    // US-017 / AK-017.1: privacy notice about external services.
    $settings->add(new admin_setting_heading(
        'local_forumtranslation/privacynotice',
        get_string('settings_privacy_heading', 'local_forumtranslation'),
        get_string('settings_privacy_notice', 'local_forumtranslation')
    ));

    // US-001 / AK-001.1: translation service selection.
    $settings->add(new admin_setting_configselect(
        'local_forumtranslation/service',
        get_string('settings_service', 'local_forumtranslation'),
        get_string('settings_service_desc', 'local_forumtranslation'),
        'coreai',
        [
            'coreai' => get_string('service_coreai', 'local_forumtranslation'),
            'deepl' => get_string('service_deepl', 'local_forumtranslation'),
        ]
    ));

    // US-001 / AK-001.3: DeepL Pro API key (only relevant when service = deepl).
    $settings->add(new admin_setting_configpasswordunmask(
        'local_forumtranslation/deeplapikey',
        get_string('settings_deeplapikey', 'local_forumtranslation'),
        get_string('settings_deeplapikey_desc', 'local_forumtranslation'),
        ''
    ));
    $settings->hide_if('local_forumtranslation/deeplapikey', 'local_forumtranslation/service', 'neq', 'deepl');

    // US-002 / AK-002.1: global default for new forums (default: disabled).
    $settings->add(new admin_setting_configcheckbox(
        'local_forumtranslation/defaultenabled',
        get_string('settings_defaultenabled', 'local_forumtranslation'),
        get_string('settings_defaultenabled_desc', 'local_forumtranslation'),
        0
    ));

    // US-003 / AK-003.1: active target languages (chips + add dropdown, any DeepL target language).
    $settings->add(new \local_forumtranslation\admin\setting_languages());

    // Translate post subjects, and with them the discussion titles.
    $settings->add(new admin_setting_configcheckbox(
        'local_forumtranslation/translatesubjects',
        get_string('settings_translatesubjects', 'local_forumtranslation'),
        get_string('settings_translatesubjects_desc', 'local_forumtranslation'),
        1
    ));

    // US-011 / AK-011.4: show the hint above the discussion list.
    $settings->add(new admin_setting_configcheckbox(
        'local_forumtranslation/showhint',
        get_string('settings_showhint', 'local_forumtranslation'),
        get_string('settings_showhint_desc', 'local_forumtranslation'),
        0
    ));

    // US-016 / AK-016.5: batch size per task runner iteration.
    $settings->add(new admin_setting_configtext(
        'local_forumtranslation/batchsize',
        get_string('settings_batchsize', 'local_forumtranslation'),
        get_string('settings_batchsize_desc', 'local_forumtranslation'),
        50,
        PARAM_INT
    ));

    // Cost control: newest posts per forum translated retroactively when a participant picks a language (0 = all).
    $settings->add(new admin_setting_configtext(
        'local_forumtranslation/backlogmaxposts',
        get_string('settings_backlogmaxposts', 'local_forumtranslation'),
        get_string('settings_backlogmaxposts_desc', 'local_forumtranslation'),
        200,
        PARAM_INT
    ));

    // US-017 / AK-017.3: toggle translation request logging.
    $settings->add(new admin_setting_configcheckbox(
        'local_forumtranslation/enablelogging',
        get_string('settings_enablelogging', 'local_forumtranslation'),
        get_string('settings_enablelogging_desc', 'local_forumtranslation'),
        1
    ));

    // Anonymisation (pseudonymisation) settings.
    $settings->add(new admin_setting_heading(
        'local_forumtranslation/anonymisationheading',
        get_string('settings_anonymisation_heading', 'local_forumtranslation'),
        get_string('settings_anonymisation_desc', 'local_forumtranslation')
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_forumtranslation/anonymise',
        get_string('settings_anonymise', 'local_forumtranslation'),
        get_string('settings_anonymise_desc', 'local_forumtranslation'),
        1
    ));

    $settings->add(new admin_setting_configmulticheckbox(
        'local_forumtranslation/anonymisecategories',
        get_string('settings_anonymisecategories', 'local_forumtranslation'),
        get_string('settings_anonymisecategories_desc', 'local_forumtranslation'),
        ['email' => 1, 'phone' => 1, 'iban' => 1, 'ips' => 1, 'exturls' => 0, 'participantnames' => 1],
        [
            'email' => get_string('anoncat_email', 'local_forumtranslation'),
            'phone' => get_string('anoncat_phone', 'local_forumtranslation'),
            'iban' => get_string('anoncat_iban', 'local_forumtranslation'),
            'ips' => get_string('anoncat_ips', 'local_forumtranslation'),
            'exturls' => get_string('anoncat_exturls', 'local_forumtranslation'),
            'participantnames' => get_string('anoncat_participantnames', 'local_forumtranslation'),
        ]
    ));
    $settings->hide_if('local_forumtranslation/anonymisecategories', 'local_forumtranslation/anonymise', 'neq', '1');

    // US-015 / AK-015.4, US-017 / AK-017.4: link to the cache purge admin tool.
    $settings->add(new admin_setting_description(
        'local_forumtranslation/purgecache',
        get_string('settings_purgecache', 'local_forumtranslation'),
        html_writer::link(
            new moodle_url('/local/forumtranslation/purgecache.php'),
            get_string('settings_purgecache_link', 'local_forumtranslation')
        )
    ));

    $settings->add(new admin_setting_description(
        'local_forumtranslation/reportlink',
        get_string('report', 'local_forumtranslation'),
        html_writer::link(
            new moodle_url('/local/forumtranslation/report.php'),
            get_string('settings_report_link', 'local_forumtranslation')
        )
    ));
}
