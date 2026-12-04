@local @local_forumtranslation
Feature: Translation report for administrators
  In order to keep an eye on translation costs and problems
  As an admin
  I need a report with service usage, statistics and failed translations

  Background:
    Given the following "courses" exist:
      | fullname | shortname | category |
      | Course 1 | C1        | 0        |
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Lena      | Lehmann  | teacher1@example.com |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
    And the following "activities" exist:
      | activity | name       | course | idnumber |
      | forum    | Test forum | C1     | forum1   |
    And the following "mod_forum > discussions" exist:
      | forum  | user     | name               | message                 |
      | forum1 | teacher1 | Willkommen im Kurs | <p>Hallo zusammen</p>   |
      | forum1 | teacher1 | Zweite Frage       | <p>Noch eine Frage</p>  |
    And the following "local_forumtranslation > translations" exist:
      | post               | targetlang | sourcelang | translation           | status |
      | Willkommen im Kurs | en         | de         | <p>Hello everyone</p> | 1      |
      | Zweite Frage       | en         | de         |                       | 2      |

  Scenario: DeepL without an API key shows statistics, failures and that usage is unavailable
    Given the following config values are set as admin:
      | service     | deepl | local_forumtranslation |
      | deeplapikey |       | local_forumtranslation |
    And I log in as "admin"
    When I navigate to "Plugins > Local plugins > Translation report" in site administration
    Then I should see "Translation service: DeepL (API Pro or Free)"
    And I should see "DeepL usage could not be retrieved"
    And I should see "Last 24 hours"
    And I should see "By target language (all time)"
    And I should see "English"
    And I should see "Recent failed translations"
    And I should see "Zweite Frage"
    And I should not see "Willkommen im Kurs"

  Scenario: The Moodle AI subsystem points to the AI usage report
    Given the following config values are set as admin:
      | service | coreai | local_forumtranslation |
    And I log in as "admin"
    When I navigate to "Plugins > Local plugins > Translation report" in site administration
    Then I should see "Translations run through the Moodle AI subsystem"
    And "Open the AI usage report" "link" should exist
    And I should see "Queued translation tasks: 0"

  Scenario: The administrator queues all failed translations again after fixing the configuration
    Given the following config values are set as admin:
      | service | deepl | local_forumtranslation |
    And I log in as "admin"
    When I navigate to "Plugins > Local plugins > Translation report" in site administration
    And I follow "Retry all failed translations (1)"
    And I press "Continue"
    Then I should see "1 failed translations were queued again."
    And I should see "No failed translations."
