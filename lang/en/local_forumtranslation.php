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

/**
 * English language strings for local_forumtranslation.
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['anoncat_email'] = 'E-mail addresses';
$string['anoncat_exturls'] = 'External URLs';
$string['anoncat_iban'] = 'IBAN';
$string['anoncat_ips'] = 'IPS';
$string['anoncat_participantnames'] = 'Course participant names';
$string['anoncat_phone'] = 'Phone numbers';
$string['badgeactive'] = 'Automatic translation active';
$string['dialogbody'] = 'This forum is translated automatically using AI. You can choose your preferred target language in the dropdown above the forum.';
$string['dialogconfirm'] = 'Got it';
$string['dialogtitle'] = 'Automatic translation';
$string['errordeeplauth'] = 'DeepL authentication failed. Check the configured API key.';
$string['errordeeplhttp'] = 'The DeepL API returned HTTP error code {$a}.';
$string['errordeeplquota'] = 'The DeepL translation quota has been exceeded.';
$string['errorinvalidresponse'] = 'The AI provider did not return a valid translation response.';
$string['errornodeeplkey'] = 'No DeepL API key is configured.';
$string['errornoprovider'] = 'No AI provider for text generation is configured in the Moodle AI subsystem. Configure a provider or switch to DeepL.';
$string['errortokenlost'] = 'The translation response did not preserve all pseudonymisation placeholders and was discarded.';
$string['errortranslation'] = 'The translation service returned an unexpected response.';
$string['eventposttranslated'] = 'Forum post translated';
$string['eventtranslationfailed'] = 'Forum post translation failed';
$string['formenable'] = 'Enable automatic translation';
$string['formenable_help'] = 'If enabled, participants can choose an individual target language and all forum posts not written in that language are translated automatically.';
$string['formsection'] = 'Automatic translation';
$string['forumtranslation:configureforum'] = 'Configure automatic translation per forum';
$string['forumtranslation:viewtranslation'] = 'View automatic forum translations';
$string['hintnolang'] = 'Automatic translation active – choose your target language in the dropdown above.';
$string['hintwithlang'] = 'Automatic translation active: posts are translated into {$a}.';
$string['langvariant_de_ch'] = 'German (Switzerland)';
$string['langvariant_en_us'] = 'English (United States)';
$string['langvariant_es_419'] = 'Spanish (Latin America)';
$string['langvariant_fr_ca'] = 'French (Canada)';
$string['langvariant_pt_br'] = 'Portuguese (Brazil)';
$string['langvariant_zh_hant'] = 'Chinese (traditional)';
$string['nolang'] = 'No translation';
$string['pluginname'] = 'Automatic forum translation';
$string['privacy:metadata:cache'] = 'Machine translations of forum posts. They are derived from the post content and are treated as data of the post author.';
$string['privacy:metadata:cache:postid'] = 'The ID of the translated forum post.';
$string['privacy:metadata:cache:service'] = 'The translation service that produced the translation.';
$string['privacy:metadata:cache:sourcehash'] = 'A hash of the post content the translation was made from, to detect changed posts.';
$string['privacy:metadata:cache:sourcelang'] = 'The detected language of the original post.';
$string['privacy:metadata:cache:targetlang'] = 'The language the post was translated into.';
$string['privacy:metadata:cache:timecreated'] = 'The time the translation was requested.';
$string['privacy:metadata:cache:timemodified'] = 'The time the translation was last updated.';
$string['privacy:metadata:cache:translation'] = 'The translated post content.';
$string['privacy:metadata:external'] = 'Forum post content (pseudonymised if enabled) is sent to the configured external translation service.';
$string['privacy:metadata:preference:dialogseen'] = 'Whether the user has dismissed the translation info dialog for a forum.';
$string['privacy:metadata:preference:targetlang'] = 'The target language the user selected for automatic forum translation.';
$string['privacy:translations'] = 'Automatic translations';
$string['purgecache'] = 'Purge translation cache';
$string['purgecacheconfirm'] = 'Do you really want to delete all cached translations? They will be regenerated on demand and cause new API calls.';
$string['purgecachedone'] = 'Translation cache purged.';
$string['retrytranslation'] = 'Try again';
$string['service_coreai'] = 'Moodle AI subsystem (configured AI provider)';
$string['service_deepl'] = 'DeepL Pro';
$string['settings_anonymisation_desc'] = 'Personal data is replaced by placeholder tokens before content is sent to the external translation service and restored afterwards. The mapping is kept in memory only and is never stored or transmitted.';
$string['settings_anonymisation_heading'] = 'Pseudonymisation';
$string['settings_anonymise'] = 'Pseudonymise personal data before translation';
$string['settings_anonymise_desc'] = 'Replaces detected personal data with placeholders before sending content to the translation service.';
$string['settings_anonymisecategories'] = 'Data categories to pseudonymise';
$string['settings_anonymisecategories_desc'] = 'Select which categories of personal data are detected and masked.';
$string['settings_batchsize'] = 'Posts per task iteration';
$string['settings_batchsize_desc'] = 'Maximum number of posts processed per translation task iteration (default 50).';
$string['settings_deeplapikey'] = 'DeepL API key';
$string['settings_deeplapikey_desc'] = 'API key for your DeepL Pro account.';
$string['settings_defaultenabled'] = 'Automatic translation enabled by default in forums';
$string['settings_defaultenabled_desc'] = 'Default value for newly created forums. Trainers can override this per forum.';
$string['settings_enablelogging'] = 'Log translation requests';
$string['settings_enablelogging_desc'] = 'Logs every translation request (author, post, source and target language, service) to the Moodle log.';
$string['settings_languages'] = 'Available target languages';
$string['settings_languages_active'] = 'Active target languages';
$string['settings_languages_add'] = 'Add language…';
$string['settings_languages_desc'] = 'Languages participants can choose as their target language. Add a language from the dropdown and remove one with the × on its chip; the order of the chips is the order of the dropdown shown to participants. At least two languages must stay active.';
$string['settings_languages_minimum'] = 'At least {$a} target languages must stay active.';
$string['settings_languages_remove'] = 'Remove {$a}';
$string['settings_languages_unknown'] = 'Unknown language code: {$a}';
$string['settings_privacy_heading'] = 'Privacy notice';
$string['settings_privacy_notice'] = 'When automatic translation is enabled, forum post content is sent to an external service (the AI provider configured in the Moodle AI subsystem, or DeepL). With pseudonymisation enabled, personal data such as e-mail addresses, phone numbers and participant names are replaced by placeholders before transmission.';
$string['settings_purgecache'] = 'Translation cache';
$string['settings_purgecache_link'] = 'Purge translation cache';
$string['settings_service'] = 'Translation service';
$string['settings_service_desc'] = 'Backend service used for translation requests.';
$string['settings_showhint'] = 'Show translation hint above the discussion list';
$string['settings_showhint_desc'] = 'Displays a banner above the forum saying that automatic translation is active. Off by default; the dropdown and the one-time info dialog are shown regardless.';
$string['showoriginal'] = 'Show original';
$string['showtranslation'] = 'Show translation';
$string['status_notranslation'] = 'Translation switched off. Original posts are shown.';
$string['status_targetlang'] = 'Target language set to {$a}. Posts are shown in translation where one is available.';
$string['status_updated'] = 'Translations updated.';
$string['targetlanguage'] = 'My target language';
$string['tasktranslatebacklog'] = 'Translate existing forum posts';
$string['tasktranslatepost'] = 'Translate forum post';
$string['translatedfromto'] = 'Automatically translated from {$a->source} to {$a->target}';
$string['translationavailable'] = 'Translation available';
$string['translationfailed'] = 'Translation permanently failed – showing original';
$string['translationpending'] = 'Translation in progress…';
$string['translationunavailable'] = 'Translation currently unavailable';
