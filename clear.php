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
 * Clear answers for every student (new term): they all sign up again.
 *
 * @package    mod_groupsignup
 * @copyright  2026 misko92
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require('../../config.php');

use mod_groupsignup\form\clear_form;
use mod_groupsignup\local\signup;

$id = required_param('id', PARAM_INT);
[$course, $cm] = get_course_and_cm_from_cmid($id, 'groupsignup');
require_login($course, false, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/groupsignup:reset', $context);
$instance = $DB->get_record('groupsignup', ['id' => $cm->instance], '*', MUST_EXIST);

$url = new moodle_url('/mod/groupsignup/clear.php', ['id' => $cm->id]);
$viewurl = new moodle_url('/mod/groupsignup/view.php', ['id' => $cm->id]);
$PAGE->set_url($url);
$PAGE->set_title(format_string($instance->name));
$PAGE->set_heading(format_string($course->fullname));

$signup = new signup($instance);
$sets = $signup->sets();
if (!$sets) {
    redirect($viewurl);
}
// Students only: anyone who can sign up, including suspended enrolments, so nobody keeps an old answer.
$students = get_enrolled_users($context, 'mod/groupsignup:signup', 0, 'u.id');

$form = new clear_form($url, ['sets' => $sets, 'cmid' => $cm->id, 'students' => count($students)]);
if ($form->is_cancelled()) {
    redirect($viewurl);
}
if (($chosen = $form->get_chosen()) !== null) {
    $removed = $signup->clear($chosen, array_keys($students));
    redirect($viewurl, get_string('cleared', 'groupsignup', $removed), null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('clearanswers', 'groupsignup'), 3);
$form->display();
echo $OUTPUT->footer();
