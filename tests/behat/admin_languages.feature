@local @local_forumtranslation
Feature: Managing the active target languages
  In order to offer the languages my participants need
  As an admin
  I need to add and remove target languages in the plugin settings

  Background:
    Given I log in as "admin"
    And I navigate to "Plugins > Local plugins > Automatic forum translation" in site administration

  @javascript
  Scenario: Add a language and remove one of the defaults
    Given I should see "German" in the "[data-region='active']" "css_element"
    And I should not see "Ukrainian" in the "[data-region='active']" "css_element"
    When I set the field with xpath "//select[@id='id_s_local_forumtranslation_languages']" to "Ukrainian"
    Then I should see "Ukrainian" in the "[data-region='active']" "css_element"
    And I click on "Remove German" "button"
    And I should not see "German" in the "[data-region='active']" "css_element"
    And I press "Save changes"
    And I should see "Changes saved"
    And I should see "Ukrainian" in the "[data-region='active']" "css_element"
    And I should not see "German" in the "[data-region='active']" "css_element"

  @javascript
  Scenario: Fewer than two active languages are rejected
    When I click on "Remove German" "button"
    And I click on "Remove English" "button"
    And I click on "Remove Spanish" "button"
    And I click on "Remove Italian" "button"
    Then I should see "At least 2 target languages must stay active."
    And I press "Save changes"
    And I should see "At least 2 target languages must stay active."
    And I should not see "Changes saved"
