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
 * Backup structure.
 *
 * @package    mod_groupsignup
 * @copyright  2026 misko92
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Structure step: the activity record and its per-group limits. Answers are group memberships, backed up by
 * core with the groups.
 */
class backup_groupsignup_activity_structure_step extends backup_activity_structure_step {
    #[\Override]
    protected function define_structure() {
        $groupsignup = new backup_nested_element('groupsignup', ['id'], [
            'name', 'intro', 'introformat', 'groupingids', 'allowchange', 'maxpergroup', 'minchoices', 'maxchoices',
            'showmembers', 'sortby', 'timeopen', 'timeclose', 'completionsignup', 'timemodified',
        ]);
        $limits = new backup_nested_element('limits');
        $limit = new backup_nested_element('limit', ['id'], ['groupid', 'maxmembers']);
        $groupsignup->add_child($limits);
        $limits->add_child($limit);
        $groupsignup->set_source_table('groupsignup', ['id' => backup::VAR_ACTIVITYID]);
        $limit->set_source_table('groupsignup_limit', ['groupsignupid' => backup::VAR_PARENTID]);
        $limit->annotate_ids('group', 'groupid');
        $groupsignup->annotate_files('mod_groupsignup', 'intro', null);
        return $this->prepare_activity_structure($groupsignup);
    }
}
