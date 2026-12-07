@mod @mod_groupsignup
Feature: Students sign up for one group per grouping in a single form
  In order to sort students into teacher, period and class groups
  As a student
  I need to answer one required question per grouping and land in the matching groups

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Terry     | Teacher  | teacher1@example.com |
      | student1 | Sam       | Student  | student1@example.com |
      | student2 | Sue       | Student  | student2@example.com |
    And the following "courses" exist:
      | fullname  | shortname | enablecompletion |
      | Chemistry | CHEM      | 1                |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | CHEM   | editingteacher |
      | student1 | CHEM   | student        |
      | student2 | CHEM   | student        |
    And the following "groups" exist:
      | name      | course | idnumber |
      | Period 1  | CHEM   | p1       |
      | Period 2  | CHEM   | p2       |
      | Chem A    | CHEM   | ca       |
      | Chem B    | CHEM   | cb       |
    And the following "groupings" exist:
      | name     | course | idnumber |
      | Periods  | CHEM   | periods  |
      | Sections | CHEM   | sections |
    And the following "grouping groups" exist:
      | grouping | group |
      | periods  | p1    |
      | periods  | p2    |
      | sections | ca    |
      | sections | cb    |
    And the following "activities" exist:
      | activity    | course | name        | groupings         | completion | completionsignup |
      | groupsignup | CHEM   | Class signup | Periods, Sections | 2          | 1                |

  @javascript
  Scenario: A student answers both questions and lands in both groups
    Given I am on the "Class signup" "groupsignup activity" page logged in as "student1"
    And I should see "Answer each question"
    When I set the following fields to these values:
      | Periods  | Period 2 |
      | Sections | Chem B   |
    And I press "Save"
    Then I should see "Your answers have been saved."
    And I should see "You are signed up as: Period 2, Chem B"
    And I should see "Class signup" in the "region-main" "region"
    And I should not see "Answer each question"
    And I am on "Chemistry" course homepage
    And the "Answer every question" completion condition of "Class signup" is displayed as "done"

  Scenario: The teacher sees counts and who has not signed up
    Given the following "group members" exist:
      | user     | group |
      | student1 | p1    |
      | student1 | ca    |
    When I am on the "Class signup" "groupsignup activity" page logged in as "teacher1"
    Then I should see "2 students in this course."
    And I should see "Not signed up yet (1)"
    And I should see "Sue Student"
    And I should not see "Sam Student" in the "region-main" "region"

  @javascript
  Scenario: The teacher clears answers so students sign up again
    Given the following "group members" exist:
      | user     | group |
      | student1 | p1    |
      | student1 | ca    |
    And I am on the "Class signup" "groupsignup activity" page logged in as "teacher1"
    When I press "Clear answers"
    And I set the field "Sections: Chem A, Chem B" to "0"
    And I set the field "Yes, take every student out of these groups so they sign up again" to "1"
    And I press "Clear answers"
    Then I should see "Answers cleared (1 group memberships removed)"
    And I should see "Not signed up yet (2)"
    And I log out
    And I am on the "Class signup" "groupsignup activity" page logged in as "student1"
    And I should see "Answer each question"
    And the field "Sections" matches value "Chem A"

  Scenario: Students choose several groups and see who is in each group
    Given the following "activities" exist:
      | activity    | course | name  | groupings | maxchoices | showmembers |
      | groupsignup | CHEM   | Clubs | Sections  | 2          | 2           |
    And the following "group members" exist:
      | user     | group |
      | student2 | ca    |
    When I am on the "Clubs" "groupsignup activity" page logged in as "student1"
    Then I should see "Choose 1 to 2."
    And I should see "Who's in each group"
    And I should see "Sue Student"
    And I set the following fields to these values:
      | Chem A | 1 |
      | Chem B | 1 |
    And I press "Save"
    And I should see "You are signed up as: Chem A, Chem B"

  Scenario: After the closing date students cannot sign up
    Given the following "activities" exist:
      | activity    | course | name       | groupings | timeclose     |
      | groupsignup | CHEM   | Late signup | Sections  | ##yesterday## |
    When I am on the "Late signup" "groupsignup activity" page logged in as "student1"
    Then I should see "Sign-up is closed and you have not signed up."
    And "Save" "button" should not exist

  Scenario: The teacher changes a student's answer even when answers are locked
    Given the following "group members" exist:
      | user     | group |
      | student1 | p1    |
      | student1 | ca    |
    And I am on the "Class signup" "groupsignup activity" page logged in as "teacher1"
    When I press "Students' answers"
    Then the following should exist in the "generaltable" table:
      | Full name              | Periods  | Sections     |
      | Sam Student            | Period 1 | Chem A       |
      | Sue Student            | Not answered | Not answered |
    And I click on "Change" "link" in the "Sam Student" "table_row"
    And I should see "Change answers: Sam Student"
    And I set the field "Periods" to "Period 2 (0)"
    And I set the field "Sections" to "Not answered"
    And I press "Save"
    And I should see "Saved the answers for Sam Student."
    And the following should exist in the "generaltable" table:
      | Full name              | Periods  | Sections     |
      | Sam Student            | Period 2 | Not answered |

