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
 * Restore support for the per-forum translation setting (US-005).
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Restores the per-forum enabled flag from a forum activity backup.
 */
class restore_local_forumtranslation_plugin extends restore_local_plugin {

    /** @var int|null Captured enabled flag, applied after the module is restored. */
    protected $enabled = null;

    /**
     * Define the paths handled when restoring a forum module.
     *
     * @return restore_path_element[] Paths to process.
     */
    protected function define_module_plugin_structure() {
        return [
            new restore_path_element('forumtranslation', $this->get_pathfor('/forumtranslation')),
        ];
    }

    /**
     * Capture the per-forum translation setting from the backup data.
     *
     * The new forum instance does not exist yet at this point (module.xml
     * is restored before the activity), so the value is stored and written
     * in {@see after_restore_module()}.
     *
     * @param array|object $data The serialised backup data.
     * @return void
     */
    public function process_forumtranslation($data) {
        $data = (object) $data;
        $this->enabled = (int) $data->enabled;
    }

    /**
     * Persist the captured setting once the forum instance has been created.
     *
     * @return void
     */
    public function after_restore_module() {
        global $DB;
        if ($this->enabled === null) {
            return;
        }
        $forumid = (int) $DB->get_field('course_modules', 'instance', ['id' => $this->task->get_moduleid()]);
        if ($forumid > 0 && !$DB->record_exists('local_forumtranslation_forum', ['forumid' => $forumid])) {
            $DB->insert_record('local_forumtranslation_forum', (object) [
                'forumid' => $forumid,
                'enabled' => $this->enabled,
                'timemodified' => time(),
            ]);
        }
    }
}
