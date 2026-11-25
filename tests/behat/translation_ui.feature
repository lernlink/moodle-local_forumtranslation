@local @local_forumtranslation
Feature: Reading forum posts in my target language
  In order to follow discussions written in other languages
  As a participant
  I need to see posts translated into my target language and switch back to the original

  Background:
    Given the following "courses" exist:
      | fullname | shortname | category |
      | Course 1 | C1        | 0        |
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Student   | One      | student1@example.com |
      | student2 | Student   | Two      | student2@example.com |
    And the following "course enrolments" exist:
      | user     | course | role    |
      | student1 | C1     | student |
      | student2 | C1     | student |
    And the following "activities" exist:
      | activity | name       | course | idnumber |
      | forum    | Test forum | C1     | forum1   |
    And the following "local_forumtranslation > forum settings" exist:
      | forum  | enabled |
      | forum1 | 1       |
    And the following "mod_forum > discussions" exist:
      | forum  | user     | name      | message        |
      | forum1 | student1 | Begrüßung | Hallo zusammen |

  @javascript
  Scenario: A cached translation replaces the original and can be toggled
    Given the following "local_forumtranslation > translations" exist:
      | post      | targetlang | sourcelang | translation           |
      | Begrüßung | en         | de         | <p>Hello everyone</p> |
    And the following "user preferences" exist:
      | user     | preference                        | value |
      | student2 | local_forumtranslation_targetlang | en    |
    And I am on the "Test forum" "forum activity" page logged in as student2
    And I click on "Got it" "button" in the "Automatic translation" "dialogue"
    When I follow "Begrüßung"
    Then I should see "Hello everyone"
    And I should see "Automatically translated from German to English"
    And I should not see "Hallo zusammen"
    And I click on "Show original" "button"
    And I should see "Hallo zusammen"
    And I should not see "Hello everyone"
    # The status line stays above the post in both states.
    And "//div[contains(@class, 'local-forumtranslation-wrap')]/following-sibling::*[starts-with(@id, 'post-content-')]" "xpath_element" should exist
    And I should see "Translation available"
    And I click on "Show translation" "button"
    And I should see "Hello everyone"
    And I should not see "Hallo zusammen"

  @javascript
  Scenario: Choosing a target language shows posts as pending until they are translated
    Given I am on the "Test forum" "forum activity" page logged in as student2
    And I click on "Got it" "button" in the "Automatic translation" "dialogue"
    And I follow "Begrüßung"
    When I set the field "Translate posts into" to "English"
    Then I should see "Translation in progress"
    And I should see "Hallo zusammen"

  @javascript
  Scenario: Discussion titles and post subjects are translated and follow the original/translation switch
    Given the following "local_forumtranslation > translations" exist:
      | post      | targetlang | sourcelang | translation           | subject  |
      | Begrüßung | en         | de         | <p>Hello everyone</p> | Greeting |
    And the following "user preferences" exist:
      | user     | preference                        | value |
      | student2 | local_forumtranslation_targetlang | en    |
    When I am on the "Test forum" "forum activity" page logged in as student2
    And I click on "Got it" "button" in the "Automatic translation" "dialogue"
    Then I should see "Greeting" in the "th.topic" "css_element"
    And I should not see "Begrüßung" in the "th.topic" "css_element"
    And I follow "Greeting"
    And I should see "Greeting" in the ".discussionname" "css_element"
    And I should see "Greeting" in the "[data-region-content='forum-post-core-subject']" "css_element"
    And I click on "Show original" "button"
    And I should see "Begrüßung" in the ".discussionname" "css_element"
    And I should see "Begrüßung" in the "[data-region-content='forum-post-core-subject']" "css_element"
    And I set the field "Translate posts into" to "No translation"
    And I should see "Begrüßung" in the ".discussionname" "css_element"
    And I should see "Hallo zusammen"

