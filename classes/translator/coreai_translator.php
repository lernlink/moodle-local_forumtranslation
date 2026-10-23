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
 * Translator backed by the Moodle AI subsystem (core_ai, US-012).
 *
 * Uses whichever AI provider the site has enabled for the generate_text
 * action (e.g. OpenAI, Azure OpenAI, Ollama). A single generate_text
 * action detects the source language and translates in one call
 * (AK-009.1, AK-012.5).
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class coreai_translator implements translator_interface {
    /**
     * Translate via the generate_text action of the Moodle AI subsystem.
     *
     * The action runs in the forum context and for the post author, not for
     * the cron user: AI usage logs and reports then show the right course,
     * and per-user rate limits of the provider are not exhausted by a single
     * account for the whole site.
     *
     * @param string   $html       The original post content (HTML).
     * @param string   $targetlang Target language code.
     * @param \context $context    Forum module context.
     * @param int      $userid     Post author.
     * @return translation_result Result with translated text and detected source language.
     * @throws config_exception If no AI provider supports generate_text.
     * @throws \moodle_exception If the provider fails or returns an invalid response.
     */
    #[\Override]
    public function translate(string $html, string $targetlang, \context $context, int $userid): translation_result {
        if (!$this->is_available()) {
            throw new config_exception('errornoprovider', 'local_forumtranslation');
        }

        $action = new \core_ai\aiactions\generate_text(
            contextid: $context->id,
            userid: $userid,
            prompttext: self::build_prompt($html, $targetlang),
        );

        $manager = \core\di::get(\core_ai\manager::class);
        $response = $manager->process_action($action);

        if (!$response->get_success()) {
            throw new \moodle_exception(
                'errortranslation',
                'local_forumtranslation',
                '',
                $response->get_errormessage()
            );
        }

        $data = $response->get_response_data();
        return self::parse_response((string) ($data['generatedcontent'] ?? ''));
    }

    /**
     * Whether an enabled AI provider supports the generate_text action.
     *
     * is_action_available() is static in Moodle 4.5 and an instance method
     * from 5.0 on; calling it on the DI instance works with both.
     *
     * @return bool True if the backend can serve requests.
     */
    #[\Override]
    public function is_available(): bool {
        return \core\di::get(\core_ai\manager::class)->is_action_available(\core_ai\aiactions\generate_text::class);
    }

    #[\Override]
    public function get_name(): string {
        return 'coreai';
    }

    /**
     * Build the prompt instructing the model to detect the source
     * language and translate in a single call (AK-009.1, AK-012.5).
     *
     * @param string $html       Original post content (HTML).
     * @param string $targetlang Target language code.
     * @return string The complete prompt text.
     */
    private static function build_prompt(string $html, string $targetlang): string {
        return 'You are a professional translator for an online learning platform. '
            . 'Detect the source language of the HTML content below and translate it into '
            . \local_forumtranslation\local\languages::get_name($targetlang, 'en')
            . ' (language code "' . $targetlang . '"). '
            . 'Preserve all HTML tags and attributes exactly. '
            . 'Never translate, alter or remove placeholder tokens of the form {{PII_<type>_<hash>}} '
            . '(for example {{PII_email_9a6031918844c040b59ab343a88341ff}}) or the <span translate="no"> '
            . 'elements around them; keep them verbatim. '
            . 'Respond with a single minified JSON object and nothing else, in the exact form '
            . '{"lang":"<ISO 639-1 source language code>","text":"<translated HTML>"}. '
            . "Content:\n" . $html;
    }

    /**
     * Parse and validate the model's JSON response.
     *
     * @param string $content Raw generated content from the AI provider.
     * @return translation_result Validated translation result.
     * @throws \moodle_exception If the response is not valid JSON in the expected shape.
     */
    private static function parse_response(string $content): translation_result {
        $content = trim($content);
        // Strip Markdown code fences (three backticks, \x60) the model may add around the JSON.
        $content = preg_replace('/^\x60{3}(?:json)?\s*|\s*\x60{3}$/m', '', $content);
        $content = trim($content);

        $decoded = json_decode($content, true);
        if (!is_array($decoded) || !isset($decoded['lang'], $decoded['text'])) {
            throw new \moodle_exception('errorinvalidresponse', 'local_forumtranslation');
        }

        return new translation_result((string) $decoded['text'], strtolower((string) $decoded['lang']));
    }
}
