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
 * Sign-up logic: one question per grouping, the answers are groups of that grouping.
 *
 * A student counts as signed up when they are a member of at least minchoices groups of every
 * configured grouping. Saving answers puts the student in the chosen groups and takes them out of
 * the other groups of the same grouping.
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

    /** @var int[]|null cached ids of the course's active students (users who can sign up) */
    protected ?array $studentids = null;

    /** @var int[]|null cached per-group limits: group id => most students */
    protected ?array $grouplimits = null;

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
     * Fewest groups a student must choose per question.
     *
     * @return int
     */
    public function min_choices(): int {
        return max(1, (int)($this->instance->minchoices ?? 1));
    }

    /**
     * Most groups a student may choose per question (1 = a single answer).
     *
     * @return int
     */
    public function max_choices(): int {
        return max($this->min_choices(), (int)($this->instance->maxchoices ?? 1));
    }

    /**
     * The questions: one per grouping that still exists and has groups.
     *
     * @return stdClass[] keyed by grouping id: ->id, ->name, ->groups (group id => name, in the chosen order)
     */
    public function sets(): array {
        if ($this->sets !== null) {
            return $this->sets;
        }
        $this->sets = [];
        $courseid = (int)$this->instance->course;
        $context = \context_course::instance($courseid);
        foreach (self::grouping_ids($this->instance) as $gid) {
            $grouping = groups_get_grouping($gid, 'id, courseid, name');
            if (!$grouping || (int)$grouping->courseid !== $courseid) {
                continue;
            }
            $groups = [];
            foreach (groups_get_all_groups($courseid, 0, $gid, 'g.id, g.name') as $g) {
                $groups[(int)$g->id] = format_string($g->name, true, ['context' => $context]);
            }
            if (!$groups) {
                continue;
            }
            if (empty($this->instance->sortby)) {
                \core_collator::asort($groups, \core_collator::SORT_NATURAL);
            } else {
                ksort($groups);
            }
            $this->sets[$gid] = (object)[
                'id' => $gid,
                'name' => format_string($grouping->name, true, ['context' => $context]),
                'groups' => $groups,
            ];
        }
        return $this->sets;
    }

    /**
     * The user's current answers per grouping.
     *
     * @param int $userid
     * @return int[][] grouping id => group ids the user is in (in answer order, may be empty)
     */
    public function current_all(int $userid): array {
        $mine = groups_get_user_groups((int)$this->instance->course, $userid);
        $out = [];
        foreach ($this->sets() as $gid => $set) {
            $out[$gid] = [];
            foreach (array_keys($set->groups) as $groupid) {
                if (in_array($groupid, $mine[$gid] ?? [])) {
                    $out[$gid][] = $groupid;
                }
            }
        }
        return $out;
    }

    /**
     * The user's current answer per grouping (the first one when there are several).
     *
     * @param int $userid
     * @return int[] grouping id => group id (0 when the user is in none of its groups)
     */
    public function current(int $userid): array {
        return array_map(fn($ids) => $ids[0] ?? 0, $this->current_all($userid));
    }

    /**
     * Whether the user has enough answers for every question.
     *
     * @param int $userid
     * @return bool false when the activity has no usable groupings
     */
    public function is_complete(int $userid): bool {
        $current = $this->current_all($userid);
        if (!$current) {
            return false;
        }
        foreach ($current as $ids) {
            if (count($ids) < $this->min_choices()) {
                return false;
            }
        }
        return true;
    }

    /**
     * Whether students can sign up at the given time.
     *
     * @param int|null $now defaults to time()
     * @return string 'open', 'notyetopen' or 'closed'
     */
    public function state(?int $now = null): string {
        $now = $now ?? time();
        if (!empty($this->instance->timeopen) && $now < (int)$this->instance->timeopen) {
            return 'notyetopen';
        }
        if (!empty($this->instance->timeclose) && $now >= (int)$this->instance->timeclose) {
            return 'closed';
        }
        return 'open';
    }

    /**
     * Most students in a group: the group's own limit, else the activity's, 0 = no limit.
     *
     * @param int $groupid
     * @return int
     */
    public function limit_for(int $groupid): int {
        global $DB;
        if ($this->grouplimits === null) {
            $this->grouplimits = [];
            if (!empty($this->instance->id)) {
                $this->grouplimits = array_map('intval', $DB->get_records_menu(
                    'groupsignup_limit',
                    ['groupsignupid' => $this->instance->id],
                    '',
                    'groupid, maxmembers'
                ));
            }
        }
        return $this->grouplimits[$groupid] ?? $this->limit();
    }

    /**
     * The activity's "Most students per group", 0 = no limit.
     *
     * @return int
     */
    public function limit(): int {
        return max(0, (int)($this->instance->maxpergroup ?? 0));
    }

    /**
     * Whether any group of the activity has a limit.
     *
     * @return bool
     */
    public function has_limits(): bool {
        foreach ($this->sets() as $set) {
            foreach (array_keys($set->groups) as $groupid) {
                if ($this->limit_for($groupid)) {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * Ids of the active students in a group. Teachers in a group are not included.
     *
     * @param int $groupid
     * @return int[]
     */
    public function student_ids(int $groupid): array {
        if ($this->studentids === null) {
            $context = \context_course::instance((int)$this->instance->course);
            $this->studentids = array_map('intval', array_keys(
                get_enrolled_users($context, 'mod/groupsignup:signup', 0, 'u.id', null, 0, 0, true)
            ));
        }
        $members = array_map('intval', array_keys(groups_get_members($groupid, 'u.id')));
        return array_values(array_intersect($members, $this->studentids));
    }

    /**
     * Number of students in a group. Only active students count, so teachers in a group take no place.
     *
     * @param int $groupid
     * @return int
     */
    public function count(int $groupid): int {
        return count($this->student_ids($groupid));
    }

    /**
     * Places left in a group for this user.
     *
     * @param int $groupid
     * @param int $userid a user already in the group keeps their place
     * @return int|null null when the group has no limit
     */
    public function places_left(int $groupid, int $userid): ?int {
        $limit = $this->limit_for($groupid);
        if (!$limit) {
            return null;
        }
        if (groups_is_member($groupid, $userid)) {
            return max(1, $limit - $this->count($groupid) + 1);
        }
        return max(0, $limit - $this->count($groupid));
    }

    /**
     * The answers as the user sees them: the group name plus "(full)" or "(n left)" when the group has a limit.
     *
     * @param int $userid
     * @return array grouping id => ['labels' => group id => label, 'full' => group ids the user cannot pick]
     */
    public function options(int $userid): array {
        $out = [];
        foreach ($this->sets() as $gid => $set) {
            $labels = [];
            $full = [];
            foreach ($set->groups as $groupid => $name) {
                $left = $this->places_left($groupid, $userid);
                if ($left === null) {
                    $labels[$groupid] = $name;
                } else if ($left === 0) {
                    $labels[$groupid] = get_string('groupfulllabel', 'groupsignup', $name);
                    $full[] = $groupid;
                } else {
                    $labels[$groupid] = get_string('placesleft', 'groupsignup', ['name' => $name, 'left' => $left]);
                }
            }
            $out[$gid] = ['labels' => $labels, 'full' => $full];
        }
        return $out;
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
     * Save answers: join the chosen groups of each grouping and leave the grouping's other groups.
     *
     * @param int $userid
     * @param array $choices grouping id => group id, or grouping id => group ids when several are allowed;
     *                       every question must be answered with min_choices()..max_choices() groups
     * @return int number of membership changes made
     * @throws \moodle_exception when an answer is missing, not a group of that grouping, the wrong number
     *                           of groups, or a group that is full
     */
    public function save(int $userid, array $choices): int {
        global $CFG;
        require_once($CFG->dirroot . '/group/lib.php');
        $sets = $this->sets();
        $chosen = [];
        foreach ($sets as $gid => $set) {
            $ids = array_values(array_unique(array_filter(array_map('intval', (array)($choices[$gid] ?? [])))));
            if (!$ids || count($ids) < $this->min_choices() || count($ids) > $this->max_choices()) {
                throw new \moodle_exception('invalidchoice', 'mod_groupsignup');
            }
            foreach ($ids as $groupid) {
                if (!isset($set->groups[$groupid])) {
                    throw new \moodle_exception('invalidchoice', 'mod_groupsignup');
                }
                if ($this->places_left($groupid, $userid) === 0) {
                    throw new \moodle_exception('groupfull', 'mod_groupsignup', '', $set->groups[$groupid]);
                }
            }
            $chosen[$gid] = $ids;
        }
        return $this->apply($userid, $chosen);
    }

    /**
     * A teacher sets a student's answers: no limit, open/close or "allow changes" checks, and a question
     * may be left unanswered (the student leaves all of its groups).
     *
     * @param int $userid
     * @param array $choices grouping id => group id(s); missing or empty = not answered
     * @return int number of membership changes made
     * @throws \moodle_exception when a group is not one of that question's, or more than max_choices() are given
     */
    public function set_answers(int $userid, array $choices): int {
        global $CFG;
        require_once($CFG->dirroot . '/group/lib.php');
        $chosen = [];
        foreach ($this->sets() as $gid => $set) {
            $ids = array_values(array_unique(array_filter(array_map('intval', (array)($choices[$gid] ?? [])))));
            if (count($ids) > $this->max_choices()) {
                throw new \moodle_exception('invalidchoice', 'mod_groupsignup');
            }
            foreach ($ids as $groupid) {
                if (!isset($set->groups[$groupid])) {
                    throw new \moodle_exception('invalidchoice', 'mod_groupsignup');
                }
            }
            $chosen[$gid] = $ids;
        }
        return $this->apply($userid, $chosen);
    }

    /**
     * Join the chosen groups of each question and leave the question's other groups.
     *
     * @param int $userid
     * @param array $chosen grouping id => group ids (checked)
     * @return int number of membership changes made
     */
    protected function apply(int $userid, array $chosen): int {
        $changes = 0;
        foreach ($this->sets() as $gid => $set) {
            foreach (array_keys($set->groups) as $groupid) {
                $member = groups_is_member($groupid, $userid);
                $wanted = in_array($groupid, $chosen[$gid], true);
                if ($wanted && !$member) {
                    groups_add_member($groupid, $userid);
                    $changes++;
                } else if (!$wanted && $member) {
                    groups_remove_member($groupid, $userid);
                    $changes++;
                }
            }
        }
        return $changes;
    }
}
