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
$string['anoncat_ips'] = 'IP addresses';
$string['anoncat_participantnames'] = 'Course participant names';
$string['anoncat_phone'] = 'Phone numbers';
$string['cachedef_activelanguages'] = 'Active target languages per forum';
$string['cachedef_forumenabled'] = 'Per-forum translation enabled flag';
$string['dialogbody'] = 'This forum is translated automatically using AI. Choose your language under "Translate posts into" above the forum.';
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
$string['hintnolang'] = 'Automatic translation active – choose your language under "Translate posts into" above.';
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
$string['privacy:metadata:cache:subject'] = 'The translated subject of the post.';
$string['privacy:metadata:cache:subjecthash'] = 'A hash of the post subject the translation was made from, to detect changed subjects.';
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
$string['report'] = 'Translation report';
$string['report_bylanguage_heading'] = 'By target language (all time)';
$string['report_chars_hint'] = 'Characters this plugin sent to the translation service, counted after pseudonymisation and only for translations still in the cache, since version 1.2.0. An estimate for cost attribution; the billed figure is the DeepL counter above.';
$string['report_col_chars'] = 'Characters sent by this plugin';
$string['report_col_done'] = 'Translated';
$string['report_col_failed'] = 'Failed';
$string['report_col_forum'] = 'Forum';
$string['report_col_language'] = 'Target language';
$string['report_col_notneeded'] = 'Already in target language';
$string['report_col_post'] = 'Post';
$string['report_col_time'] = 'Time';
$string['report_failures_heading'] = 'Recent failed translations';
$string['report_failures_hint'] = 'Participants can retry a failed translation with "Try again" on the post. Failures caused by the configuration (API key, endpoint, quota, model) are not retried automatically: fix the configuration first, then queue all failed translations again with the button below.';
$string['report_failures_none'] = 'No failed translations.';
$string['report_link_settings'] = 'Plugin settings';
$string['report_period'] = 'Period';
$string['report_period_24h'] = 'Last 24 hours';
$string['report_period_30d'] = 'Last 30 days';
$string['report_period_7d'] = 'Last 7 days';
$string['report_period_all'] = 'All time';
$string['report_queued'] = 'Queued translation tasks: {$a}';
$string['report_retryfailed_link'] = 'Retry all failed translations ({$a})';
$string['report_service'] = 'Translation service: {$a}';
$string['report_summary_heading'] = 'Translations';
$string['report_usage_coreai'] = 'Translations run through the Moodle AI subsystem. Requests, errors and the models used are listed in Moodle\'s AI usage report.';
$string['report_usage_coreai_link'] = 'Open the AI usage report';
$string['report_usage_deepl_limit'] = 'Limit reported by DeepL: {$a->limit} characters ({$a->percent}% used). Live figures from DeepL for this API key, including any use of the key outside Moodle.';
$string['report_usage_deepl_note'] = 'DeepL\'s API only reports the current usage period. The DeepL account dashboard may additionally show a lifetime total and limit; that figure is not available through the API.';
$string['report_usage_deepl_period'] = '{$a} characters used in the current usage period';
$string['report_usage_deepl_perioddates'] = '({$a->start} – {$a->end})';
$string['report_usage_deepl_unavailable'] = 'DeepL usage could not be retrieved. Check the API key in the plugin settings.';
$string['report_usage_heading'] = 'Service usage';
$string['retryfailed'] = 'Retry failed translations';
$string['retryfailedconfirm'] = 'Queue all {$a} failed translations again? Use this after fixing the service configuration (API key, endpoint, model). Each translation causes a new request to the service.';
$string['retryfaileddone'] = '{$a} failed translations were queued again.';
$string['retrytranslation'] = 'Try again';
$string['service_coreai'] = 'Moodle AI subsystem (configured AI provider)';
$string['service_deepl'] = 'DeepL (API Pro or Free)';
$string['settings_anonymisation_desc'] = 'Personal data is replaced by placeholder tokens before content is sent to the external translation service and restored afterwards. The mapping is kept in memory only and is never stored or transmitted.';
$string['settings_anonymisation_heading'] = 'Pseudonymisation';
$string['settings_anonymise'] = 'Pseudonymise personal data before translation';
$string['settings_anonymise_desc'] = 'Replaces detected personal data with placeholders before sending content to the translation service.';
$string['settings_anonymisecategories'] = 'Data categories to pseudonymise';
$string['settings_anonymisecategories_desc'] = 'Select which categories of personal data are detected and masked.';
$string['settings_backlogmaxposts'] = 'Posts translated retroactively per forum';
$string['settings_backlogmaxposts_desc'] = 'When a participant chooses a target language, the newest posts of the forum are translated into it in the background, up to this number per forum (0 = all posts). Older posts are translated as soon as someone with a target language opens them. New posts are always translated when they are written. The default of 200 covers the recent discussions of a forum and limits the cost of large forums.';
$string['settings_batchsize'] = 'Posts per task iteration';
$string['settings_batchsize_desc'] = 'Maximum number of posts processed per translation task iteration (default 50).';
$string['settings_deeplapikey'] = 'DeepL API key';
$string['settings_deeplapikey_desc'] = 'API key of your DeepL API account. Keys of the free API end in ":fx" and use the free endpoint automatically.';
$string['settings_defaultenabled'] = 'Automatic translation enabled by default in forums';
$string['settings_defaultenabled_desc'] = 'Default value for newly created forums. Trainers can override this per forum.';
$string['settings_enablelogging'] = 'Log translation requests';
$string['settings_enablelogging_desc'] = 'Logs every translation request (author, post, source and target language, service) to the Moodle log.';
$string['settings_languages'] = 'Available target languages';
$string['settings_languages_active'] = 'Active target languages';
$string['settings_languages_add'] = 'Add language…';
$string['settings_languages_desc'] = 'Languages participants can choose under "Translate posts into". Add a language from the dropdown and remove one with the × on its chip. Participants see the languages in alphabetical order of their interface language. At least two languages must stay active.';
$string['settings_languages_minimum'] = 'At least {$a} target languages must stay active.';
$string['settings_languages_remove'] = 'Remove {$a}';
$string['settings_languages_unknown'] = 'Unknown language code: {$a}';
$string['settings_privacy_heading'] = 'Privacy notice';
$string['settings_privacy_notice'] = 'When automatic translation is enabled, forum post content is sent to an external service (the AI provider configured in the Moodle AI subsystem, or DeepL). With pseudonymisation enabled, personal data such as e-mail addresses, phone numbers and participant names are replaced by placeholders before transmission.';
$string['settings_purgecache'] = 'Translation cache';
$string['settings_purgecache_link'] = 'Purge translation cache';
$string['settings_report_link'] = 'Open the translation report (service usage, statistics, failed translations)';
$string['settings_service'] = 'Translation service';
$string['settings_service_desc'] = 'Backend service used for translation requests.';
$string['settings_showhint'] = 'Show translation hint above the discussion list';
$string['settings_showhint_desc'] = 'Displays a banner above the forum saying that automatic translation is active. Off by default; the dropdown and the one-time info dialog are shown regardless.';
$string['settings_translatesubjects'] = 'Translate subjects and discussion titles';
$string['settings_translatesubjects_desc'] = 'Also translates the subject of each post. The translated subject of the first post is shown as the discussion title in the discussion list and on the discussion page. Replies that repeat the title ("Re: ...") reuse its translation, so only discussion starters and replies with a subject of their own cause an additional request.';
$string['showoriginal'] = 'Show original';
$string['showtranslation'] = 'Show translation';
$string['status_notranslation'] = 'Translation switched off. Original posts are shown.';
$string['status_targetlang'] = 'Posts are now translated into {$a}. They are shown in translation where one is available.';
$string['status_updated'] = 'Translations updated.';
$string['targetlanguage'] = 'Translate posts into';
$string['tasktranslatebacklog'] = 'Translate existing forum posts';
$string['tasktranslatepost'] = 'Translate forum post';
$string['translatedfromto'] = 'Automatically translated from {$a->source} to {$a->target}';
$string['translationavailable'] = 'Translation available';
$string['translationfailed'] = 'Translation permanently failed – showing original';
$string['translationpending'] = 'Translation in progress…';
$string['translationunavailable'] = 'Translation currently unavailable';
