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
 * English language strings for local_forumtranslation.
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Automatic forum translation';

// Capabilities.
$string['forumtranslation:viewtranslation'] = 'View automatic forum translations';
$string['forumtranslation:configureforum'] = 'Configure automatic translation per forum';

// Admin settings.
$string['settings_privacy_heading'] = 'Privacy notice';
$string['settings_privacy_notice'] = 'When automatic translation is enabled, forum post content is sent to an external service (the AI provider configured in the Moodle AI subsystem, or DeepL). With pseudonymisation enabled, personal data such as e-mail addresses, phone numbers and participant names are replaced by placeholders before transmission.';
$string['settings_service'] = 'Translation service';
$string['settings_service_desc'] = 'Backend service used for translation requests.';
$string['service_coreai'] = 'Moodle AI subsystem (configured AI provider)';
$string['service_deepl'] = 'DeepL Pro';
$string['settings_deeplapikey'] = 'DeepL API key';
$string['settings_deeplapikey_desc'] = 'API key for your DeepL Pro account.';
$string['settings_defaultenabled'] = 'Automatic translation enabled by default in forums';
$string['settings_defaultenabled_desc'] = 'Default value for newly created forums. Trainers can override this per forum.';
$string['settings_languages'] = 'Available target languages';
$string['settings_languages_desc'] = 'Only the selected languages are offered in the target language dropdown. At least two languages must remain selected.';
$string['settings_showhint'] = 'Show translation hint above the discussion list';
$string['settings_showhint_desc'] = 'Displays a hint that automatic translation is active in this forum.';
$string['settings_batchsize'] = 'Posts per task iteration';
$string['settings_batchsize_desc'] = 'Maximum number of posts processed per translation task iteration (default 50).';
$string['settings_enablelogging'] = 'Log translation requests';
$string['settings_enablelogging_desc'] = 'Logs every translation request (author, post, source and target language, service) to the Moodle log.';
$string['settings_anonymisation_heading'] = 'Pseudonymisation';
$string['settings_anonymisation_desc'] = 'Personal data is replaced by placeholder tokens before content is sent to the external translation service and restored afterwards. The mapping is kept in memory only and is never stored or transmitted.';
$string['settings_anonymise'] = 'Pseudonymise personal data before translation';
$string['settings_anonymise_desc'] = 'Replaces detected personal data with placeholders before sending content to the translation service.';
$string['settings_anonymisecategories'] = 'Data categories to pseudonymise';
$string['settings_anonymisecategories_desc'] = 'Select which categories of personal data are detected and masked.';
$string['anoncat_email'] = 'E-mail addresses';
$string['anoncat_phone'] = 'Phone numbers';
$string['anoncat_iban'] = 'IBAN';
$string['anoncat_ips'] = 'IPS';
$string['anoncat_exturls'] = 'External URLs';
$string['anoncat_participantnames'] = 'Course participant names';
$string['settings_purgecache'] = 'Translation cache';
$string['settings_purgecache_link'] = 'Purge translation cache';

// Languages.
$string['lang_de'] = 'German';
$string['lang_en'] = 'English';
$string['lang_es'] = 'Spanish';
$string['lang_it'] = 'Italian';
$string['lang_fr'] = 'French';
$string['nolang'] = 'No translation';

// Forum settings form (US-005).
$string['formsection'] = 'Automatic translation';
$string['formenable'] = 'Enable automatic translation';
$string['formenable_help'] = 'If enabled, participants can choose an individual target language and all forum posts not written in that language are translated automatically.';

// Forum UI (US-006b, US-006c, US-008, US-011, US-014).
$string['targetlanguage'] = 'My target language';
$string['dialogtitle'] = 'Automatic translation';
$string['dialogbody'] = 'This forum is translated automatically using AI. You can choose your preferred target language in the dropdown above the forum.';
$string['dialogconfirm'] = 'Got it';
$string['hintnolang'] = 'Automatic translation active – choose your target language in the dropdown above.';
$string['hintwithlang'] = 'Automatic translation active: posts are translated into {$a}.';
$string['translatedfromto'] = 'Automatically translated from {$a->source} to {$a->target}';
$string['showoriginal'] = 'Show original';
$string['showtranslation'] = 'Show translation';
$string['translationpending'] = 'Translation in progress…';
$string['translationunavailable'] = 'Translation currently unavailable';
$string['translationfailed'] = 'Translation permanently failed – showing original';
$string['retrytranslation'] = 'Try again';
$string['badgeactive'] = 'Automatic translation active';

// Purge cache admin page.
$string['purgecache'] = 'Purge translation cache';
$string['purgecacheconfirm'] = 'Do you really want to delete all cached translations? They will be regenerated on demand and cause new API calls.';
$string['purgecachedone'] = 'Translation cache purged.';

// Tasks.
$string['tasktranslatepost'] = 'Translate forum post';
$string['tasktranslatebacklog'] = 'Translate existing forum posts';

// Errors.
$string['errornoprovider'] = 'No AI provider for text generation is configured in the Moodle AI subsystem. Configure a provider or switch to DeepL.';
$string['errornodeeplkey'] = 'No DeepL API key is configured.';
$string['errorunsupportedlang'] = 'The detected source language is not supported.';
$string['errortokenlost'] = 'The translation response did not preserve all pseudonymisation placeholders and was discarded.';
$string['errortranslation'] = 'The translation service returned an unexpected response.';
$string['errorinvalidresponse'] = 'The AI provider did not return a valid translation response.';
$string['errordeeplauth'] = 'DeepL authentication failed. Check the configured API key.';
$string['errordeeplquota'] = 'The DeepL translation quota has been exceeded.';
$string['errordeeplhttp'] = 'The DeepL API returned HTTP error code {$a}.';

// Privacy API.
$string['privacy:metadata:cache'] = 'Machine translations of forum posts. They are derived from the post content and are treated as data of the post author.';
$string['privacy:metadata:cache:postid'] = 'The ID of the translated forum post.';
$string['privacy:metadata:cache:service'] = 'The translation service that produced the translation.';
$string['privacy:metadata:cache:sourcelang'] = 'The detected language of the original post.';
$string['privacy:metadata:cache:targetlang'] = 'The language the post was translated into.';
$string['privacy:metadata:cache:timecreated'] = 'The time the translation was requested.';
$string['privacy:metadata:cache:timemodified'] = 'The time the translation was last updated.';
$string['privacy:metadata:cache:translation'] = 'The translated post content.';
$string['privacy:translations'] = 'Automatic translations';
$string['privacy:metadata:preference:targetlang'] = 'The target language the user selected for automatic forum translation.';
$string['privacy:metadata:preference:dialogseen'] = 'Whether the user has dismissed the translation info dialog for a forum.';
$string['privacy:metadata:external'] = 'Forum post content (pseudonymised if enabled) is sent to the configured external translation service.';
