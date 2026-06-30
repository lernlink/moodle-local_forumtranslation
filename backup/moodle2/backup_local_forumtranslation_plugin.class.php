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
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle. If not, see <https://www.gnu.org/licenses/>.

/**
 * Backup support for the per-forum translation setting (US-005).
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Attaches the per-forum enabled flag to the forum activity backup.
 *
 * The translation cache is intentionally not backed up: it is regenerated
 * on demand after restore (AK-017.4).
 */
class backup_local_forumtranslation_plugin extends backup_local_plugin {

    /**
     * Define the plugin structure attached to a forum module backup.
     *
     * @return backup_plugin_element The plugin element.
     */
    protected function define_module_plugin_structure() {
        $plugin = $this->get_plugin_element();

        $pluginwrapper = new backup_nested_element($this->get_recommended_name());
        $plugin->add_child($pluginwrapper);

        $setting = new backup_nested_element('forumtranslation', ['id'], ['enabled', 'timemodified']);
        $pluginwrapper->add_child($setting);

        // The per-forum row is keyed by the forum instance id (forum.id).
        $setting->set_source_table('local_forumtranslation_forum', ['forumid' => backup::VAR_ACTIVITYID]);

        return $plugin;
    }
}
