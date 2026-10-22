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

namespace local_forumtranslation\translator;

/**
 * Value object holding the result of a translation request.
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class translation_result {
    /**
     * Constructor.
     *
     * @param string $text       Translated HTML content.
     * @param string $sourcelang Detected source language code (lowercase, e.g. 'de').
     */
    public function __construct(
        /** @var string Translated HTML content. */
        public readonly string $text,
        /** @var string Detected source language code. */
        public readonly string $sourcelang,
    ) {
    }
}
