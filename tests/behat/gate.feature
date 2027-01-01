@mod @mod_quiz @quizaccess @quizaccess_practice
Feature: Ask for a practice run before the first attempt
  In order to have an exam without questions about the handling
  As a teacher
  I need students to practise before they start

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
      | activity | name     | course | idnumber |
      | quiz     | Midterm  | EL1    | quiz1    |
      | qbank    | Circuits | EL1    | bank1    |
    And the following "question categories" exist:
      | contextlevel    | reference | name |
      | Activity module | bank1     | Ohm  |
    And the following "questions" exist:
      | questioncategory | qtype     | name | questiontext          |
      | Ohm              | truefalse | TF1  | Copper is an isolator |
    And quiz "Midterm" contains the following questions:
      | question | page |
      | TF1      | 1    |

  @javascript
  Scenario: A teacher asks for a practice run and a student does it
    Given I am on the "Midterm" "quiz activity editing" page logged in as "tom"
    And I expand all fieldsets
    And I should not see "Practice run needed"
    And I set the field "Exam practice run" to "Own settings"
    And I should see "Practice run needed"
    And I set the field "Remind this many days before" to "soon"
    And I press "Save and display"
    And I should see "Write one to five whole numbers from 1 to 60"
    And I set the field "Exam practice run" to "Needed once before the first attempt"
    And I press "Save and display"
    And I should see "Students can try this quiz with easy questions first."
    When I am on the "Midterm" "quiz activity" page logged in as "anna"
    Then I should see "Before your first attempt, do a short practice run."
    And "Attempt quiz" "button" should not exist
    And I click on "Start the practice run" "link"
    And I press "Start the practice run"
    And I click on "False" "radio"
    And I should see "Now change your answer."
    And I press "Finish attempt ..."
    And I press "Submit all and finish"
    And I click on "Submit all and finish" "button" in the "Submit all your answers and finish?" "dialogue"
    And I should see "Not everything is tried yet"
    And I click on "Back to the quiz" "link"
    And I should see "Practice run done."
    And I press "Attempt quiz"
    And I should see "Copper is an isolator"
