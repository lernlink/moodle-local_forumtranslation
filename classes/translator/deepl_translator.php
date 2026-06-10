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
 * Translator backed by the DeepL Pro API v2 (US-013).
 *
 * Uses tag_handling=html to preserve formatting (AK-013.3) and the
 * detected_source_language from the response (AK-009.1).
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class deepl_translator implements translator_interface {

    /** @var string DeepL Pro API endpoint. */
    const ENDPOINT = 'https://api.deepl.com/v2/translate';

    #[\Override]
    public function translate(string $html, string $targetlang): translation_result {
        // TODO (Stage 3): POST to ENDPOINT via Moodle \curl with
        // tag_handling=html, map 401/403/456 errors to specific log
        // messages (AK-013.4), log usage in debug mode (AK-013.5).
        throw new \coding_exception('Not implemented yet.');
    }

    #[\Override]
    public function is_available(): bool {
        return !empty(get_config('local_forumtranslation', 'deeplapikey'));
    }

    #[\Override]
    public function get_name(): string {
        return 'deepl';
    }
}
