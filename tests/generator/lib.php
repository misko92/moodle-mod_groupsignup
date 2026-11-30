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
 * Test data generator.
 *
 * @package    mod_groupsignup
 * @copyright  2026 misko92
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mod_groupsignup_generator extends testing_module_generator {
    #[\Override]
    public function create_instance($record = null, ?array $options = null) {
        global $DB;
        $record = (object)(array)$record;
        // Behat passes grouping names ("Teachers, Periods"); PHPUnit passes ids.
        if (isset($record->groupings) && !isset($record->groupingids)) {
            $ids = [];
            foreach (array_map('trim', explode(',', $record->groupings)) as $name) {
                $ids[] = $DB->get_field('groupings', 'id', ['courseid' => $record->course, 'name' => $name], MUST_EXIST);
            }
            $record->groupingids = implode(',', $ids);
            unset($record->groupings);
        }
        $defaults = ['groupingids' => '', 'allowchange' => 1, 'maxpergroup' => 0, 'minchoices' => 1, 'maxchoices' => 1,
            'showmembers' => 0, 'sortby' => 0, 'timeopen' => 0, 'timeclose' => 0, 'completionsignup' => 0];
        foreach ($defaults as $k => $v) {
            if (!isset($record->$k)) {
                $record->$k = $v;
            }
        }
        return parent::create_instance($record, (array)$options);
    }
}
