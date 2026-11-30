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
 * Settings form: questions (groupings), how many groups per question, limits, what students see, dates.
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
        $mform->addElement('select', 'sortby', get_string('sortby', 'groupsignup'), [
            0 => get_string('sortbyname', 'groupsignup'),
            1 => get_string('sortbycreated', 'groupsignup'),
        ]);
        $mform->addElement('advcheckbox', 'allowchange', get_string('allowchange', 'groupsignup'));
        $mform->setDefault('allowchange', 1);
        $mform->addHelpButton('allowchange', 'allowchange', 'groupsignup');

        // How many groups per question.
        $counts = array_combine(range(1, 10), range(1, 10));
        $mform->addElement('select', 'minchoices', get_string('minchoices', 'groupsignup'), $counts);
        $mform->setDefault('minchoices', 1);
        $mform->addElement('select', 'maxchoices', get_string('maxchoices', 'groupsignup'), $counts);
        $mform->setDefault('maxchoices', 1);
        $mform->addHelpButton('maxchoices', 'maxchoices', 'groupsignup');

        $mform->addElement('header', 'limitshdr', get_string('limitshdr', 'groupsignup'));
        $mform->addElement('text', 'maxpergroup', get_string('maxpergroup', 'groupsignup'), ['size' => 4]);
        $mform->setType('maxpergroup', PARAM_INT);
        $mform->setDefault('maxpergroup', 0);
        $mform->addHelpButton('maxpergroup', 'maxpergroup', 'groupsignup');
        $mform->addElement('select', 'showmembers', get_string('showmembers', 'groupsignup'), [
            0 => get_string('showmembersno', 'groupsignup'),
            1 => get_string('showmemberscount', 'groupsignup'),
            2 => get_string('showmembersnames', 'groupsignup'),
        ]);
        $mform->addHelpButton('showmembers', 'showmembers', 'groupsignup');
        // Own limits for single groups, listed per grouping. Empty = use "Most students per group".
        $first = true;
        foreach (groups_get_all_groupings($COURSE->id) as $grouping) {
            $groups = groups_get_all_groups($COURSE->id, 0, $grouping->id, 'g.id, g.name');
            if (!$groups) {
                continue;
            }
            if ($first) {
                $mform->addElement('static', 'grouplimitsinfo', '', get_string('grouplimitsinfo', 'groupsignup'));
                $first = false;
            }
            $mform->addElement('static', 'groupinghdr' . $grouping->id, html_writer::tag('strong', format_string($grouping->name)));
            foreach ($groups as $g) {
                $mform->addElement('text', 'limit_' . $g->id, format_string($g->name), ['size' => 4]);
                $mform->setType('limit_' . $g->id, PARAM_RAW_TRIMMED);
            }
        }

        $mform->addElement('header', 'timinghdr', get_string('timinghdr', 'groupsignup'));
        $mform->addElement('date_time_selector', 'timeopen', get_string('timeopen', 'groupsignup'), ['optional' => true]);
        $mform->addElement('date_time_selector', 'timeclose', get_string('timeclose', 'groupsignup'), ['optional' => true]);
        $mform->addHelpButton('timeclose', 'timeclose', 'groupsignup');

        $this->standard_coursemodule_elements();
        $this->add_action_buttons();
    }

    #[\Override]
    public function data_preprocessing(&$defaultvalues) {
        parent::data_preprocessing($defaultvalues);
        global $DB;
        if (!empty($defaultvalues['id'])) {
            foreach ($DB->get_records('groupsignup_limit', ['groupsignupid' => $defaultvalues['id']]) as $l) {
                $defaultvalues['limit_' . $l->groupid] = $l->maxmembers;
            }
        }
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
        foreach ($data as $key => $value) {
            if (preg_match('/^limit_\d+$/', $key) && trim((string)$value) !== '' && !preg_match('/^\d+$/', trim((string)$value))) {
                $errors[$key] = get_string('maxpergroupinvalid', 'groupsignup');
            }
        }
        if ((int)($data['minchoices'] ?? 1) > (int)($data['maxchoices'] ?? 1)) {
            $errors['maxchoices'] = get_string('maxchoicesinvalid', 'groupsignup');
        }
        if (!empty($data['timeopen']) && !empty($data['timeclose']) && $data['timeclose'] <= $data['timeopen']) {
            $errors['timeclose'] = get_string('timecloseinvalid', 'groupsignup');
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
