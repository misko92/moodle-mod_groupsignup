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
 * Sign-up page: the form for students, an overview for teachers.
 *
 * @package    mod_groupsignup
 * @copyright  2026 misko92
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require('../../config.php');

use mod_groupsignup\form\signup_form;
use mod_groupsignup\local\signup;

$id = required_param('id', PARAM_INT);
[$course, $cm] = get_course_and_cm_from_cmid($id, 'groupsignup');
require_login($course, true, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/groupsignup:view', $context);
$instance = $DB->get_record('groupsignup', ['id' => $cm->instance], '*', MUST_EXIST);

$url = new moodle_url('/mod/groupsignup/view.php', ['id' => $cm->id]);
$PAGE->set_url($url);
$PAGE->set_title(format_string($instance->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->activityheader->set_description(format_module_intro('groupsignup', $instance, $cm->id));

\mod_groupsignup\event\course_module_viewed::create([
    'objectid' => $instance->id,
    'context' => $context,
])->trigger();
(new completion_info($course))->set_module_viewed($cm);

$signup = new signup($instance);
$sets = $signup->sets();
$cansignup = has_capability('mod/groupsignup:signup', $context, null, false);
$form = null;

if ($cansignup && $sets) {
    $current = $signup->current($USER->id);
    $complete = $signup->is_complete($USER->id);
    $locked = $complete && empty($instance->allowchange);
    $form = new signup_form($url, [
        'sets' => $sets,
        'current' => $current,
        'locked' => $locked,
        'cmid' => $cm->id,
        'options' => $signup->options($USER->id),
    ]);
    if (!$locked && ($choices = $form->get_choices())) {
        require_sesskey();
        try {
            $signup->save($USER->id, $choices);
        } catch (moodle_exception $e) {
            // Someone else took the last place between showing the form and saving it.
            if ($e->errorcode !== 'groupfull') {
                throw $e;
            }
            redirect($url, $e->getMessage(), null, \core\output\notification::NOTIFY_ERROR);
        }
        // The group membership events update completion; this covers a save that changed nothing.
        $completion = new completion_info($course);
        if ($completion->is_enabled($cm) == COMPLETION_TRACKING_AUTOMATIC) {
            $completion->update_state($cm, COMPLETION_UNKNOWN, $USER->id);
        }
        // Back to the top of the course page (where the confirmation with the answers shows).
        $answers = [];
        foreach ($sets as $gid => $set) {
            $answers[] = $set->groups[$choices[$gid]];
        }
        $courseurl = new moodle_url('/course/view.php', ['id' => $course->id]);
        redirect(
            $courseurl,
            get_string('savedsignup', 'groupsignup', implode(', ', $answers)),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    }
}

echo $OUTPUT->header();

if (!$sets) {
    echo $OUTPUT->notification(get_string('nosets', 'groupsignup'), \core\output\notification::NOTIFY_WARNING);
} else if ($form) {
    $current = $signup->current($USER->id);
    if ($signup->is_complete($USER->id)) {
        $parts = [];
        foreach ($sets as $gid => $set) {
            $parts[] = $set->groups[$current[$gid]];
        }
        echo $OUTPUT->notification(
            get_string('yoursignup', 'groupsignup', implode(', ', $parts)),
            \core\output\notification::NOTIFY_INFO,
            false
        );
        if (empty($instance->allowchange)) {
            echo html_writer::tag('p', get_string('lockedinfo', 'groupsignup'));
        }
    } else {
        echo html_writer::tag('p', get_string('instructions', 'groupsignup'));
    }
    $form->display();
}

if ($sets && has_capability('mod/groupsignup:viewreport', $context)) {
    // Students (anyone who can sign up), active enrolments only.
    $students = get_enrolled_users(
        $context,
        'mod/groupsignup:signup',
        0,
        'u.id, ' . implode(', ', array_map(fn($f) => 'u.' . $f, \core_user\fields::get_name_fields())),
        'u.lastname, u.firstname',
        0,
        0,
        true
    );
    echo $OUTPUT->heading(get_string('overview', 'groupsignup'), 3);
    if (has_capability('mod/groupsignup:reset', $context)) {
        echo html_writer::div($OUTPUT->single_button(
            new moodle_url('/mod/groupsignup/clear.php', ['id' => $cm->id]),
            get_string('clearanswers', 'groupsignup'),
            'get'
        ), 'mb-3');
    }
    echo html_writer::tag('p', get_string('overviewinfo', 'groupsignup', count($students)));
    $missing = [];
    foreach ($sets as $gid => $set) {
        $table = new html_table();
        $limit = $signup->limit();
        $table->head = [$set->name, $limit ? get_string('studentsoflimit', 'groupsignup', $limit) : get_string('students')];
        $table->attributes['class'] = 'generaltable w-auto';
        $answered = [];
        foreach ($set->groups as $groupid => $groupname) {
            $members = array_intersect_key($students, groups_get_members($groupid, 'u.id'));
            $answered += $members;
            $link = html_writer::link(new moodle_url('/group/members.php', ['group' => $groupid]), $groupname);
            $table->data[] = [$link, count($members)];
        }
        $table->data[] = [html_writer::tag('em', get_string('notanswered', 'groupsignup')),
            count($students) - count($answered)];
        echo html_writer::table($table);
        foreach (array_diff_key($students, $answered) as $uid => $u) {
            $missing[$uid] = $u;
        }
    }
    echo $OUTPUT->heading(get_string('notsignedup', 'groupsignup', count($missing)), 4);
    if ($missing) {
        $items = [];
        foreach ($missing as $u) {
            $items[] = html_writer::link(
                new moodle_url('/user/view.php', ['id' => $u->id, 'course' => $course->id]),
                fullname($u)
            );
        }
        echo html_writer::alist($items);
    }
}

echo $OUTPUT->footer();
