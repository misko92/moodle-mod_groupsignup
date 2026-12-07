<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * English strings.
 *
 * @package    mod_groupsignup
 * @copyright  2026 misko92
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['allowchange'] = 'Students can change their answers';
$string['allowchange_help'] = 'If enabled, students can come back and change their answers at any time. If disabled, their first complete answers are final; a teacher can still move them on the Groups page.';
$string['answers'] = 'Students\' answers';
$string['answersinfo'] = 'Every student and their answers. Use Change to set a student\'s answers yourself.';
$string['answerssaved'] = 'Saved the answers for {$a}.';
$string['change'] = 'Change';
$string['changeanswers'] = 'Change answers: {$a}';
$string['changeinfo'] = 'As a teacher you can pick any group, including a full one, even when students can no longer change their answers or the sign-up is closed. Choose "Not answered" to take the student out of that question\'s groups.';
$string['choosebetween'] = 'Choose {$a->min} to {$a->max}.';
$string['chooseexactly'] = 'Choose {$a->max}.';
$string['clearanswers'] = 'Clear answers';
$string['clearconfirm'] = 'Yes, take every student out of these groups so they sign up again';
$string['cleared'] = 'Answers cleared ({$a} group memberships removed). Students will be asked to sign up again.';
$string['clearinfo'] = 'Use this at the start of a new term. The {$a} students in this course are taken out of every group of the ticked questions and must sign up again. Groups themselves are kept.';
$string['clearnone'] = 'Tick at least one question to clear.';
$string['closedat'] = 'Closed: {$a}';
$string['closedinfo'] = 'Sign-up is closed. If something needs to change, ask your teacher.';
$string['closednotsignedup'] = 'Sign-up is closed and you have not signed up. Please talk to your teacher.';
$string['closesat'] = 'Closes: {$a}';
$string['completionsignup'] = 'Student must answer every question';
$string['completionsignup_desc'] = 'Answer every question';
$string['countoflimit'] = '{$a->count} of {$a->limit}';
$string['groupfull'] = '{$a} is full. Please choose another one.';
$string['groupfulllabel'] = '{$a} (full)';
$string['groupingids'] = 'Questions (groupings)';
$string['groupingids_help'] = 'Each grouping you choose becomes one required question. The answers are the groups in that grouping. A student who answers is put into the chosen group and taken out of the grouping\'s other groups. Questions appear in the order chosen here.';
$string['grouplimitsinfo'] = 'Own limit for single groups: leave a box empty to use "Most students per group"; 0 means no limit.';
$string['groupsignup:addinstance'] = 'Add a new group sign-up';
$string['groupsignup:editanswers'] = 'Change students\' answers';
$string['groupsignup:reset'] = 'Clear everyone\'s group sign-up answers';
$string['groupsignup:signup'] = 'Sign up for groups';
$string['groupsignup:view'] = 'View group sign-up';
$string['groupsignup:viewreport'] = 'View the group sign-up overview';
$string['instructions'] = 'Answer each question, then save. You will be added to the matching groups.';
$string['invalidchoice'] = 'Please answer every question with one of the options given.';
$string['limitshdr'] = 'Limits and what students see';
$string['lockedinfo'] = 'Your answers are final. If something is wrong, ask your teacher to change it.';
$string['maxchoices'] = 'Most groups per question';
$string['maxchoices_help'] = 'With more than 1, each question shows checkboxes instead of a dropdown, and students choose between "Fewest groups per question" and this many groups.';
$string['maxchoicesinvalid'] = 'Must be at least "Fewest groups per question".';
$string['maxpergroup'] = 'Most students per group';
$string['maxpergroup_help'] = 'The most students who can sign up for each group, for example 5 per lab table. Full groups are still listed but cannot be chosen. Teachers in a group do not take a place. 0 means no limit.';
$string['maxpergroupinvalid'] = 'Enter 0 (no limit) or a positive number.';
$string['minchoices'] = 'Fewest groups per question';
$string['modulename'] = 'Group sign-up';
$string['modulename_help'] = 'Group sign-up asks students one required question per grouping (for example Teacher, Period and Class) and puts them into the matching groups in one step. Teachers see how many students are in each group and who has not signed up yet.';
$string['modulenameplural'] = 'Group sign-ups';
$string['nogroupingschosen'] = 'No groupings chosen';
$string['nogroupingsincourse'] = 'This course has no groupings yet. Create groupings (each holding the groups for one question) on the Groups page first.';
$string['noinstances'] = 'There are no group sign-ups in this course.';
$string['nosets'] = 'This sign-up has no questions yet: none of its groupings exist or have groups.';
$string['notanswered'] = 'Not answered';
$string['notsignedup'] = 'Not signed up yet ({$a})';
$string['notyetopen'] = 'Sign-up opens on {$a}.';
$string['opensat'] = 'Opens: {$a}';
$string['overview'] = 'Overview';
$string['overviewinfo'] = '{$a} students in this course.';
$string['placesleft'] = '{$a->name} ({$a->left} left)';
$string['pluginadministration'] = 'Group sign-up administration';
$string['pluginname'] = 'Group sign-up';
$string['privacy:metadata'] = 'Group sign-up stores no personal data itself. Answers are saved as ordinary course group memberships.';
$string['questions'] = 'Questions';
$string['save'] = 'Save';
$string['savedsignup'] = 'Your answers have been saved. You are signed up as: {$a}';
$string['showmembers'] = 'Show students who is in each group';
$string['showmembers_help'] = 'Students see a table of the groups below the form, with the number of students in each group or also their names. Teachers in a group are not listed.';
$string['showmemberscount'] = 'Number of students only';
$string['showmembersnames'] = 'Names of the students';
$string['showmembersno'] = 'No';
$string['sortby'] = 'Order of the answers';
$string['sortbycreated'] = 'Order the groups were created';
$string['sortbyname'] = 'Group name';
$string['teacherlabel'] = '{$a->name} ({$a->count})';
$string['teacherlabellimit'] = '{$a->name} ({$a->count} of {$a->limit})';
$string['timeclose'] = 'Sign-up closes';
$string['timeclose_help'] = 'After this time students see their answers but cannot change them, and students who have not signed up are told to talk to their teacher.';
$string['timecloseinvalid'] = 'The closing time must be after the opening time.';
$string['timeopen'] = 'Sign-up opens';
$string['timinghdr'] = 'Availability';
$string['whosin'] = 'Who\'s in each group';
$string['yoursignup'] = 'You are signed up as: {$a}';
