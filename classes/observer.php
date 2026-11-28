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

namespace mod_groupsignup;

/**
 * Keeps completion right when a teacher changes groups by hand (Groups page, bulk tools).
 *
 * @package    mod_groupsignup
 * @copyright  2026 misko92
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class observer {
    /**
     * A group membership was added or removed: recheck sign-up completion in that course.
     *
     * @param \core\event\base $event group_member_added or group_member_removed
     */
    public static function membership_changed(\core\event\base $event): void {
        $userid = (int)$event->relateduserid;
        $courseid = (int)$event->courseid;
        if (!$userid || !$courseid) {
            return;
        }
        $course = get_course($courseid);
        $completion = new \completion_info($course);
        if (!$completion->is_enabled()) {
            return;
        }
        foreach (get_fast_modinfo($course)->get_instances_of('groupsignup') as $cm) {
            $rules = $cm->customdata['customcompletionrules'] ?? [];
            if ($cm->completion == COMPLETION_TRACKING_AUTOMATIC && !empty($rules['completionsignup'])) {
                $completion->update_state($cm, COMPLETION_UNKNOWN, $userid);
            }
        }
    }
}
