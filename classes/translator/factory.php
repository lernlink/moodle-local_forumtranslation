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

namespace local_forumtranslation\translator;

/**
 * Factory returning the translator configured by the administrator (US-001).
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class factory {

    /**
     * Create the configured translator backend.
     *
     * @return translator_interface The configured backend instance.
     * @throws \moodle_exception If the configured backend is unknown.
     */
    public static function create(): translator_interface {
        $service = get_config('local_forumtranslation', 'service') ?: 'openai';
        return match ($service) {
            'openai' => new openai_translator(),
            'deepl' => new deepl_translator(),
            default => throw new \moodle_exception('errornoprovider', 'local_forumtranslation'),
        };
    }
}
