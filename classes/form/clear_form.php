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
 * Teacher form: which questions to clear for every student.
 *
 * Custom data: 'sets' (from signup::sets()), 'cmid', 'students' (count).
 *
 * @package    mod_groupsignup
 * @copyright  2026 misko92
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class clear_form extends \moodleform {
    #[\Override]
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement('static', 'info', '', get_string('clearinfo', 'groupsignup', $this->_customdata['students']));
        foreach ($this->_customdata['sets'] as $gid => $set) {
            $mform->addElement('advcheckbox', 'q' . $gid, '', $set->name . ': ' . implode(', ', $set->groups));
            $mform->setDefault('q' . $gid, 1);
        }
        $mform->addElement('advcheckbox', 'confirm', '', get_string('clearconfirm', 'groupsignup'));
        $mform->addElement('hidden', 'id', $this->_customdata['cmid']);
        $mform->setType('id', PARAM_INT);
        $this->add_action_buttons(true, get_string('clearanswers', 'groupsignup'));
    }

    #[\Override]
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (empty($data['confirm'])) {
            $errors['confirm'] = get_string('required');
        }
        if (!$this->chosen_from($data)) {
            $errors['confirm'] = get_string('clearnone', 'groupsignup');
        }
        return $errors;
    }

    /**
     * Grouping ids ticked in the given data.
     *
     * @param array $data
     * @return int[]
     */
    protected function chosen_from(array $data): array {
        $out = [];
        foreach (array_keys($this->_customdata['sets']) as $gid) {
            if (!empty($data['q' . $gid])) {
                $out[] = (int)$gid;
            }
        }
        return $out;
    }

    /**
     * Grouping ids to clear, after a valid submit.
     *
     * @return int[]|null
     */
    public function get_chosen(): ?array {
        $data = $this->get_data();
        return $data ? $this->chosen_from((array)$data) : null;
    }
}
