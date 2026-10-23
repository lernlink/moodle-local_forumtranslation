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

namespace local_forumtranslation\admin;

use local_forumtranslation\local\languages;

/**
 * Admin setting for the active target languages (US-003).
 *
 * Shows the active languages as removable chips and a dropdown to add any
 * other language of the catalogue. The value is stored as a comma-separated
 * list of internal codes, in the order the chips are shown.
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class setting_languages extends \admin_setting {
    /** @var int Fewer active languages make the target language dropdown pointless (AK-003.4). */
    const MINIMUM = 2;

    /**
     * Constructor.
     */
    public function __construct() {
        parent::__construct(
            'local_forumtranslation/languages',
            get_string('settings_languages', 'local_forumtranslation'),
            get_string('settings_languages_desc', 'local_forumtranslation'),
            implode(',', languages::DEFAULT_CODES)
        );
    }

    /**
     * Current value.
     *
     * @return string|null Comma-separated codes, null if not set yet.
     */
    public function get_setting() {
        return $this->config_read($this->name);
    }

    /**
     * Validate and store the submitted list.
     *
     * @param mixed $data Comma-separated codes from the hidden input.
     * @return string Empty string on success, otherwise the error message.
     */
    public function write_setting($data) {
        $submitted = array_filter(array_map('trim', explode(',', (string) $data)));
        $codes = languages::parse_list((string) $data);

        $unknown = array_diff(array_map('strtolower', $submitted), $codes);
        if (!empty($unknown)) {
            return get_string('settings_languages_unknown', 'local_forumtranslation', implode(', ', $unknown));
        }
        if (count($codes) < self::MINIMUM) {
            return get_string('settings_languages_minimum', 'local_forumtranslation', self::MINIMUM);
        }
        return $this->config_write($this->name, implode(',', $codes)) ? '' : get_string('errorsetting', 'admin');
    }

    /**
     * Render the chips, the add dropdown and the hidden value field.
     *
     * @param mixed  $data  Current value.
     * @param string $query Admin search query.
     * @return string HTML.
     */
    public function output_html($data, $query = '') {
        global $OUTPUT, $PAGE;

        $codes = languages::parse_list((string) $data);
        $active = [];
        foreach ($codes as $code) {
            $active[] = $this->chip_context($code);
        }
        $options = [];
        foreach (languages::get_all() as $code => $name) {
            if (!in_array($code, $codes, true)) {
                $options[] = ['code' => $code, 'name' => $name];
            }
        }

        $element = $OUTPUT->render_from_template('local_forumtranslation/admin_languages', [
            'id' => $this->get_id(),
            'name' => $this->get_full_name(),
            'value' => implode(',', $codes),
            'active' => $active,
            'options' => $options,
            'minimum' => self::MINIMUM,
        ]);
        $PAGE->requires->js_call_amd('local_forumtranslation/language_picker', 'init', [$this->get_id()]);

        $default = implode(', ', array_map([languages::class, 'get_name'], languages::DEFAULT_CODES));
        return format_admin_setting($this, $this->visiblename, $element, $this->description, true, '', $default, $query);
    }

    /**
     * Template context of one language chip.
     *
     * @param string $code Internal language code.
     * @return array code, name and the label of its remove button.
     */
    private function chip_context(string $code): array {
        $name = languages::get_name($code);
        return [
            'code' => $code,
            'name' => $name,
            'removelabel' => get_string('settings_languages_remove', 'local_forumtranslation', $name),
        ];
    }
}
