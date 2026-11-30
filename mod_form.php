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
 * Activity settings form.
 *
 * @package    mod_groupsignup
 * @copyright  2026 misko92
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/course/moodleform_mod.php');

/**
 * Settings form: name, description, which groupings to ask about, whether answers can change.
 */
class mod_groupsignup_mod_form extends moodleform_mod {
    #[\Override]
    public function definition() {
        global $COURSE;
        $mform = $this->_form;

        $mform->addElement('header', 'general', get_string('general', 'form'));
        $mform->addElement('text', 'name', get_string('name'), ['size' => 64]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addRule('name', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        $this->standard_intro_elements();

        $mform->addElement('header', 'questions', get_string('questions', 'groupsignup'));
        $groupings = [];
        foreach (groups_get_all_groupings($COURSE->id) as $g) {
            $groupings[$g->id] = format_string($g->name);
        }
        if ($groupings) {
            $mform->addElement(
                'autocomplete',
                'groupingids',
                get_string('groupingids', 'groupsignup'),
                $groupings,
                ['multiple' => true, 'noselectionstring' => get_string('nogroupingschosen', 'groupsignup')]
            );
            $mform->addRule('groupingids', null, 'required', null, 'client');
            $mform->addHelpButton('groupingids', 'groupingids', 'groupsignup');
        } else {
            $mform->addElement(
                'static',
                'nogroupings',
                get_string('groupingids', 'groupsignup'),
                get_string('nogroupingsincourse', 'groupsignup')
            );
        }
        $mform->addElement('advcheckbox', 'allowchange', get_string('allowchange', 'groupsignup'));
        $mform->setDefault('allowchange', 1);
        $mform->addHelpButton('allowchange', 'allowchange', 'groupsignup');
        $mform->addElement('text', 'maxpergroup', get_string('maxpergroup', 'groupsignup'), ['size' => 4]);
        $mform->setType('maxpergroup', PARAM_INT);
        $mform->setDefault('maxpergroup', 0);
        $mform->addHelpButton('maxpergroup', 'maxpergroup', 'groupsignup');

        $this->standard_coursemodule_elements();
        $this->add_action_buttons();
    }

    #[\Override]
    public function data_preprocessing(&$defaultvalues) {
        parent::data_preprocessing($defaultvalues);
        if (isset($defaultvalues['groupingids']) && !is_array($defaultvalues['groupingids'])) {
            $defaultvalues['groupingids'] = array_filter(explode(',', (string)$defaultvalues['groupingids']));
        }
    }

    #[\Override]
    public function data_postprocessing($data) {
        parent::data_postprocessing($data);
        if (!empty($data->completionunlocked)) {
            $suffix = $this->get_suffix();
            if (empty($data->{'completionsignup' . $suffix})) {
                $data->{'completionsignup' . $suffix} = 0;
            }
        }
    }

    #[\Override]
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (empty($data['groupingids'])) {
            $errors['groupingids'] = get_string('required');
        }
        if (isset($data['maxpergroup']) && (int)$data['maxpergroup'] < 0) {
            $errors['maxpergroup'] = get_string('maxpergroupinvalid', 'groupsignup');
        }
        return $errors;
    }

    #[\Override]
    public function add_completion_rules() {
        $mform = $this->_form;
        $el = 'completionsignup' . $this->get_suffix();
        $mform->addElement('checkbox', $el, '', get_string('completionsignup', 'groupsignup'));
        $mform->setDefault($el, 1);
        return [$el];
    }

    #[\Override]
    public function completion_rule_enabled($data) {
        return !empty($data['completionsignup' . $this->get_suffix()]);
    }
}
