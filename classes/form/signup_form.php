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
 * The student's form: one required question per grouping, a dropdown or (when several answers are
 * allowed) checkboxes.
 *
 * Custom data: 'sets' (from signup::sets()), 'current' (grouping id => group ids), 'locked' (bool),
 * 'min' and 'max' (answers per question),
 * 'options' (from signup::options(): labels with places left, and the full groups, which are shown but disabled).
 *
 * @package    mod_groupsignup
 * @copyright  2026 misko92
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class signup_form extends \moodleform {
    #[\Override]
    protected function definition() {
        $mform = $this->_form;
        $sets = $this->_customdata['sets'];
        $current = $this->_customdata['current'];
        $options = $this->_customdata['options'] ?? [];
        $max = (int)($this->_customdata['max'] ?? 1);
        $min = (int)($this->_customdata['min'] ?? 1);
        $locked = !empty($this->_customdata['locked']);
        $names = [];
        foreach ($sets as $gid => $set) {
            $name = 'g' . $gid;
            $names[] = $name;
            $labels = $options[$gid]['labels'] ?? $set->groups;
            $full = $options[$gid]['full'] ?? [];
            $mine = (array)($current[$gid] ?? []);
            if ($max > 1) {
                // Several answers: one checkbox per group.
                $boxes = [];
                foreach ($labels as $groupid => $label) {
                    $attrs = in_array($groupid, $full) ? ['disabled' => 'disabled'] : [];
                    $boxes[] = $mform->createElement('checkbox', $groupid, '', $label, $attrs);
                }
                $label = $set->name . html_writer::div(
                    get_string($min == $max ? 'chooseexactly' : 'choosebetween', 'groupsignup', ['min' => $min, 'max' => $max]),
                    'small text-muted'
                );
                $mform->addGroup($boxes, $name, $label, html_writer::empty_tag('br'), true);
                foreach ($mine as $groupid) {
                    $mform->setDefault($name . '[' . $groupid . ']', 1);
                }
            } else {
                $select = $mform->addElement('select', $name, $set->name, ['' => get_string('choosedots')]);
                foreach ($labels as $groupid => $label) {
                    $select->addOption($label, $groupid, in_array($groupid, $full) ? ['disabled' => 'disabled'] : null);
                }
                $mform->setType($name, PARAM_INT);
                $mform->addRule($name, get_string('required'), 'required', null, 'client');
                if ($mine) {
                    $mform->setDefault($name, reset($mine));
                }
            }
        }
        if ($locked) {
            $mform->hardFreeze($names);
        } else {
            $mform->addElement('hidden', 'id', $this->_customdata['cmid']);
            $mform->setType('id', PARAM_INT);
            $this->add_action_buttons(false, get_string('save', 'groupsignup'));
        }
    }

    #[\Override]
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        $max = (int)($this->_customdata['max'] ?? 1);
        $min = (int)($this->_customdata['min'] ?? 1);
        foreach ($this->_customdata['sets'] as $gid => $set) {
            $full = $this->_customdata['options'][$gid]['full'] ?? [];
            $chosen = $this->chosen($data, $gid);
            if (!$chosen) {
                $errors['g' . $gid] = get_string('required');
                continue;
            }
            if ($max > 1 && (count($chosen) < $min || count($chosen) > $max)) {
                $errors['g' . $gid] = get_string(
                    $min == $max ? 'chooseexactly' : 'choosebetween',
                    'groupsignup',
                    ['min' => $min, 'max' => $max]
                );
                continue;
            }
            foreach ($chosen as $groupid) {
                if (!isset($set->groups[$groupid])) {
                    $errors['g' . $gid] = get_string('required');
                } else if (in_array($groupid, $full)) {
                    $errors['g' . $gid] = get_string('groupfull', 'groupsignup', $set->groups[$groupid]);
                }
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
     * Submitted answers as grouping id => chosen group ids.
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
