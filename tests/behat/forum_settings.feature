@local @local_forumtranslation
Feature: Per-forum automatic translation setting
  In order to control which forums are machine translated
  As an editing teacher
  I need to enable automatic translation in the forum settings and have it persist

  Background:
    Given the following "courses" exist:
      | fullname | shortname | category |
      | Course 1 | C1        | 0        |
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Teacher   | One      | teacher1@example.com |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
    And the following "activities" exist:
      | activity | name        | course | idnumber |
      | forum    | Test forum  | C1     | forum1   |

  @javascript
  Scenario: Editing teacher enables automatic translation for a forum
    Given I am on the "Test forum" "forum activity editing" page logged in as teacher1
    And I expand all fieldsets
    When I set the field "Enable automatic translation" to "1"
    And I press "Save and return to course"
    And I am on the "Test forum" "forum activity editing" page
    And I expand all fieldsets
    Then the field "Enable automatic translation" matches value "1"

  @javascript
  Scenario: Automatic translation is off by default
    Given I am on the "Test forum" "forum activity editing" page logged in as teacher1
    And I expand all fieldsets
    Then the field "Enable automatic translation" matches value "0"
