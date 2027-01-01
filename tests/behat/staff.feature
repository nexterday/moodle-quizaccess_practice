@mod @mod_quiz @quizaccess @quizaccess_practice
Feature: See who has practised and help those who have not
  In order to start an exam in time
  As a teacher
  I need to know who is ready, and let people through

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
    And the following "groups" exist:
      | name  | course | idnumber |
      | Lab 1 | EL1    | G1       |
    And the following "group members" exist:
      | user | group |
      | anna | G1    |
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
      | Ohm              | truefalse | TF2  | Ohm is a unit         |
    And quiz "Midterm" contains the following questions:
      | question | page |
      | TF1      | 1    |

    And the quiz "Midterm" has the practice run "exam"

  @javascript @accessibility
  Scenario: A teacher lets a person and a group through
    Given I am on the "Midterm" "quiz activity" page logged in as "tom"
    When I follow "Who has practised"
    Then I should see "0 of 1 students are ready"
    And I should see "Not practised" in the "Anna Keller" "table_row"
    And I press "Let through without a practice run" action in the "Anna Keller" report row
    And I set the field "Reason" to "Practised at the help desk"
    And I press "Let through without a practice run"
    And I should see "Let through" in the "Anna Keller" "table_row"
    And I should see "Practised at the help desk"
    And I press "Take back: Anna Keller"
    And I should see "Nobody so far."
    And I follow "Let a group through"
    And I set the field "Group" to "Lab 1"
    And I set the field "Reason" to "Practised in the lab"
    And I press "Let through without a practice run"
    And I should see "Group: Lab 1"
    And the "region-main" "region" should meet accessibility standards
    And I am on the "Midterm" "quiz activity" page logged in as "anna"
    And "Attempt quiz" "button" should exist

  @javascript @accessibility
  Scenario: A teacher chooses a question for the practice runs of the course
    Given I am on the "Midterm" "quiz activity" page logged in as "tom"
    And I follow "Who has practised"
    And I follow "Sample questions"
    And the "region-main" "region" should meet accessibility standards
    When I click on "Choose a question: True or false" "link"
    And I set the field "Question" to "Circuits: TF2"
    And I press "Use this question"
    Then I should see "TF2"
    And I am on the "Midterm" "quiz activity" page logged in as "anna"
    And I click on "Start the practice run" "link"
    And I press "Start the practice run"
    And I should see "Ohm is a unit"
    And I should see "Answer this question."
