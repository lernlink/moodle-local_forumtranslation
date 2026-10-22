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

namespace local_forumtranslation\anonymizer;

/**
 * Value object holding masked content and the token-to-value mapping.
 *
 * The mapping lives in memory only for the duration of a translation
 * task. It is never persisted or transmitted to external services.
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class masked_content {
    /**
     * Constructor.
     *
     * @param string $text Masked HTML content with placeholder tokens.
     * @param array  $map  Mapping of token => original value.
     */
    public function __construct(
        /** @var string Masked HTML content. */
        public readonly string $text,
        /** @var array<string, string> Mapping of token => original value. */
        public readonly array $map,
    ) {
    }
}
