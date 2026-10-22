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
 * Contract for translation backends (US-012 Moodle AI subsystem, US-013 DeepL).
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
interface translator_interface {
    /**
     * Translate HTML content into the given target language.
     *
     * The source language is auto-detected by the backend (US-009).
     * HTML formatting must be preserved.
     *
     * @param string   $html       The original post content (HTML).
     * @param string   $targetlang Target language code (de, en, es, it, fr).
     * @param \context $context    Forum module context the post belongs to.
     * @param int      $userid     User the request is made for (the post author).
     * @return translation_result Result with translated text and detected source language.
     * @throws config_exception On configuration errors that a retry cannot fix.
     * @throws \moodle_exception On other API errors (may succeed on retry).
     */
    public function translate(string $html, string $targetlang, \context $context, int $userid): translation_result;

    /**
     * Whether the backend is configured and usable (AK-012.3, AK-013.2).
     *
     * @return bool True if the backend can serve requests.
     */
    public function is_available(): bool;

    /**
     * Machine name of the backend ('coreai' or 'deepl'), stored with the cache entry.
     *
     * @return string The service identifier.
     */
    public function get_name(): string;
}
