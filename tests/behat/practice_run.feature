@mod @mod_quiz @quizaccess @quizaccess_practice
Feature: Practise the handling of a quiz
  In order to think about the questions only on the day of the exam
  As a student
  I need to try every technique of the quiz with easy questions

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | anna     | Anna      | Keller   |
      | tom      | Tom       | Weber    |
    And the following "courses" exist:
      | fullname              | shortname |
      | Basics of electronics | EL1       |
    And the following "course enrolments" exist:
      | user | course | role           |
      | anna | EL1    | student        |
      | tom  | EL1    | editingteacher |
    And the following "activities" exist:
      | activity | name     | course | idnumber | questionsperpage |
      | quiz     | Midterm  | EL1    | quiz1    | 1                |
      | qbank    | Circuits | EL1    | bank1    |                  |
    And the following "question categories" exist:
      | contextlevel    | reference | name |
      | Activity module | bank1     | Ohm  |
    And the following "questions" exist:
      | questioncategory | qtype     | name | questiontext          |
      | Ohm              | truefalse | TF1  | Copper is an isolator |
      | Ohm              | numerical | N1   | How many volts?       |
    And quiz "Midterm" contains the following questions:
      | question | page |
      | TF1      | 1    |
      | N1       | 2    |
    And the quiz "Midterm" has the practice run "exam"

  Scenario: A student practises without JavaScript and sees what was tried
    Given I am on the "Midterm" "quizaccess_practice > quiz" page logged in as "anna"
    And I should see "Try the exam before the exam"
    And I should see "Type a number"
    When I press "Start the practice run"
    Then I should see "Choose \"True\" or \"False\"."
    And I should not see "Copper is an isolator"
    And I set the field "False" to "1"
    And I press "Next page"
    And I should see "Type the number into the field."
    And I press "This does not work for me"
    And I press "Previous page"
    And the field "False" matches value "1"
    And I press "Finish attempt ..."
    And I should see "Summary of attempt"
    And I press "Submit all and finish"
    And I should see "Not everything is tried yet"
    And "Did not work" "text" should exist in the "//li[contains(., 'Type a number')]" "xpath_element"
    And "Tried" "text" should exist in the "//li[contains(., 'True or false')]" "xpath_element"
    And I press "Practise what is missing"
    And I should see "Question 1"

  @javascript @accessibility
  Scenario: The coach line ticks a task off and names the next one
    Given I am on the "Midterm" "quizaccess_practice > quiz" page logged in as "anna"
    And the page should meet accessibility standards
    And the ".quizaccess-practice-card" "css_element" should meet accessibility standards with "best-practice" extra tests
    When I press "Start the practice run"
    And I should see "Choose \"True\" or \"False\"."
    And I click on "True" "radio"
    Then I should see "Now change your answer."
    And I click on "False" "radio"
    And I should see "with the keyboard only"
    And the page should meet accessibility standards
    And the ".quizaccess-practice-coach" "css_element" should meet accessibility standards with "best-practice" extra tests
    And I click on "This does not work for me" "button"
    And I should see "Flag this question"
    And I press "Next page"
    And I should see "Type the number into the field."

  Scenario: Somebody who is not in the course sees no practice run
    Given the following "users" exist:
      | username | firstname | lastname |
      | ben      | Ben       | Frei     |
    When I am on the "Midterm" "quizaccess_practice > quiz" page logged in as "ben"
    Then I should see "Enrolment options"
    And I should not see "Start the practice run"
