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
 * Translator backed by the Moodle AI subsystem / OpenAI (US-012).
 *
 * Uses a single generate_text action that detects the source language
 * and translates in one call (AK-009.1, AK-012.5).
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class openai_translator implements translator_interface {

    #[\Override]
    public function translate(string $html, string $targetlang): translation_result {
        // TODO (Stage 3): build the prompt, call \core_ai\manager with a
        // generate_text action, parse the JSON response {lang, text} and
        // validate that pseudonymisation tokens survived the round trip.
        throw new \coding_exception('Not implemented yet.');
    }

    #[\Override]
    public function is_available(): bool {
        // TODO (Stage 3): check that an AI provider with generate_text
        // capability is enabled in the core_ai subsystem (AK-012.3).
        return false;
    }

    #[\Override]
    public function get_name(): string {
        return 'openai';
    }
}
