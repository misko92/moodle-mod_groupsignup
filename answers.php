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
 * Teachers: every student's answers, and a form to change one student's answers.
 *
 * @package    mod_groupsignup
 * @copyright  2026 misko92
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require('../../config.php');

use mod_groupsignup\form\answers_form;
use mod_groupsignup\local\signup;

$id = required_param('id', PARAM_INT);
$userid = optional_param('userid', 0, PARAM_INT);
[$course, $cm] = get_course_and_cm_from_cmid($id, 'groupsignup');
require_login($course, false, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/groupsignup:viewreport', $context);
$instance = $DB->get_record('groupsignup', ['id' => $cm->instance], '*', MUST_EXIST);

$listurl = new moodle_url('/mod/groupsignup/answers.php', ['id' => $cm->id]);
$PAGE->set_url($userid ? new moodle_url($listurl, ['userid' => $userid]) : $listurl);
$PAGE->set_title(format_string($instance->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->activityheader->disable();

$signup = new signup($instance);
$sets = $signup->sets();
if (!$sets) {
    redirect(new moodle_url('/mod/groupsignup/view.php', ['id' => $cm->id]));
}
$canedit = has_capability('mod/groupsignup:editanswers', $context);
$namefields = implode(', ', array_map(fn($f) => 'u.' . $f, \core_user\fields::get_name_fields()));

if ($userid) {
    require_capability('mod/groupsignup:editanswers', $context);
    // Anyone who can sign up, suspended enrolments included (a teacher may tidy those up too).
    $students = get_enrolled_users($context, 'mod/groupsignup:signup', 0, 'u.id, ' . $namefields);
    if (!isset($students[$userid])) {
        throw new moodle_exception('invaliduser');
    }
    $student = $students[$userid];
    // Labels with how many students each group has (and its limit), so a full group is visible but pickable.
    $labels = [];
    foreach ($sets as $gid => $set) {
        foreach ($set->groups as $groupid => $name) {
            $limit = $signup->limit_for($groupid);
            $a = ['name' => $name, 'count' => $signup->count($groupid), 'limit' => $limit];
            $labels[$gid][$groupid] = get_string($limit ? 'teacherlabellimit' : 'teacherlabel', 'groupsignup', $a);
        }
    }
    $form = new answers_form($PAGE->url, [
        'sets' => $sets,
        'current' => $signup->current_all($userid),
        'labels' => $labels,
        'max' => $signup->max_choices(),
        'cmid' => $cm->id,
        'userid' => $userid,
    ]);
    if ($form->is_cancelled()) {
        redirect($listurl);
    }
    if (($choices = $form->get_choices()) !== null) {
        $signup->set_answers($userid, $choices);
        $completion = new completion_info($course);
        if ($completion->is_enabled($cm) == COMPLETION_TRACKING_AUTOMATIC) {
            $completion->update_state($cm, COMPLETION_UNKNOWN, $userid);
        }
        redirect(
            $listurl,
            get_string('answerssaved', 'groupsignup', fullname($student)),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    }
    echo $OUTPUT->header();
    echo $OUTPUT->heading(get_string('changeanswers', 'groupsignup', fullname($student)), 3);
    echo html_writer::tag('p', get_string('changeinfo', 'groupsignup'));
    $form->display();
    echo $OUTPUT->footer();
    exit;
}

// The list: active students, their answers per question.
$students = get_enrolled_users(
    $context,
    'mod/groupsignup:signup',
    0,
    'u.id, ' . $namefields,
    'u.lastname, u.firstname',
    0,
    0,
    true
);
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('answers', 'groupsignup'), 3);
echo html_writer::div(html_writer::link(
    new moodle_url('/mod/groupsignup/view.php', ['id' => $cm->id]),
    get_string('back')
), 'mb-2');
echo html_writer::tag('p', get_string($canedit ? 'answersinfo' : 'overviewinfo', 'groupsignup', count($students)));
$table = new html_table();
$table->attributes['class'] = 'generaltable';
$table->head = [get_string('fullname')];
foreach ($sets as $set) {
    $table->head[] = $set->name;
}
if ($canedit) {
    $table->head[] = '';
}
$notanswered = html_writer::tag('em', get_string('notanswered', 'groupsignup'), ['class' => 'text-muted']);
foreach ($students as $u) {
    $row = [fullname($u)];
    $current = $signup->current_all($u->id);
    foreach ($sets as $gid => $set) {
        $names = array_map(fn($groupid) => $set->groups[$groupid], (array)($current[$gid] ?? []));
        $row[] = $names ? implode(', ', $names) : $notanswered;
    }
    if ($canedit) {
        $row[] = html_writer::link(new moodle_url($listurl, ['userid' => $u->id]), get_string('change', 'groupsignup'));
    }
    $table->data[] = $row;
}
echo html_writer::table($table);
echo $OUTPUT->footer();
