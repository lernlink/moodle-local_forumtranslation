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
 * Upgrade steps for local_forumtranslation.
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/upgradelib.php');

/**
 * Execute local_forumtranslation upgrade steps from the given old version.
 *
 * @param int $oldversion The version we are upgrading from.
 * @return bool Always true.
 */
function xmldb_local_forumtranslation_upgrade($oldversion) {
    global $DB;
    $dbman = $DB->get_manager();

    if ($oldversion < 2026102200) {
        // Rename the 'openai' service identifier to 'coreai' (setting and cache rows).
        local_forumtranslation_rename_openai_service();

        upgrade_plugin_savepoint(true, 2026102200, 'local', 'forumtranslation');
    }

    if ($oldversion < 2026102202) {
        // Remove translations of already deleted posts and settings of deleted forums (GDPR).
        local_forumtranslation_delete_orphaned_data();

        upgrade_plugin_savepoint(true, 2026102202, 'local', 'forumtranslation');
    }

    if ($oldversion < 2026102207) {
        $table = new xmldb_table('local_forumtranslation_cache');

        // Hash of the translated message: skip API calls for content that is already translated.
        $field = new xmldb_field('sourcehash', XMLDB_TYPE_CHAR, '40', null, null, null, null, 'service');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // The failure counter was never used for anything.
        $field = new xmldb_field('failcount');
        if ($dbman->field_exists($table, $field)) {
            $dbman->drop_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2026102207, 'local', 'forumtranslation');
    }

    if ($oldversion < 2026102301) {
        // Characters sent per translation, for the usage statistics in the translation report.
        $table = new xmldb_table('local_forumtranslation_cache');
        $field = new xmldb_field('chars', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'sourcehash');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2026102301, 'local', 'forumtranslation');
    }

    if ($oldversion < 2026112500) {
        // Translated post subjects (discussion titles). Existing translations get theirs when they are viewed next.
        $table = new xmldb_table('local_forumtranslation_cache');
        $field = new xmldb_field('subject', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'chars');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $field = new xmldb_field('subjecthash', XMLDB_TYPE_CHAR, '40', null, null, null, null, 'subject');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2026112500, 'local', 'forumtranslation');
    }

    return true;
}
