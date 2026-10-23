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
 * German language strings for local_forumtranslation.
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['anoncat_email'] = 'E-Mail-Adressen';
$string['anoncat_exturls'] = 'Externe URLs';
$string['anoncat_iban'] = 'IBAN';
$string['anoncat_ips'] = 'IP-Adressen';
$string['anoncat_participantnames'] = 'Namen der Kursteilnehmer:innen';
$string['anoncat_phone'] = 'Telefonnummern';
$string['badgeactive'] = 'Automatische Übersetzung aktiv';
$string['dialogbody'] = 'Dieses Forum wird automatisch mit KI übersetzt. Du kannst deine bevorzugte Zielsprache im Dropdown über dem Forum auswählen.';
$string['dialogconfirm'] = 'Verstanden';
$string['dialogtitle'] = 'Automatische Übersetzung';
$string['errordeeplauth'] = 'Die DeepL-Authentifizierung ist fehlgeschlagen. Bitte überprüfen Sie den konfigurierten API-Key.';
$string['errordeeplhttp'] = 'Die DeepL-API hat den HTTP-Fehlercode {$a} zurückgegeben.';
$string['errordeeplquota'] = 'Das DeepL-Übersetzungskontingent wurde überschritten.';
$string['errorinvalidresponse'] = 'Der KI-Provider hat keine gültige Übersetzungsantwort zurückgegeben.';
$string['errornodeeplkey'] = 'Es ist kein DeepL API-Key konfiguriert.';
$string['errornoprovider'] = 'Im Moodle AI-Subsystem ist kein AI-Provider für Textgenerierung konfiguriert. Konfigurieren Sie einen Provider oder wechseln Sie zu DeepL.';
$string['errortokenlost'] = 'Die Übersetzungsantwort hat nicht alle Pseudonymisierungs-Platzhalter erhalten und wurde verworfen.';
$string['errortranslation'] = 'Der Übersetzungsdienst hat eine unerwartete Antwort zurückgegeben.';
$string['eventposttranslated'] = 'Forenbeitrag übersetzt';
$string['eventtranslationfailed'] = 'Übersetzung eines Forenbeitrags fehlgeschlagen';
$string['formenable'] = 'Automatische Übersetzung aktivieren';
$string['formenable_help'] = 'Wenn aktiviert, können Teilnehmer:innen eine individuelle Zielsprache wählen; alle Forenbeiträge, die nicht in dieser Sprache verfasst sind, werden automatisch übersetzt.';
$string['formsection'] = 'Automatische Übersetzung';
$string['forumtranslation:configureforum'] = 'Automatische Übersetzung pro Forum konfigurieren';
$string['forumtranslation:viewtranslation'] = 'Automatische Forenübersetzungen ansehen';
$string['hintnolang'] = 'Automatische Übersetzung aktiv – wähle deine Zielsprache im Dropdown oben.';
$string['hintwithlang'] = 'Automatische Übersetzung aktiv: Beiträge werden in {$a} übersetzt.';
$string['langvariant_de_ch'] = 'Deutsch (Schweiz)';
$string['langvariant_en_us'] = 'Englisch (Vereinigte Staaten)';
$string['langvariant_es_419'] = 'Spanisch (Lateinamerika)';
$string['langvariant_fr_ca'] = 'Französisch (Kanada)';
$string['langvariant_pt_br'] = 'Portugiesisch (Brasilien)';
$string['langvariant_zh_hant'] = 'Chinesisch (traditionell)';
$string['nolang'] = 'Keine Übersetzung';
$string['pluginname'] = 'Automatische Forenübersetzung';
$string['privacy:metadata:cache'] = 'Maschinelle Übersetzungen von Forenbeiträgen. Sie werden aus dem Beitragsinhalt erzeugt und als Daten der Autor:in des Beitrags behandelt.';
$string['privacy:metadata:cache:postid'] = 'Die ID des übersetzten Forenbeitrags.';
$string['privacy:metadata:cache:service'] = 'Der Übersetzungsdienst, der die Übersetzung erstellt hat.';
$string['privacy:metadata:cache:sourcehash'] = 'Ein Hashwert des Beitragsinhalts, aus dem die Übersetzung erstellt wurde, um geänderte Beiträge zu erkennen.';
$string['privacy:metadata:cache:sourcelang'] = 'Die erkannte Sprache des Originalbeitrags.';
$string['privacy:metadata:cache:targetlang'] = 'Die Sprache, in die der Beitrag übersetzt wurde.';
$string['privacy:metadata:cache:timecreated'] = 'Der Zeitpunkt, zu dem die Übersetzung angefordert wurde.';
$string['privacy:metadata:cache:timemodified'] = 'Der Zeitpunkt der letzten Aktualisierung der Übersetzung.';
$string['privacy:metadata:cache:translation'] = 'Der übersetzte Beitragsinhalt.';
$string['privacy:metadata:external'] = 'Foreninhalte (pseudonymisiert, falls aktiviert) werden an den konfigurierten externen Übersetzungsdienst gesendet.';
$string['privacy:metadata:preference:dialogseen'] = 'Ob der/die Nutzer:in den Info-Dialog zur Übersetzung für ein Forum bestätigt hat.';
$string['privacy:metadata:preference:targetlang'] = 'Die vom/von der Nutzer:in gewählte Zielsprache für die automatische Forenübersetzung.';
$string['privacy:translations'] = 'Automatische Übersetzungen';
$string['purgecache'] = 'Übersetzungs-Cache leeren';
$string['purgecacheconfirm'] = 'Möchten Sie wirklich alle gecachten Übersetzungen löschen? Sie werden bei Bedarf neu erstellt und verursachen neue API-Aufrufe.';
$string['purgecachedone'] = 'Übersetzungs-Cache wurde geleert.';
$string['retrytranslation'] = 'Erneut versuchen';
$string['service_coreai'] = 'Moodle AI-Subsystem (konfigurierter AI-Provider)';
$string['service_deepl'] = 'DeepL Pro';
$string['settings_anonymisation_desc'] = 'Personenbezogene Daten werden vor dem Senden an den externen Übersetzungsdienst durch Platzhalter ersetzt und danach wiederhergestellt. Die Zuordnung wird nur im Arbeitsspeicher gehalten und weder gespeichert noch übertragen.';
$string['settings_anonymisation_heading'] = 'Pseudonymisierung';
$string['settings_anonymise'] = 'Personenbezogene Daten vor Übersetzung pseudonymisieren';
$string['settings_anonymise_desc'] = 'Ersetzt erkannte personenbezogene Daten durch Platzhalter, bevor Inhalte an den Übersetzungsdienst gesendet werden.';
$string['settings_anonymisecategories'] = 'Zu pseudonymisierende Datenkategorien';
$string['settings_anonymisecategories_desc'] = 'Wählen Sie, welche Kategorien personenbezogener Daten erkannt und maskiert werden.';
$string['settings_batchsize'] = 'Beiträge pro Task-Iteration';
$string['settings_batchsize_desc'] = 'Maximale Anzahl Beiträge pro Übersetzungs-Task-Iteration (Standard 50).';
$string['settings_deeplapikey'] = 'DeepL API-Key';
$string['settings_deeplapikey_desc'] = 'API-Key Ihres DeepL Pro-Accounts.';
$string['settings_defaultenabled'] = 'Automatische Übersetzung in Foren standardmäßig aktiviert';
$string['settings_defaultenabled_desc'] = 'Default-Wert für neu erstellte Foren. Trainer:innen können dies pro Forum überschreiben.';
$string['settings_enablelogging'] = 'Übersetzungsanfragen protokollieren';
$string['settings_enablelogging_desc'] = 'Protokolliert jede Übersetzungsanfrage (Autor:in, Beitrag, Quell- und Zielsprache, Dienst) im Moodle-Log.';
$string['settings_languages'] = 'Verfügbare Zielsprachen';
$string['settings_languages_active'] = 'Aktive Zielsprachen';
$string['settings_languages_add'] = 'Sprache hinzufügen…';
$string['settings_languages_desc'] = 'Sprachen, die Teilnehmer:innen als Zielsprache wählen können. Sprache über das Dropdown hinzufügen, über das × auf der Marke entfernen; die Reihenfolge der Marken ist die Reihenfolge im Dropdown der Teilnehmer:innen. Mindestens zwei Sprachen müssen aktiv bleiben.';
$string['settings_languages_minimum'] = 'Mindestens {$a} Zielsprachen müssen aktiv bleiben.';
$string['settings_languages_remove'] = '{$a} entfernen';
$string['settings_languages_unknown'] = 'Unbekannter Sprachcode: {$a}';
$string['settings_privacy_heading'] = 'Datenschutzhinweis';
$string['settings_privacy_notice'] = 'Bei aktivierter automatischer Übersetzung werden Foreninhalte an einen externen Dienst (den im Moodle AI-Subsystem konfigurierten AI-Provider oder DeepL) gesendet. Bei aktivierter Pseudonymisierung werden personenbezogene Daten wie E-Mail-Adressen, Telefonnummern und Teilnehmernamen vor der Übertragung durch Platzhalter ersetzt.';
$string['settings_purgecache'] = 'Übersetzungs-Cache';
$string['settings_purgecache_link'] = 'Übersetzungs-Cache leeren';
$string['settings_service'] = 'Übersetzungsdienst';
$string['settings_service_desc'] = 'Backend-Dienst für Übersetzungsanfragen.';
$string['settings_showhint'] = 'Hinweis über der Diskussionsliste anzeigen';
$string['settings_showhint_desc'] = 'Zeigt über dem Forum einen Hinweis, dass die automatische Übersetzung aktiv ist. Standardmäßig aus; Dropdown und einmaliger Info-Dialog werden unabhängig davon angezeigt.';
$string['showoriginal'] = 'Original anzeigen';
$string['showtranslation'] = 'Übersetzung anzeigen';
$string['status_notranslation'] = 'Übersetzung ausgeschaltet. Es werden die Originalbeiträge angezeigt.';
$string['status_targetlang'] = 'Zielsprache auf {$a} gesetzt. Beiträge werden übersetzt angezeigt, sofern eine Übersetzung vorliegt.';
$string['status_updated'] = 'Übersetzungen aktualisiert.';
$string['targetlanguage'] = 'Meine Zielsprache';
$string['tasktranslatebacklog'] = 'Bestehende Forenbeiträge übersetzen';
$string['tasktranslatepost'] = 'Forenbeitrag übersetzen';
$string['translatedfromto'] = 'Automatisch übersetzt von {$a->source} nach {$a->target}';
$string['translationavailable'] = 'Übersetzung verfügbar';
$string['translationfailed'] = 'Übersetzung dauerhaft fehlgeschlagen – Original wird angezeigt';
$string['translationpending'] = 'Übersetzung wird erstellt…';
$string['translationunavailable'] = 'Übersetzung derzeit nicht verfügbar';
