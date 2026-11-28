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

namespace mod_groupsignup\completion;

use core_completion\activity_custom_completion;
use mod_groupsignup\local\signup;

/**
 * Custom completion: the student is in a group of every grouping the activity asks about.
 *
 * @package    mod_groupsignup
 * @copyright  2026 misko92
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class custom_completion extends activity_custom_completion {
    #[\Override]
    public function get_state(string $rule): int {
        global $DB;
        $this->validate_rule($rule);
        $instance = $DB->get_record('groupsignup', ['id' => $this->cm->instance], '*', MUST_EXIST);
        return (new signup($instance))->is_complete($this->userid) ? COMPLETION_COMPLETE : COMPLETION_INCOMPLETE;
    }

    #[\Override]
    public static function get_defined_custom_rules(): array {
        return ['completionsignup'];
    }

    #[\Override]
    public function get_custom_rule_descriptions(): array {
        return ['completionsignup' => get_string('completionsignup_desc', 'groupsignup')];
    }

    #[\Override]
    public function get_sort_order(): array {
        return ['completionview', 'completionsignup'];
    }
}
