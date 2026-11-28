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

namespace mod_groupsignup\local;

use stdClass;

/**
 * Sign-up logic: one question per grouping, the answer is a group of that grouping.
 *
 * A student counts as signed up when they are a member of at least one group of every configured
 * grouping. Saving an answer puts the student in the chosen group and takes them out of the other
 * groups of the same grouping, so each grouping ends up with exactly one group per student.
 *
 * @package    mod_groupsignup
 * @copyright  2026 misko92
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class signup {
    /** @var stdClass the groupsignup record */
    protected stdClass $instance;

    /** @var array|null cached sets */
    protected ?array $sets = null;

    /**
     * Constructor.
     *
     * @param stdClass $instance groupsignup record
     */
    public function __construct(stdClass $instance) {
        $this->instance = $instance;
    }

    /**
     * Grouping ids of an instance, in question order.
     *
     * @param stdClass $instance groupsignup record
     * @return int[]
     */
    public static function grouping_ids(stdClass $instance): array {
        $ids = array_map('intval', explode(',', (string)$instance->groupingids));
        return array_values(array_unique(array_filter($ids)));
    }

    /**
     * The questions: one per grouping that still exists and has groups.
     *
     * @return stdClass[] keyed by grouping id: ->id, ->name, ->groups (group id => name, sorted by name)
     */
    public function sets(): array {
        if ($this->sets !== null) {
            return $this->sets;
        }
        $this->sets = [];
        $courseid = (int)$this->instance->course;
        foreach (self::grouping_ids($this->instance) as $gid) {
            $grouping = groups_get_grouping($gid, 'id, courseid, name');
            if (!$grouping || (int)$grouping->courseid !== $courseid) {
                continue;
            }
            $groups = [];
            foreach (groups_get_all_groups($courseid, 0, $gid, 'g.id, g.name') as $g) {
                $groups[(int)$g->id] = format_string($g->name, true, ['context' => \context_course::instance($courseid)]);
            }
            if (!$groups) {
                continue;
            }
            \core_collator::asort($groups, \core_collator::SORT_NATURAL);
            $this->sets[$gid] = (object)[
                'id' => $gid,
                'name' => format_string($grouping->name, true, ['context' => \context_course::instance($courseid)]),
                'groups' => $groups,
            ];
        }
        return $this->sets;
    }

    /**
     * The user's current answer per grouping.
     *
     * @param int $userid
     * @return int[] grouping id => group id (0 when the user is in none of its groups;
     *               the first by name when in several)
     */
    public function current(int $userid): array {
        $mine = groups_get_user_groups((int)$this->instance->course, $userid);
        $out = [];
        foreach ($this->sets() as $gid => $set) {
            $out[$gid] = 0;
            foreach (array_keys($set->groups) as $groupid) {
                if (in_array($groupid, $mine[$gid] ?? [])) {
                    $out[$gid] = $groupid;
                    break;
                }
            }
        }
        return $out;
    }

    /**
     * Whether the user has an answer for every question.
     *
     * @param int $userid
     * @return bool false when the activity has no usable groupings
     */
    public function is_complete(int $userid): bool {
        $current = $this->current($userid);
        return $current && !in_array(0, $current, true);
    }

    /**
     * Clear answers: take the given users out of every group of the chosen questions.
     *
     * Used at the start of a new term so everyone signs up again. Groups outside the activity's
     * groupings are not touched.
     *
     * @param int[] $groupingids questions to clear (ids not belonging to this activity are ignored)
     * @param int[] $userids users to clear
     * @return int number of memberships removed
     */
    public function clear(array $groupingids, array $userids): int {
        global $CFG;
        require_once($CFG->dirroot . '/group/lib.php');
        $removed = 0;
        $sets = array_intersect_key($this->sets(), array_flip(array_map('intval', $groupingids)));
        foreach ($sets as $set) {
            foreach (array_keys($set->groups) as $groupid) {
                foreach ($userids as $userid) {
                    if (groups_is_member($groupid, $userid)) {
                        groups_remove_member($groupid, $userid);
                        $removed++;
                    }
                }
            }
        }
        return $removed;
    }

    /**
     * Save answers: join the chosen group of each grouping and leave the grouping's other groups.
     *
     * @param int $userid
     * @param int[] $choices grouping id => group id; every question must be answered
     * @return int number of membership changes made
     * @throws \moodle_exception when an answer is missing or not a group of that grouping
     */
    public function save(int $userid, array $choices): int {
        global $CFG;
        require_once($CFG->dirroot . '/group/lib.php');
        $changes = 0;
        $sets = $this->sets();
        foreach ($sets as $gid => $set) {
            $chosen = (int)($choices[$gid] ?? 0);
            if (!isset($set->groups[$chosen])) {
                throw new \moodle_exception('invalidchoice', 'mod_groupsignup');
            }
        }
        foreach ($sets as $gid => $set) {
            $chosen = (int)$choices[$gid];
            foreach (array_keys($set->groups) as $groupid) {
                $member = groups_is_member($groupid, $userid);
                if ($groupid === $chosen && !$member) {
                    groups_add_member($groupid, $userid);
                    $changes++;
                } else if ($groupid !== $chosen && $member) {
                    groups_remove_member($groupid, $userid);
                    $changes++;
                }
            }
        }
        return $changes;
    }
}
