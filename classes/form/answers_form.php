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

namespace mod_groupsignup\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

use html_writer;

/**
 * Teacher form to set one student's answers: every group can be picked (full ones too),
 * and a question can be left unanswered.
 *
 * Custom data: 'sets' (signup::sets()), 'current' (signup::current_all() for the student),
 * 'labels' (grouping id => group id => label), 'max' (answers per question), 'cmid', 'userid'.
 *
 * @package    mod_groupsignup
 * @copyright  2026 misko92
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class answers_form extends \moodleform {
    #[\Override]
    protected function definition() {
        $mform = $this->_form;
        $max = (int)($this->_customdata['max'] ?? 1);
        foreach ($this->_customdata['sets'] as $gid => $set) {
            $name = 'g' . $gid;
            $labels = $this->_customdata['labels'][$gid] ?? $set->groups;
            $mine = (array)($this->_customdata['current'][$gid] ?? []);
            if ($max > 1) {
                $boxes = [];
                foreach ($labels as $groupid => $label) {
                    $boxes[] = $mform->createElement('checkbox', $groupid, '', $label);
                }
                $mform->addGroup($boxes, $name, $set->name, html_writer::empty_tag('br'), true);
                foreach ($mine as $groupid) {
                    $mform->setDefault($name . '[' . $groupid . ']', 1);
                }
            } else {
                $mform->addElement('select', $name, $set->name, [0 => get_string('notanswered', 'groupsignup')] + $labels);
                $mform->setType($name, PARAM_INT);
                $mform->setDefault($name, $mine ? reset($mine) : 0);
            }
        }
        $mform->addElement('hidden', 'id', $this->_customdata['cmid']);
        $mform->setType('id', PARAM_INT);
        $mform->addElement('hidden', 'userid', $this->_customdata['userid']);
        $mform->setType('userid', PARAM_INT);
        $this->add_action_buttons(true, get_string('save', 'groupsignup'));
    }

    #[\Override]
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        $max = (int)($this->_customdata['max'] ?? 1);
        foreach (array_keys($this->_customdata['sets']) as $gid) {
            if (count($this->chosen($data, $gid)) > $max) {
                $errors['g' . $gid] = get_string('choosebetween', 'groupsignup', ['min' => 0, 'max' => $max]);
            }
        }
        return $errors;
    }

    /**
     * The group ids chosen for one question.
     *
     * @param array|\stdClass $data submitted data
     * @param int $gid grouping id
     * @return int[]
     */
    protected function chosen($data, int $gid): array {
        $value = ((array)$data)['g' . $gid] ?? null;
        if (is_array($value)) {
            return array_map('intval', array_keys(array_filter($value)));
        }
        return $value ? [(int)$value] : [];
    }

    /**
     * Submitted answers as grouping id => chosen group ids (empty = not answered).
     *
     * @return int[][]|null
     */
    public function get_choices(): ?array {
        $data = $this->get_data();
        if (!$data) {
            return null;
        }
        $out = [];
        foreach (array_keys($this->_customdata['sets']) as $gid) {
            $out[$gid] = $this->chosen($data, $gid);
        }
        return $out;
    }
}
