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

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/groupsignup/lib.php');

use mod_groupsignup\local\signup;

/**
 * Tests for the sign-up logic, completion and restore.
 *
 * @package    mod_groupsignup
 * @copyright  2026 misko92
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_groupsignup\local\signup::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_groupsignup\completion\custom_completion::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_groupsignup\observer::class)]
final class signup_test extends \advanced_testcase {
    /** @var \stdClass course */
    protected $course;
    /** @var array group ids by name */
    protected $g = [];
    /** @var array grouping ids by name */
    protected $gg = [];

    /**
     * Course with two groupings (Teachers: Smith/Jones; Sections: Chem A/Chem B) and one loose group.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $this->course = $gen->create_course(['enablecompletion' => 1]);
        $sets = ['Teachers' => ['Smith', 'Jones'], 'Sections' => ['Chem A', 'Chem B']];
        foreach ($sets as $gname => $groups) {
            $this->gg[$gname] = (int)$gen->create_grouping(['courseid' => $this->course->id, 'name' => $gname])->id;
            foreach ($groups as $name) {
                $this->g[$name] = (int)$gen->create_group(['courseid' => $this->course->id, 'name' => $name])->id;
                $gen->create_grouping_group(['groupingid' => $this->gg[$gname], 'groupid' => $this->g[$name]]);
            }
        }
        $this->g['Loose'] = (int)$gen->create_group(['courseid' => $this->course->id, 'name' => 'Loose'])->id;
    }

    /**
     * Make an activity asking about both groupings.
     *
     * @param array $extra extra record fields
     * @return \stdClass instance record (with ->cmid)
     */
    protected function make(array $extra = []): \stdClass {
        return $this->getDataGenerator()->create_module('groupsignup', [
            'course' => $this->course->id,
            'groupingids' => $this->gg['Teachers'] . ',' . $this->gg['Sections'],
        ] + $extra);
    }

    public function test_sets_follow_grouping_order(): void {
        $s = new signup($this->make());
        $sets = $s->sets();
        $this->assertSame([$this->gg['Teachers'], $this->gg['Sections']], array_keys($sets));
        $this->assertSame(['Jones', 'Smith'], array_values($sets[$this->gg['Teachers']]->groups));
    }

    public function test_save_moves_within_grouping_only(): void {
        $user = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        groups_add_member($this->g['Loose'], $user->id);
        $s = new signup($this->make());
        $this->assertFalse($s->is_complete($user->id));

        $s->save($user->id, [$this->gg['Teachers'] => $this->g['Smith'], $this->gg['Sections'] => $this->g['Chem B']]);
        $this->assertTrue($s->is_complete($user->id));
        $this->assertTrue(groups_is_member($this->g['Smith'], $user->id));
        $this->assertTrue(groups_is_member($this->g['Chem B'], $user->id));

        // Change one answer: moved within that grouping, the other answer and the loose group stay.
        $s->save($user->id, [$this->gg['Teachers'] => $this->g['Jones'], $this->gg['Sections'] => $this->g['Chem B']]);
        $this->assertFalse(groups_is_member($this->g['Smith'], $user->id));
        $this->assertTrue(groups_is_member($this->g['Jones'], $user->id));
        $this->assertTrue(groups_is_member($this->g['Chem B'], $user->id));
        $this->assertTrue(groups_is_member($this->g['Loose'], $user->id));
        $this->assertSame(
            [$this->gg['Teachers'] => $this->g['Jones'], $this->gg['Sections'] => $this->g['Chem B']],
            $s->current($user->id)
        );
    }

    public function test_save_rejects_missing_or_foreign_answers(): void {
        $user = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $s = new signup($this->make());
        try {
            // Chem A is not a group of the Teachers grouping.
            $s->save($user->id, [$this->gg['Teachers'] => $this->g['Chem A'], $this->gg['Sections'] => $this->g['Chem B']]);
            $this->fail('expected exception');
        } catch (\moodle_exception $e) {
            $this->assertSame('invalidchoice', $e->errorcode);
        }
        $this->expectException(\moodle_exception::class);
        $s->save($user->id, [$this->gg['Teachers'] => $this->g['Smith']]);
    }

    public function test_save_is_all_or_nothing(): void {
        $user = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $s = new signup($this->make());
        try {
            $s->save($user->id, [$this->gg['Teachers'] => $this->g['Smith'], $this->gg['Sections'] => $this->g['Loose']]);
        } catch (\moodle_exception $e) {
            $this->assertFalse(groups_is_member($this->g['Smith'], $user->id));
            return;
        }
        $this->fail('expected exception');
    }

    public function test_clear_only_touches_chosen_questions(): void {
        $instance = $this->make(['completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionsignup' => 1]);
        $s = new signup($instance);
        $a = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $b = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        foreach ([$a, $b] as $u) {
            $s->save($u->id, [$this->gg['Teachers'] => $this->g['Smith'], $this->gg['Sections'] => $this->g['Chem A']]);
            groups_add_member($this->g['Loose'], $u->id);
        }

        // Clear teachers only, for both students: sections and the loose group stay.
        $this->assertSame(2, $s->clear([$this->gg['Teachers']], [$a->id, $b->id]));
        foreach ([$a, $b] as $u) {
            $this->assertFalse(groups_is_member($this->g['Smith'], $u->id));
            $this->assertTrue(groups_is_member($this->g['Chem A'], $u->id));
            $this->assertTrue(groups_is_member($this->g['Loose'], $u->id));
            $this->assertFalse($s->is_complete($u->id));
        }
        $cm = get_fast_modinfo($this->course)->get_cm($instance->cmid);
        $completion = new \completion_info($this->course);
        $this->assertEquals(COMPLETION_INCOMPLETE, $completion->get_data($cm, false, $a->id)->completionstate);

        // A grouping that is not one of the activity's questions is ignored.
        $other = (int)$this->getDataGenerator()->create_grouping(['courseid' => $this->course->id])->id;
        $this->assertSame(0, $s->clear([$other], [$a->id]));
    }

    public function test_completion_follows_membership(): void {
        $instance = $this->make(['completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionsignup' => 1]);
        $user = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $cm = get_fast_modinfo($this->course)->get_cm($instance->cmid);
        $completion = new \completion_info($this->course);
        $this->assertEquals(COMPLETION_INCOMPLETE, $completion->get_data($cm, false, $user->id)->completionstate);

        (new signup($instance))->save(
            $user->id,
            [$this->gg['Teachers'] => $this->g['Smith'], $this->gg['Sections'] => $this->g['Chem A']]
        );
        $this->assertEquals(COMPLETION_COMPLETE, $completion->get_data($cm, false, $user->id)->completionstate);

        // A teacher removing the student from their section makes the activity incomplete again.
        groups_remove_member($this->g['Chem A'], $user->id);
        $this->assertEquals(COMPLETION_INCOMPLETE, $completion->get_data($cm, false, $user->id)->completionstate);
    }

    public function test_restore_maps_groupings(): void {
        global $CFG, $DB, $USER;
        require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
        require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');
        $this->setAdminUser();
        $instance = $this->make(['maxpergroup' => 4, 'showmembers' => 2, 'maxchoices' => 2]);
        $DB->insert_record('groupsignup_limit', [
            'groupsignupid' => $instance->id, 'groupid' => $this->g['Chem B'], 'maxmembers' => 7,
        ]);

        $bc = new \backup_controller(
            \backup::TYPE_1COURSE,
            $this->course->id,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id
        );
        $backupid = $bc->get_backupid();
        $bc->execute_plan();
        $bc->destroy();

        $newcourse = $this->getDataGenerator()->create_course();
        $rc = new \restore_controller(
            $backupid,
            $newcourse->id,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id,
            \backup::TARGET_EXISTING_ADDING
        );
        $this->assertTrue($rc->execute_precheck());
        $rc->execute_plan();
        $rc->destroy();

        $restored = $DB->get_record('groupsignup', ['course' => $newcourse->id], '*', MUST_EXIST);
        $names = [];
        foreach (signup::grouping_ids($restored) as $id) {
            $grouping = $DB->get_record('groupings', ['id' => $id], '*', MUST_EXIST);
            $this->assertEquals($newcourse->id, $grouping->courseid);
            $names[] = $grouping->name;
        }
        $this->assertSame(['Teachers', 'Sections'], $names);
        $this->assertNotEquals($instance->groupingids, $restored->groupingids);
        $this->assertEquals(4, $restored->maxpergroup);
        $this->assertEquals(2, $restored->showmembers);
        $this->assertEquals(2, $restored->maxchoices);
        $limit = $DB->get_record('groupsignup_limit', ['groupsignupid' => $restored->id], '*', MUST_EXIST);
        $newgroup = $DB->get_record('groups', ['id' => $limit->groupid], '*', MUST_EXIST);
        $this->assertEquals($newcourse->id, $newgroup->courseid);
        $this->assertSame('Chem B', $newgroup->name);
        $this->assertEquals(7, $limit->maxmembers);
    }

    public function test_limit_blocks_full_groups(): void {
        $gen = $this->getDataGenerator();
        $instance = $gen->create_module('groupsignup', [
            'course' => $this->course->id,
            'groupingids' => (string)$this->gg['Sections'],
            'maxpergroup' => 2,
        ]);
        $s = new signup($instance);
        $a = $gen->create_and_enrol($this->course, 'student');
        $b = $gen->create_and_enrol($this->course, 'student');
        $c = $gen->create_and_enrol($this->course, 'student');
        $teacher = $gen->create_and_enrol($this->course, 'editingteacher');
        // A teacher in the group takes no place.
        groups_add_member($this->g['Chem A'], $teacher->id);
        $s->save($a->id, [$this->gg['Sections'] => $this->g['Chem A']]);
        $this->assertSame(1, (new signup($instance))->places_left($this->g['Chem A'], $c->id));
        $s->save($b->id, [$this->gg['Sections'] => $this->g['Chem A']]);

        $s = new signup($instance);
        $this->assertSame(2, $s->count($this->g['Chem A']));
        $this->assertSame(0, $s->places_left($this->g['Chem A'], $c->id));
        // A member keeps their place, so re-saving the same answer still works.
        $this->assertSame(1, $s->places_left($this->g['Chem A'], $a->id));
        $s->save($a->id, [$this->gg['Sections'] => $this->g['Chem A']]);

        $options = $s->options($c->id)[$this->gg['Sections']];
        $this->assertSame([$this->g['Chem A']], $options['full']);
        $this->assertStringContainsString('(full)', $options['labels'][$this->g['Chem A']]);
        $this->assertStringContainsString('(2 left)', $options['labels'][$this->g['Chem B']]);

        try {
            $s->save($c->id, [$this->gg['Sections'] => $this->g['Chem A']]);
            $this->fail('Expected groupfull');
        } catch (\moodle_exception $e) {
            $this->assertSame('groupfull', $e->errorcode);
        }
        $this->assertFalse(groups_is_member($this->g['Chem A'], $c->id));
        $s->save($c->id, [$this->gg['Sections'] => $this->g['Chem B']]);
        $this->assertTrue(groups_is_member($this->g['Chem B'], $c->id));
    }

    public function test_no_limit_by_default(): void {
        $s = new signup($this->make());
        $this->assertSame(0, $s->limit());
        $this->assertNull($s->places_left($this->g['Chem A'], 0));
        $this->assertSame([], $s->options(0)[$this->gg['Sections']]['full']);
    }

    public function test_several_answers_per_question(): void {
        $gen = $this->getDataGenerator();
        $instance = $gen->create_module('groupsignup', [
            'course' => $this->course->id,
            'groupingids' => (string)$this->gg['Sections'],
            'minchoices' => 1,
            'maxchoices' => 2,
        ]);
        $s = new signup($instance);
        $user = $gen->create_and_enrol($this->course, 'student');
        $both = [$this->g['Chem A'], $this->g['Chem B']];
        $s->save($user->id, [$this->gg['Sections'] => $both]);
        $this->assertTrue(groups_is_member($this->g['Chem A'], $user->id));
        $this->assertTrue(groups_is_member($this->g['Chem B'], $user->id));
        $this->assertTrue($s->is_complete($user->id));
        $this->assertEqualsCanonicalizing($both, $s->current_all($user->id)[$this->gg['Sections']]);
        // Dropping one answer leaves that group.
        $s->save($user->id, [$this->gg['Sections'] => [$this->g['Chem B']]]);
        $this->assertFalse(groups_is_member($this->g['Chem A'], $user->id));

        // Minimum 2: one answer is not enough, and one membership is not complete.
        $instance->minchoices = 2;
        $s = new signup($instance);
        $this->assertFalse($s->is_complete($user->id));
        $this->expectException(\moodle_exception::class);
        $s->save($user->id, [$this->gg['Sections'] => [$this->g['Chem A']]]);
    }

    public function test_group_own_limit_overrides_default(): void {
        global $DB;
        $gen = $this->getDataGenerator();
        $instance = $gen->create_module('groupsignup', [
            'course' => $this->course->id,
            'groupingids' => (string)$this->gg['Sections'],
            'maxpergroup' => 5,
        ]);
        foreach (['Chem A' => 1, 'Chem B' => 0] as $name => $max) {
            $DB->insert_record('groupsignup_limit', [
                'groupsignupid' => $instance->id, 'groupid' => $this->g[$name], 'maxmembers' => $max,
            ]);
        }
        $s = new signup($instance);
        $this->assertSame(1, $s->limit_for($this->g['Chem A']));
        $this->assertSame(0, $s->limit_for($this->g['Chem B']));
        $this->assertSame(5, $s->limit_for($this->g['Smith']));
        $a = $gen->create_and_enrol($this->course, 'student');
        $b = $gen->create_and_enrol($this->course, 'student');
        $s->save($a->id, [$this->gg['Sections'] => $this->g['Chem A']]);
        $s = new signup($instance);
        $this->assertSame(0, $s->places_left($this->g['Chem A'], $b->id));
        $this->assertNull($s->places_left($this->g['Chem B'], $b->id));
    }

    public function test_save_limits_from_form(): void {
        global $DB;
        $instance = $this->make();
        groupsignup_save_limits($instance->id, (object)['limit_' . $this->g['Chem A'] => '3', 'limit_' . $this->g['Chem B'] => '']);
        $this->assertEquals(3, $DB->get_field('groupsignup_limit', 'maxmembers', ['groupid' => $this->g['Chem A']]));
        $this->assertFalse($DB->record_exists('groupsignup_limit', ['groupid' => $this->g['Chem B']]));
        groupsignup_save_limits($instance->id, (object)['limit_' . $this->g['Chem A'] => '']);
        $this->assertFalse($DB->record_exists('groupsignup_limit', ['groupsignupid' => $instance->id]));
    }

    public function test_sort_by_creation_order(): void {
        // Teachers were created Smith, then Jones.
        $s = new signup($this->make(['sortby' => 1]));
        $this->assertSame(['Smith', 'Jones'], array_values($s->sets()[$this->gg['Teachers']]->groups));
    }

    public function test_open_and_close_dates(): void {
        $now = time();
        $s = new signup($this->make(['timeopen' => $now + 3600, 'timeclose' => $now + 7200]));
        $this->assertSame('notyetopen', $s->state($now));
        $this->assertSame('open', $s->state($now + 3600));
        $this->assertSame('closed', $s->state($now + 7200));
        $this->assertSame('open', (new signup($this->make()))->state($now));
    }

    /**
     * Teacher changes: a full group can be picked, a question can be left unanswered, wrong groups are refused.
     */
    public function test_teacher_set_answers(): void {
        $gen = $this->getDataGenerator();
        $instance = $gen->create_module('groupsignup', [
            'course' => $this->course->id,
            'groupingids' => $this->gg['Teachers'] . ',' . $this->gg['Sections'],
            'maxpergroup' => 1,
            'allowchange' => 0,
        ]);
        $a = $gen->create_and_enrol($this->course, 'student');
        $b = $gen->create_and_enrol($this->course, 'student');
        (new signup($instance))->save($a->id, [$this->gg['Teachers'] => $this->g['Smith'],
            $this->gg['Sections'] => $this->g['Chem A']]);

        // Chem A is full (limit 1), but a teacher can still put b there; Teachers left unanswered.
        $s = new signup($instance);
        $this->assertSame(1, $s->set_answers($b->id, [$this->gg['Sections'] => [$this->g['Chem A']]]));
        $this->assertTrue(groups_is_member($this->g['Chem A'], $b->id));
        $this->assertSame(2, (new signup($instance))->count($this->g['Chem A']));

        // Moving a: Smith -> unanswered, Chem A -> Chem B.
        $this->assertSame(3, (new signup($instance))->set_answers($a->id, [$this->gg['Teachers'] => [],
            $this->gg['Sections'] => [$this->g['Chem B']]]));
        $this->assertFalse(groups_is_member($this->g['Smith'], $a->id));
        $this->assertFalse(groups_is_member($this->g['Chem A'], $a->id));
        $this->assertTrue(groups_is_member($this->g['Chem B'], $a->id));
        $this->assertFalse((new signup($instance))->is_complete($a->id));

        // A group from another question, or a loose group, is refused.
        foreach ([$this->g['Smith'], $this->g['Loose']] as $wrong) {
            try {
                (new signup($instance))->set_answers($a->id, [$this->gg['Sections'] => [$wrong]]);
                $this->fail('expected invalidchoice');
            } catch (\moodle_exception $e) {
                $this->assertSame('invalidchoice', $e->errorcode);
            }
        }
        // More answers than allowed is refused.
        $this->expectException(\moodle_exception::class);
        (new signup($instance))->set_answers($a->id, [$this->gg['Sections'] => [$this->g['Chem A'], $this->g['Chem B']]]);
    }
}
