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

namespace local_forumtranslation\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\writer;

/**
 * Privacy API implementation for local_forumtranslation (US-017).
 *
 * Stores two user preferences (target language, dialog dismissed) and
 * sends pseudonymised forum content to an external translation service.
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\user_preference_provider {

    /**
     * Describe the data the plugin stores and transmits.
     *
     * @param collection $collection The metadata collection.
     * @return collection The amended collection.
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_user_preference(
            'local_forumtranslation_targetlang',
            'privacy:metadata:preference:targetlang'
        );
        $collection->add_user_preference(
            'local_forumtranslation_dialogseen_',
            'privacy:metadata:preference:dialogseen'
        );
        $collection->add_external_location_link(
            'translationservice',
            ['content' => 'privacy:metadata:external'],
            'privacy:metadata:external'
        );
        return $collection;
    }

    /**
     * Export user preferences.
     *
     * @param int $userid The user id.
     * @return void
     */
    public static function export_user_preferences(int $userid): void {
        $targetlang = get_user_preferences('local_forumtranslation_targetlang', null, $userid);
        if ($targetlang !== null) {
            writer::export_user_preference(
                'local_forumtranslation',
                'local_forumtranslation_targetlang',
                $targetlang,
                get_string('privacy:metadata:preference:targetlang', 'local_forumtranslation')
            );
        }
        // TODO (Stage 6): export per-forum dialogseen preferences.
    }
}
