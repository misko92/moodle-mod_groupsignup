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
 * Restore structure.
 *
 * @package    mod_groupsignup
 * @copyright  2026 misko92
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Structure step: restores the activity record and maps its grouping ids to the restored groupings.
 */
class restore_groupsignup_activity_structure_step extends restore_activity_structure_step {
    #[\Override]
    protected function define_structure() {
        return $this->prepare_activity_structure([
            new restore_path_element('groupsignup', '/activity/groupsignup'),
            new restore_path_element('groupsignup_limit', '/activity/groupsignup/limits/limit'),
        ]);
    }

    /**
     * Restore the activity record.
     *
     * @param array $data
     */
    protected function process_groupsignup($data) {
        global $DB;
        $data = (object)$data;
        $data->course = $this->get_courseid();
        $data->timemodified = time();
        // Grouping ids are mapped once the groupings have been restored (after_restore).
        $newid = $DB->insert_record('groupsignup', $data);
        $this->apply_activity_instance($newid);
    }

    /**
     * Restore a per-group limit. The group id is mapped in after_restore, once the groups exist.
     *
     * @param array $data
     */
    protected function process_groupsignup_limit($data) {
        global $DB;
        $data = (object)$data;
        $data->groupsignupid = $this->get_new_parentid('groupsignup');
        $DB->insert_record('groupsignup_limit', $data);
    }

    #[\Override]
    protected function after_execute() {
        $this->add_related_files('mod_groupsignup', 'intro', null);
    }

    #[\Override]
    protected function after_restore() {
        global $DB;
        $id = $this->task->get_activityid();
        $rec = $DB->get_record('groupsignup', ['id' => $id], 'id, course, groupingids');
        if (!$rec) {
            return;
        }
        $new = [];
        foreach (array_filter(array_map('intval', explode(',', (string)$rec->groupingids))) as $old) {
            $mapped = $this->get_mappingid('grouping', $old);
            if ($mapped) {
                $new[] = (int)$mapped;
            } else if ($DB->record_exists('groupings', ['id' => $old, 'courseid' => $rec->course])) {
                // Restored into the same course without groups: the grouping still exists there.
                $new[] = $old;
            }
        }
        $DB->set_field('groupsignup', 'groupingids', implode(',', $new), ['id' => $id]);
        foreach ($DB->get_records('groupsignup_limit', ['groupsignupid' => $id]) as $limit) {
            $mapped = $this->get_mappingid('group', $limit->groupid);
            if ($mapped) {
                $DB->set_field('groupsignup_limit', 'groupid', $mapped, ['id' => $limit->id]);
            } else if (!$DB->record_exists('groups', ['id' => $limit->groupid, 'courseid' => $rec->course])) {
                $DB->delete_records('groupsignup_limit', ['id' => $limit->id]);
            }
        }
    }
}
