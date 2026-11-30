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

/**
 * The student's form: one required dropdown per grouping.
 *
 * Custom data: 'sets' (from signup::sets()), 'current' (grouping id => group id), 'locked' (bool),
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
        foreach ($sets as $gid => $set) {
            $name = 'g' . $gid;
            $labels = $options[$gid]['labels'] ?? $set->groups;
            $full = $options[$gid]['full'] ?? [];
            $select = $mform->addElement('select', $name, $set->name, ['' => get_string('choosedots')]);
            foreach ($labels as $groupid => $label) {
                $select->addOption($label, $groupid, in_array($groupid, $full) ? ['disabled' => 'disabled'] : null);
            }
            $mform->setType($name, PARAM_INT);
            $mform->addRule($name, get_string('required'), 'required', null, 'client');
            if (!empty($current[$gid])) {
                $mform->setDefault($name, $current[$gid]);
            }
        }
        if (!empty($this->_customdata['locked'])) {
            $mform->hardFreeze(array_map(fn($gid) => 'g' . $gid, array_keys($sets)));
        } else {
            $mform->addElement('hidden', 'id', $this->_customdata['cmid']);
            $mform->setType('id', PARAM_INT);
            $this->add_action_buttons(false, get_string('save', 'groupsignup'));
        }
    }

    #[\Override]
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        foreach ($this->_customdata['sets'] as $gid => $set) {
            $chosen = (int)($data['g' . $gid] ?? 0);
            if (!$chosen || !isset($set->groups[$chosen])) {
                $errors['g' . $gid] = get_string('required');
            } else if (in_array($chosen, $this->_customdata['options'][$gid]['full'] ?? [])) {
                $errors['g' . $gid] = get_string('groupfull', 'groupsignup', $set->groups[$chosen]);
            }
        }
        return $errors;
    }

    /**
     * Submitted answers as grouping id => group id.
     *
     * @return int[]|null
     */
    public function get_choices(): ?array {
        $data = $this->get_data();
        if (!$data) {
            return null;
        }
        $out = [];
        foreach (array_keys($this->_customdata['sets']) as $gid) {
            $out[$gid] = (int)($data->{'g' . $gid} ?? 0);
        }
        return $out;
    }
}
